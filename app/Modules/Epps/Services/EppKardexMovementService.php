<?php

namespace App\Modules\Epps\Services;

use App\Models\EppEntrega;
use App\Models\EppOperacion;
use App\Models\Personal;
use App\Models\Usuario;
use App\Modules\Epps\Support\EppDeliveryDate;
use App\Support\Rbac\MinaScopeAccess;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class EppKardexMovementService
{
    public function __construct(private readonly EppScopeService $scope, private readonly EppAcceptanceService $acceptances) {}

    public function events(Personal $worker, Usuario $actor, string $from, string $to, bool $withEvidence = false, ?string $minaId = null): array
    {
        $this->scope->assertReadablePersonal($actor, $worker);
        $this->scope->assertDestinationFilter($actor, $minaId);
        $canReadLegacy = $this->scope->canAccessPersonal($actor, $worker);
        $matches = fn (array $event): bool => $event['date'] >= $from && $event['date'] <= $to
            && (empty($event['mina_destino_id']) ? $canReadLegacy : MinaScopeAccess::allows($actor, $event['mina_destino_id']))
            && (! $minaId || ($minaId === 'sin_mina' ? empty($event['mina_destino_id']) : ($event['mina_destino_id'] ?? null) === $minaId));
        $events = [];
        $coveredClosures = [];
        $operations = EppOperacion::query()->with(['aceptacion', 'detalles.epp'])->where('personal_id', $worker->id)
            ->whereIn('estado', ['FIRMADO', 'FIRMADO_PARCIAL'])->where(fn ($query) => $query->whereIn('almacen_id', $this->scope->visibleWarehouseIds($actor))->orWhere(fn ($catalog) => $catalog->whereNull('almacen_id')->where('resumen_json->origin', 'ENTREGAS_CAMBIOS')))->lazy(100);
        foreach ($operations as $operation) {
            $operation->setRelation('personal', $worker);
            $acceptance = $operation->aceptacion;
            $payload = $acceptance?->contenido_json ?? $operation->resumen_json ?? [];
            $administrative = in_array($operation->tipo, ['CORRECCION', 'ANULACION'], true);
            // Corrections and cancellations belong to the evidence history, outside the delivery form.
            if ($administrative && ($payload['accion'] ?? '') !== 'PERDIDA_REGISTRADA') {
                continue;
            }
            $timestamp = $acceptance?->firmado_at_utc ?? $operation->firmado_at ?? $operation->created_at;
            $date = isset($payload['date'])
                ? CarbonImmutable::parse($payload['date'])->toDateString()
                : $timestamp?->copy()->setTimezone(config('app.display_timezone', 'America/Lima'))->toDateString();
            $replacementDate = data_get($payload, 'input._epp_replacement_fecha');
            $closingDate = $replacementDate ? CarbonImmutable::parse($replacementDate)->toDateString() : $date;
            $replacement = ! empty($payload['input']['_epp_replaces_entrega_id']);
            $operationStart = count($events);
            $lines = $payload['details'] ?? [];
            $lineDates = [];
            foreach ($lines as $index => $line) {
                $lineDates[$index] = EppDeliveryDate::fromSignedLine($payload, $line)?->toDateString() ?? $date;
                if (! empty($line['original_delivery_id'])) {
                    $coveredClosures[$line['original_delivery_id'].'|'.$closingDate] = true;
                }
            }
            if (($date < $from || $date > $to) && ($closingDate < $from || $closingDate > $to)
                && ! array_filter($lineDates, fn ($deliveryDate) => $deliveryDate >= $from && $deliveryDate <= $to)) {
                continue;
            }
            $evidenceAccessible = $this->scope->canReadOperation($actor, $operation);
            if (! $lines && $administrative) {
                $lines = $operation->detalles->map(fn ($detail) => ['epp_id' => $detail->epp_id, 'epp_name' => $detail->epp?->nombre ?: 'EPP', 'processed_quantity' => $detail->cantidad_procesada, 'size' => $detail->talla, 'color' => $detail->color, 'attributes' => $detail->atributos_json ?: [], 'reason' => $detail->motivo ?: $operation->motivo])->all();
                if (! $lines) {
                    $source = EppEntrega::query()->with('epp')->find($payload['entrega_origen_id'] ?? '');
                    if ($source && $source->personal_id === $worker->id) {
                        $lines = [['original_delivery_id' => $source->id, 'epp_id' => $source->epp_id, 'epp_name' => $source->epp?->nombre ?: 'EPP', 'processed_quantity' => $payload['cantidad'] ?? 0, 'size' => $source->talla, 'color' => $source->color, 'attributes' => $source->atributos_json ?: [], 'reason' => $operation->motivo]];
                    }
                }
            }
            $sourceIds = collect($lines)->pluck('original_delivery_id')->filter();
            $sourceIds->push(data_get($payload, 'input._epp_replaces_entrega_id'));
            $sources = EppEntrega::query()->whereIn('id', $sourceIds->filter())->where('personal_id', $worker->id)->get()->keyBy('id');
            foreach ($lines as $index => $line) {
                if (($line['processed_quantity'] ?? 0) < 1) {
                    continue;
                }
                $state = data_get($payload, 'input.estado', $operation->tipo === 'DEVOLUCION' ? 'DEVUELTO' : 'ENTREGADO');
                $code = match ($state) {
                    'DEVUELTO' => 'D', 'PERDIDA_OLVIDO' => 'P', 'USO_INCORRECTO' => 'I', 'CAMBIADO' => 'C', default => $replacement ? 'C' : 'N'
                };
                if ($administrative) {
                    $code = 'P';
                }
                $attrs = array_filter(['Talla' => $line['size'] ?? null, 'Color' => $line['color'] ?? null]) + $this->attributes($line['attributes'] ?? []);
                $description = collect($attrs)->map(fn ($value, $key) => $key.': '.$value)->implode(', ');
                $description .= '; '.collect([$line['reason'] ?? null, $payload['notes'] ?? null, data_get($payload, 'input.observacion'), $line['return_condition'] ?? null, $line['inventory_destination'] ?? null])->filter()->unique()->implode('; ');
                if ($administrative) {
                    $description .= '; '.$operation->tipo.'; origen: '.$operation->operacion_origen_id;
                }
                if (isset($line['snapshot']['saldo_restante'])) {
                    $description .= '; saldo anterior: '.($line['snapshot']['saldo_anterior'] ?? '').'; saldo restante: '.$line['snapshot']['saldo_restante'];
                }
                $name = data_get($line, 'snapshot.real.nombre', $line['epp_name'] ?? $operation->detalles->firstWhere('epp_id', $line['epp_id'] ?? null)?->epp?->nombre ?? 'EPP');
                $source = $operation->tipo !== 'ENTREGA' ? $sources->get($line['original_delivery_id'] ?? '') : null;
                $destination = $source ? ['mine_id' => $source->mina_destino_id, 'mine_name' => $source->mina_destino_nombre_snapshot] : ($payload['destination'] ?? []);
                $events[] = ['mina_destino_id' => $destination['mine_id'] ?? null, 'mina_destino_nombre' => $destination['mine_name'] ?? null, 'date' => $lineDates[$index] ?? $date, 'name' => $name, 'quantity' => (int) $line['processed_quantity'], 'code' => $code, 'description' => $description, 'batch_id' => $operation->id, 'acceptance_id' => $evidenceAccessible ? $acceptance?->id : null, 'signed_at' => $evidenceAccessible ? ($acceptance?->firmado_at_utc?->format('Y-m-d H:i:s.u') ?? '') : '', 'signature' => null, 'evidence' => 'SIN FIRMA VALIDA'];
            }
            if ($replacement && count($events) > $operationStart) {
                $snapshot = $payload['original_snapshot'] ?? [];
                $source = EppEntrega::query()->with('epp', 'operacion.aceptacion')->find($payload['input']['_epp_replaces_entrega_id']);
                if ($source && $source->personal_id === $worker->id) {
                    $oldLine = collect($source->operacion?->aceptacion?->contenido_json['details'] ?? [])->firstWhere('id', $source->operacion_detalle_id);
                    $event = end($events);
                    $event['mina_destino_id'] = $source->mina_destino_id;
                    $event['mina_destino_nombre'] = $source->mina_destino_nombre_snapshot;
                    $event['date'] = $closingDate;
                    $event['name'] = $oldLine['snapshot']['real']['nombre'] ?? $source->epp?->nombre ?? 'EPP';
                    $event['quantity'] = (int) ($snapshot['cantidad_pendiente_devolucion'] ?? $snapshot['cantidad'] ?? $source->cantidad);
                    $event['code'] = 'C';
                    $attributes = $snapshot['atributos_json'] ?? [];
                    if (is_string($attributes)) {
                        $attributes = json_decode($attributes, true) ?: [];
                    }
                    $event['description'] = 'Cierre por cambio; Talla: '.($snapshot['talla'] ?? '').'; Color: '.($snapshot['color'] ?? '').'; '.$this->attributeText($attributes).'; '.($payload['input']['_epp_replacement_motivo'] ?? '').'; '.($payload['input']['_epp_replacement_observacion'] ?? '');
                    $events[] = $event;
                }
            }
            $selected = array_filter(array_slice($events, $operationStart, null, true), $matches);
            if ($withEvidence && $evidenceAccessible && $selected !== []) {
                Gate::forUser($actor)->authorize('viewEvidence', $operation);
                $valid = $acceptance && $this->acceptances->verify($acceptance)['valid'];
                $bytes = $valid && $acceptance->tipo_firmante === 'TRABAJADOR' ? Storage::disk('local')->get($acceptance->firma_path) : null;
                if ($bytes !== null && ! hash_equals($acceptance->firma_sha256, hash('sha256', $bytes))) {
                    $bytes = null;
                }
                foreach ($selected as $index => $event) {
                    $events[$index]['signature'] = ! $replacement || $event['date'] === $date ? $bytes : null;
                    $events[$index]['evidence'] = $valid ? ($bytes ? 'FIRMA DEL TRABAJADOR ' : 'FIRMA DE TESTIGO ').$acceptance->codigo_verificacion : 'SIN FIRMA VALIDA';
                }
                $operation->eventos()->create(['actor_usuario_id' => $actor->id, 'accion' => 'EVIDENCIA_CONSULTADA', 'origen' => 'WEB', 'snapshot_json' => ['canal' => 'EXCEL_SGC_FOR_59', 'fecha_desde' => $from, 'fecha_hasta' => $to]]);
            }
        }
        $legacy = $this->scope->scopeDeliveries(EppEntrega::query(), $actor)->with('epp')->where('personal_id', $worker->id)->whereNull('operacion_id')->lazy(100);
        foreach ($legacy as $source) {
            $description = $this->attributeText($source->atributos_json ?? []);
            $description = 'Talla: '.($source->talla ?: '-').'; Color: '.($source->color ?: '-').'; '.$description.'; '.($source->observacion ?: '').'; '.($source->motivo_cambio ?: '');
            foreach (['N' => $source->fecha_entrega?->toDateString(), 'D' => $source->devuelto_at?->toDateString()] as $code => $date) {
                if (! $date || $date < $from || $date > $to || ($code === 'D' && isset($coveredClosures[$source->id.'|'.$date]))) {
                    continue;
                }
                if ($code === 'D') {
                    $code = match ($source->estado) {
                        'CAMBIADO' => 'C', 'PERDIDA_OLVIDO' => 'P', 'USO_INCORRECTO' => 'I', default => 'D'
                    };
                }
                $events[] = ['mina_destino_id' => $source->mina_destino_id, 'mina_destino_nombre' => $source->mina_destino_nombre_snapshot, 'date' => $date, 'name' => $source->epp?->nombre ?: 'EPP', 'quantity' => $source->cantidad, 'code' => $code, 'description' => $description, 'batch_id' => 'legacy:'.$source->id, 'acceptance_id' => null, 'signed_at' => '', 'signature' => null, 'evidence' => 'SIN FIRMA (registro anterior)'];
            }
        }

        return collect($events)->filter($matches)
            ->map(function ($event) {
                $event['description'] = 'Unidad minera de destino: '.($event['mina_destino_nombre'] ?: 'Sin mina registrada').'; '.$event['description'];

                return $event;
            })
            ->sortBy([['date', 'asc'], ['signed_at', 'asc'], ['name', 'asc']])->values()->all();
    }

    private function attributes(array $attributes): array
    {
        $normalized = [];
        foreach ($attributes as $key => $value) {
            if (is_array($value)) {
                $normalized[$value['nombre'] ?? $key] = $value['valor'] ?? '';
            } else {
                $normalized[$key] = $value;
            }
        }

        return $normalized;
    }

    private function attributeText(array $attributes): string
    {
        return collect($this->attributes($attributes))->map(fn ($value, $key) => $key.': '.$value)->implode(', ');
    }
}
