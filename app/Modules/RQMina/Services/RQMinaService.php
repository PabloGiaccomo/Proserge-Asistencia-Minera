<?php

namespace App\Modules\RQMina\Services;

use App\Models\Mina;
use App\Models\Oficina;
use App\Models\Personal;
use App\Models\RQMina;
use App\Models\RQMinaActividad;
use App\Models\RQMinaActividadGrupo;
use App\Models\RQMinaActividadTransporte;
use App\Models\RQMinaActividadTransporteEvento;
use App\Models\RQMinaDetalle;
use App\Models\RQMinaDetalleCambio;
use App\Models\RQMinaFieldOption;
use App\Models\RQMinaPlan;
use App\Models\RQProsergeDetalle;
use App\Models\Taller;
use App\Models\Usuario;
use App\Modules\RQProserge\Services\RQProsergeService;
use App\Modules\RQMina\Policies\RQMinaPolicy;
use App\Modules\RQMina\Support\RQMinaAtencionRrhhException;
use App\Modules\RQMina\Support\RQMinaDeletionConflictException;
use App\Support\Rbac\PermissionMatrix;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class RQMinaService
{
    public function __construct(
        private readonly RQMinaPolicy $policy,
        private readonly RQProsergeService $rqProsergeService,
        private readonly RQMinaPlanService $planService,
    ) {
    }

    public function listForUser(Usuario $usuario, array $filters, int $perPage = 10, int $page = 1): array
    {
        $query = RQMina::query()->with([
            'mina:id,nombre',
            'creador:id,email,personal_id',
            'creador.personal:id,nombre_completo',
            'supervisor:id,dni,nombre_completo,puesto,es_supervisor',
            'supervisorPets:id,dni,nombre_completo,puesto,es_supervisor',
            'detalle',
            'transportes:id,rq_mina_id,transporte,cantidad',
            'planes.grupos.actividades.turnos',
            'planes.grupos.transportes',
            'actividadGrupos.actividades.turnos',
            'actividadGrupos.transportes',
        ]);

        $this->applyMineScope($query, $usuario);

        if (!empty($filters['q'])) {
            $search = trim((string) $filters['q']);
            $like = '%' . str_replace(' ', '%', $search) . '%';

            $query->where(function ($innerQuery) use ($like) {
                $innerQuery
                    ->where('area', 'like', $like)
                    ->orWhere('estado', 'like', $like)
                    ->orWhere('observaciones', 'like', $like)
                    ->orWhere('destino_nombre', 'like', $like)
                    ->orWhere('destino_tipo', 'like', $like)
                    ->orWhereHas('mina', fn ($mineQuery) => $mineQuery->where('nombre', 'like', $like))
                    ->orWhereHas('transportes', fn ($transportQuery) => $transportQuery->where('transporte', 'like', $like))
                    ->orWhereHas('supervisor', function ($supervisorQuery) use ($like) {
                        $supervisorQuery
                            ->where('nombre_completo', 'like', $like)
                            ->orWhere('dni', 'like', $like)
                            ->orWhere('puesto', 'like', $like);
                    })
                    ->orWhereHas('supervisorPets', function ($supervisorQuery) use ($like) {
                        $supervisorQuery
                            ->where('nombre_completo', 'like', $like)
                            ->orWhere('dni', 'like', $like)
                            ->orWhere('puesto', 'like', $like);
                    })
                    ->orWhereHas('creador', function ($creatorQuery) use ($like) {
                        $creatorQuery
                            ->where('email', 'like', $like)
                            ->orWhereHas('personal', fn ($personalQuery) => $personalQuery->where('nombre_completo', 'like', $like));
                    });
            });
        }

        if (!empty($filters['mina_id'])) {
            $query->where('mina_id', $filters['mina_id']);
        }

        if (!empty($filters['estado'])) {
            $query->where('estado', strtoupper((string) $filters['estado']));
        }

        if (!empty($filters['created_by_usuario_id'])) {
            $query->where('created_by_usuario_id', (string) $filters['created_by_usuario_id']);
        }

        if (!empty($filters['fecha_inicio_desde'])) {
            $query->whereDate('fecha_inicio', '>=', $filters['fecha_inicio_desde']);
        }

        if (!empty($filters['fecha_inicio_hasta'])) {
            $query->whereDate('fecha_inicio', '<=', $filters['fecha_inicio_hasta']);
        }

        if (!empty($filters['fecha_fin_desde'])) {
            $query->whereDate('fecha_fin', '>=', $filters['fecha_fin_desde']);
        }

        if (!empty($filters['fecha_fin_hasta'])) {
            $query->whereDate('fecha_fin', '<=', $filters['fecha_fin_hasta']);
        }

        $total = $query->count();
        $items = $query->orderByDesc('created_at')->skip(($page - 1) * $perPage)->take($perPage)->get();
        $totalPages = $perPage > 0 ? max(1, (int) ceil($total / $perPage)) : 1;

        return [
            'items' => $items,
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'total_pages' => $totalPages,
        ];
    }

    public function dashboardQueryForUser(Usuario $usuario): \Illuminate\Database\Eloquent\Builder
    {
        abort_unless(PermissionMatrix::userCanDirect($usuario, 'rq_mina', 'dashboards'), 403);
        $query = RQMina::query();
        $this->applyMineScope($query, $usuario);

        return $query;
    }

    public function getCreatorOptionsForUser(Usuario $usuario): Collection
    {
        $query = RQMina::query()
            ->selectRaw('DISTINCT rq_mina.created_by_usuario_id as id')
            ->selectRaw("COALESCE(personal.nombre_completo, usuarios.email, 'Sin creador') as nombre")
            ->leftJoin('usuarios', 'usuarios.id', '=', 'rq_mina.created_by_usuario_id')
            ->leftJoin('personal', 'personal.id', '=', 'usuarios.personal_id')
            ->whereNotNull('rq_mina.created_by_usuario_id');

        $this->applyMineScope($query, $usuario);

        return $query
            ->orderBy('nombre')
            ->get()
            ->map(fn ($row): array => [
                'id' => (string) ($row->id ?? ''),
                'nombre' => (string) ($row->nombre ?? 'Sin creador'),
            ])
            ->filter(fn (array $row): bool => $row['id'] !== '')
            ->values();
    }

    public function findForUser(Usuario $usuario, string $id): ?RQMina
    {
        $rqMina = RQMina::query()
            ->with($this->rqMinaLoadRelations())
            ->find($id);

        if (!$rqMina) {
            return null;
        }

        if (!$this->policy->view($usuario, $rqMina)) {
            return null;
        }

        return $rqMina;
    }

    public function create(Usuario $usuario, array $payload, bool $iniciarAtencionRrhh = false): ?RQMina
    {
        Log::info('rqmina.create_payload_received', [
            'usuario_id' => (string) $usuario->id,
            'mina_id' => (string) ($payload['mina_id'] ?? ''),
            'destino_tipo' => (string) ($payload['destino_tipo'] ?? ''),
            'destino_id' => (string) ($payload['destino_id'] ?? ''),
            'detalle_count' => count($payload['detalle'] ?? []),
            'detalle_total_cantidad' => collect($payload['detalle'] ?? [])->sum(fn (array $item) => (int) ($item['cantidad'] ?? 0)),
            'transporte_count' => count($payload['transporte'] ?? []),
            'plan_operativo_grupos_count' => count($payload['plan_operativo'] ?? []),
            'supervisor_id' => (string) ($payload['supervisor_id'] ?? ''),
            'supervisor_pets_id' => (string) ($payload['supervisor_pets_id'] ?? ''),
        ]);

        $destination = $this->resolveDestination(
            usuario: $usuario,
            destinoTipo: $payload['destino_tipo'] ?? null,
            destinoId: $payload['destino_id'] ?? null,
            legacyMinaId: $payload['mina_id'] ?? null,
            legacyMinaName: $payload['mina'] ?? null,
        );

        if (!$destination || !PermissionMatrix::userCanDirect($usuario, 'rq_mina', 'crear') || !$this->policy->canAccessMina($usuario, $destination['mina_id'])) {
            return null;
        }

        return DB::transaction(function () use ($usuario, $payload, $destination, $iniciarAtencionRrhh): RQMina {
            $detallePayload = $iniciarAtencionRrhh
                ? $this->normalizeDetalleRows($payload['detalle'] ?? [])
                : $this->resolveDetallePayload($payload);
            $rqMina = RQMina::query()->create([
                'id' => (string) Str::uuid(),
                'mina_id' => $destination['mina_id'],
                'destino_tipo' => $destination['tipo'],
                'destino_id' => $destination['id'],
                'destino_nombre' => $destination['nombre'],
                'supervisor_id' => $this->resolveSupervisorId($payload['supervisor_id'] ?? null),
                'supervisor_pets_id' => $this->resolveSupervisorId($payload['supervisor_pets_id'] ?? null),
                'area' => $payload['area'],
                'fecha_inicio' => $payload['fecha_inicio'],
                'fecha_fin' => $payload['fecha_fin'],
                'observaciones' => $payload['observaciones'] ?? null,
                'estado' => 'BORRADOR',
                'created_by_usuario_id' => $usuario->id,
            ]);

            $rows = $this->buildDetalleRows((string) $rqMina->id, $detallePayload);

            $rqMina->detalle()->insert($rows);

            $transportRows = $this->buildTransporteRows((string) $rqMina->id, $payload['transporte'] ?? []);
            if (!empty($transportRows)) {
                $rqMina->transportes()->insert($transportRows);
            }

            $this->planService->ensureDefaultPlan($rqMina, $usuario);
            $this->replacePlanOperativo($rqMina, $payload['plan_operativo'] ?? [], $usuario);
            $this->rememberFieldOptions($usuario, $payload);
            if ($iniciarAtencionRrhh) {
                $this->iniciarAtencionRrhh($usuario, $rqMina);
            }

            Log::info('rqmina.detail_persisted', [
                'rq_mina_id' => (string) $rqMina->id,
                'detalle_guardado' => array_map(static fn (array $row): array => [
                    'puesto' => (string) ($row['puesto'] ?? ''),
                    'cantidad' => (int) ($row['cantidad'] ?? 0),
                ], $rows),
                'cantidad_puestos' => count($rows),
                'cantidad_total' => collect($rows)->sum(fn (array $row) => (int) ($row['cantidad_total'] ?? $row['cantidad'] ?? 0)),
                'transporte_guardado' => array_map(static fn (array $row): array => [
                    'transporte' => (string) ($row['transporte'] ?? ''),
                    'cantidad' => (int) ($row['cantidad'] ?? 0),
                ], $transportRows),
                'supervisor_id' => (string) ($rqMina->supervisor_id ?? ''),
                'supervisor_pets_id' => (string) ($rqMina->supervisor_pets_id ?? ''),
            ]);

            return $rqMina->load($this->rqMinaLoadRelations());
        });
    }

    public function update(Usuario $usuario, RQMina $rqMina, array $payload): ?RQMina
    {
        Log::info('rqmina.update_payload_received', [
            'usuario_id' => (string) $usuario->id,
            'rq_mina_id' => (string) $rqMina->id,
            'mina_id' => (string) ($payload['mina_id'] ?? ''),
            'destino_tipo' => (string) ($payload['destino_tipo'] ?? ''),
            'destino_id' => (string) ($payload['destino_id'] ?? ''),
            'detalle_count' => count($payload['detalle'] ?? []),
            'detalle_total_cantidad' => collect($payload['detalle'] ?? [])->sum(fn (array $item) => (int) ($item['cantidad'] ?? 0)),
            'transporte_count' => count($payload['transporte'] ?? []),
            'plan_operativo_grupos_count' => count($payload['plan_operativo'] ?? []),
            'supervisor_id' => (string) ($payload['supervisor_id'] ?? ''),
            'supervisor_pets_id' => (string) ($payload['supervisor_pets_id'] ?? ''),
        ]);

        if (!$this->policy->update($usuario, $rqMina)) {
            return null;
        }

        $destination = $this->resolveDestination(
            usuario: $usuario,
            destinoTipo: $payload['destino_tipo'] ?? null,
            destinoId: $payload['destino_id'] ?? null,
            legacyMinaId: $payload['mina_id'] ?? $rqMina->mina_id,
            legacyMinaName: $payload['mina'] ?? null,
        );

        if (!$destination || !$this->policy->canAccessMina($usuario, $destination['mina_id'])) {
            return null;
        }

        return DB::transaction(function () use ($usuario, $rqMina, $payload, $destination): ?RQMina {
            $rqMina = RQMina::query()->whereKey($rqMina->getKey())->lockForUpdate()->first();
            if (!$rqMina || !$this->policy->update($usuario, $rqMina)) {
                return null;
            }

            $detallePayload = $this->resolveDetallePayload($payload);
            $rqMina->fill([
                'mina_id' => $destination['mina_id'],
                'destino_tipo' => $destination['tipo'],
                'destino_id' => $destination['id'],
                'destino_nombre' => $destination['nombre'],
                'supervisor_id' => $this->resolveSupervisorId($payload['supervisor_id'] ?? null),
                'supervisor_pets_id' => $this->resolveSupervisorId($payload['supervisor_pets_id'] ?? null),
                'area' => $payload['area'],
                'fecha_inicio' => $payload['fecha_inicio'],
                'fecha_fin' => $payload['fecha_fin'],
                'observaciones' => $payload['observaciones'] ?? null,
            ]);
            $rqMina->save();

            $rqMina->transportes()->delete();

            $rows = $this->replaceDetalle($rqMina, $detallePayload, $usuario);

            $transportRows = $this->buildTransporteRows((string) $rqMina->id, $payload['transporte'] ?? []);
            if (!empty($transportRows)) {
                $rqMina->transportes()->insert($transportRows);
            }

            $this->replacePlanOperativo($rqMina, $payload['plan_operativo'] ?? [], $usuario, $payload['plan_id'] ?? null);
            $this->rememberFieldOptions($usuario, $payload);

            Log::info('rqmina.detail_persisted', [
                'rq_mina_id' => (string) $rqMina->id,
                'detalle_guardado' => array_map(static fn (array $row): array => [
                    'puesto' => (string) ($row['puesto'] ?? ''),
                    'cantidad' => (int) ($row['cantidad'] ?? 0),
                ], $rows),
                'cantidad_puestos' => count($rows),
                'cantidad_total' => collect($rows)->sum(fn (array $row) => (int) ($row['cantidad_total'] ?? $row['cantidad'] ?? 0)),
                'transporte_guardado' => array_map(static fn (array $row): array => [
                    'transporte' => (string) ($row['transporte'] ?? ''),
                    'cantidad' => (int) ($row['cantidad'] ?? 0),
                ], $transportRows),
                'supervisor_id' => (string) ($rqMina->supervisor_id ?? ''),
                'supervisor_pets_id' => (string) ($rqMina->supervisor_pets_id ?? ''),
            ]);

            if (strtoupper((string) $rqMina->estado) === 'ENVIADO') {
                $this->rqProsergeService->syncFromRqMina($usuario, $rqMina->fresh('detalle'));
            }

            return $rqMina->load($this->rqMinaLoadRelations());
        }, 3);
    }

    public function updateGeneral(Usuario $usuario, RQMina $rqMina, array $payload): ?RQMina
    {
        Log::info('rqmina.update_general_payload_received', [
            'usuario_id' => (string) $usuario->id,
            'rq_mina_id' => (string) $rqMina->id,
            'mina_id' => (string) ($payload['mina_id'] ?? ''),
            'destino_tipo' => (string) ($payload['destino_tipo'] ?? ''),
            'destino_id' => (string) ($payload['destino_id'] ?? ''),
            'supervisor_id' => (string) ($payload['supervisor_id'] ?? ''),
            'supervisor_pets_id' => (string) ($payload['supervisor_pets_id'] ?? ''),
        ]);

        if (!$this->policy->update($usuario, $rqMina)) {
            return null;
        }

        $destination = $this->resolveDestination(
            usuario: $usuario,
            destinoTipo: $payload['destino_tipo'] ?? null,
            destinoId: $payload['destino_id'] ?? null,
            legacyMinaId: $payload['mina_id'] ?? $rqMina->mina_id,
            legacyMinaName: $payload['mina'] ?? null,
        );

        if (!$destination || !$this->policy->canAccessMina($usuario, $destination['mina_id'])) {
            return null;
        }

        return DB::transaction(function () use ($usuario, $rqMina, $payload, $destination): ?RQMina {
            $rqMina = RQMina::query()->whereKey($rqMina->getKey())->lockForUpdate()->first();
            if (!$rqMina || !$this->policy->update($usuario, $rqMina)) {
                return null;
            }

            $rqMina->fill([
                'mina_id' => $destination['mina_id'],
                'destino_tipo' => $destination['tipo'],
                'destino_id' => $destination['id'],
                'destino_nombre' => $destination['nombre'],
                'supervisor_id' => $this->resolveSupervisorId($payload['supervisor_id'] ?? null),
                'supervisor_pets_id' => $this->resolveSupervisorId($payload['supervisor_pets_id'] ?? null),
                'area' => $payload['area'],
                'fecha_inicio' => $payload['fecha_inicio'],
                'fecha_fin' => $payload['fecha_fin'],
                'observaciones' => $payload['observaciones'] ?? null,
            ]);
            if ($rqMina->isDirty(['fecha_inicio', 'fecha_fin'])) {
                $fueraDeRango = $rqMina->planes()
                    ->where(fn ($query) => $query
                        ->where('fecha_inicio', '<', $rqMina->fecha_inicio->toDateString())
                        ->orWhere('fecha_fin', '>', $rqMina->fecha_fin->toDateString()))
                    ->first();
                if ($fueraDeRango) {
                    throw new \InvalidArgumentException('Las fechas de la parada deben incluir el rango del plan '.$fueraDeRango->codigo.'. Ajusta las fechas del plan antes de acortar la parada.');
                }
            }
            $rqMina->save();
            $this->rememberFieldOptions($usuario, $payload);

            if (strtoupper((string) $rqMina->estado) === 'ENVIADO') {
                $this->rqProsergeService->syncFromRqMina($usuario, $rqMina->fresh('detalle'));
            }

            return $rqMina->load($this->rqMinaLoadRelations());
        }, 3);
    }

    public function send(Usuario $usuario, RQMina $rqMina): ?RQMina
    {
        return DB::transaction(function () use ($usuario, $rqMina): ?RQMina {
            $locked = RQMina::query()->whereKey($rqMina->getKey())->lockForUpdate()->first();
            if (!$locked || !$this->iniciarAtencionRrhh($usuario, $locked)) {
                return null;
            }

            return $locked->load($this->rqMinaLoadRelations());
        }, 3);
    }

    public function puedeIniciarAtencionRrhh(Usuario $usuario, RQMina $rqMina): bool
    {
        return $this->policy->send($usuario, $rqMina);
    }

    private function iniciarAtencionRrhh(Usuario $usuario, RQMina $rqMina): bool
    {
        if (!$this->puedeIniciarAtencionRrhh($usuario, $rqMina)) {
            return false;
        }

        $rqMina->load('detalle');
        if (!$rqMina->detalle->contains(fn (RQMinaDetalle $row): bool => $this->esCargoDePersonal((string) $row->puesto) && (int) $row->cantidad > 0)) {
            return false;
        }

        $rqMina->fill([
            'estado' => 'ENVIADO',
            'enviado_at' => now(),
        ]);
        $rqMina->save();

        try {
            $pedido = $this->rqProsergeService->syncFromRqMina($usuario, $rqMina);
        } catch (\Throwable $exception) {
            throw new RQMinaAtencionRrhhException('No se pudo registrar el pedido de personal en RQ Proserge. Vuelve a intentar el guardado.', previous: $exception);
        }
        if (!$pedido) {
            throw new RQMinaAtencionRrhhException('No se pudo registrar el pedido de personal en RQ Proserge. Vuelve a intentar el guardado.');
        }

        return true;
    }

    public function esCargoDePersonal(string $puesto): bool
    {
        $puesto = mb_strtolower(trim($puesto));

        return $puesto !== '' && !in_array($puesto, ['parada registrada', 'plan operativo'], true)
            && !str_starts_with($puesto, 'plan operativo - ');
    }

    public function revisionPlan(RQMina $rqMina, string $planId): string
    {
        $rqMina->loadMissing(['detalle', 'planes', 'actividadGrupos.actividades.turnos', 'actividadGrupos.transportes']);
        $plan = $rqMina->planes->firstWhere('id', $planId);
        if (!$plan && $planId !== '') {
            $plan = $rqMina->planes()->find($planId);
        }
        $grupos = $rqMina->actividadGrupos->filter(fn (RQMinaActividadGrupo $grupo): bool =>
            $grupo->rq_mina_plan_id === $planId || ($plan && $this->isDefaultPlan($plan) && !$grupo->rq_mina_plan_id)
        );

        return hash('sha256', json_encode([
            array_map($rqMina->getRawOriginal(...), ['id', 'estado', 'mina_id', 'area', 'fecha_inicio', 'fecha_fin', 'updated_at']),
            $plan?->getRawOriginal(),
            $rqMina->detalle->sortBy('id')->values()->toArray(),
            $grupos->sortBy('id')->values()->toArray(),
        ], JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));
    }

    public function updatePlanOperativo(Usuario $usuario, RQMina $rqMina, array $planOperativo, ?array $detallePayload = null, ?string $planId = null, bool $iniciarAtencionRrhh = false, ?string $revisionEsperada = null): ?RQMina
    {
        if (!$this->policy->update($usuario, $rqMina)) {
            return null;
        }

        return DB::transaction(function () use ($usuario, $rqMina, $planOperativo, $detallePayload, $planId, $iniciarAtencionRrhh, $revisionEsperada): ?RQMina {
            $rqMina = RQMina::query()->whereKey($rqMina->getKey())->lockForUpdate()->first();
            if (!$rqMina || !$this->policy->update($usuario, $rqMina)) {
                return null;
            }

            if ($revisionEsperada !== null && !hash_equals($this->revisionPlan($rqMina, (string) $planId), $revisionEsperada)) {
                throw new \InvalidArgumentException('Otra persona guardó cambios en esta parada. Revisa la versión actual antes de volver a guardar.');
            }

            if ($detallePayload !== null) {
                $this->replaceDetalle($rqMina, $detallePayload, $usuario);
            }

            $this->replacePlanOperativo($rqMina, $planOperativo, $usuario, $planId);
            $this->rememberFieldOptions($usuario, [
                'detalle' => $detallePayload ?? [],
                'plan_operativo' => $planOperativo,
            ]);

            if (strtoupper((string) $rqMina->estado) === 'ENVIADO') {
                $this->rqProsergeService->syncFromRqMina($usuario, $rqMina->load('detalle'));
            } elseif ($iniciarAtencionRrhh) {
                $this->iniciarAtencionRrhh($usuario, $rqMina);
            }

            return $rqMina->load($this->rqMinaLoadRelations());
        }, 3);
    }

    private function rqMinaLoadRelations(): array
    {
        return [
            'mina:id,nombre',
            'creador:id,email,personal_id',
            'creador.personal:id,nombre_completo',
            'supervisor:id,dni,nombre_completo,puesto,es_supervisor',
            'supervisorPets:id,dni,nombre_completo,puesto,es_supervisor',
            'detalle',
            'transportes',
            'planes.grupos.actividades.turnos',
            'planes.grupos.transportes',
            'actividadGrupos.actividades.turnos',
            'actividadGrupos.transportes',
        ];
    }

    private function rememberFieldOptions(?Usuario $usuario, array $payload): void
    {
        $this->rememberFieldOption($usuario, 'rq_mina.parada_nombre', $payload['area'] ?? null);
        $this->rememberFieldOption($usuario, 'rq_mina.parada_observaciones', $payload['observaciones'] ?? null);

        foreach (($payload['detalle'] ?? []) as $row) {
            $this->rememberFieldOption($usuario, 'rq_mina.detalle_puesto', $row['puesto'] ?? null);
        }

        foreach (($payload['transporte'] ?? []) as $row) {
            $this->rememberFieldOption($usuario, 'rq_mina.transporte', $row['transporte'] ?? null);
        }

        foreach (($payload['plan_operativo'] ?? []) as $group) {
            $this->rememberFieldOption($usuario, 'rq_mina.plan.area_operativa', $group['area_operativa'] ?? null);
            $this->rememberFieldOption($usuario, 'rq_mina.plan.modulo', $group['modulo'] ?? null);
            $this->rememberFieldOption($usuario, 'rq_mina.plan.grupo_nombre', $group['nombre'] ?? null);
            $this->rememberFieldOption($usuario, 'rq_mina.plan.grupo_observaciones', $group['observaciones'] ?? null);

            foreach (($group['actividades'] ?? []) as $activity) {
                $this->rememberFieldOption($usuario, 'rq_mina.plan.sait', $activity['sait'] ?? null);
                $this->rememberFieldOption($usuario, 'rq_mina.plan.sector', $activity['sector'] ?? null);
                $this->rememberFieldOption($usuario, 'rq_mina.plan.actividad_area', $activity['area'] ?? null);
                $this->rememberFieldOption($usuario, 'rq_mina.plan.ait_trabajo', $activity['ait_trabajo'] ?? null);
                $this->rememberFieldOption($usuario, 'rq_mina.plan.trabajos_relevantes', $activity['detalle_trabajos_relevantes'] ?? null);
                $this->rememberFieldOption($usuario, 'rq_mina.plan.supervisor_campo_dia', $activity['supervisor_campo_dia'] ?? null);
                $this->rememberFieldOption($usuario, 'rq_mina.plan.supervisor_campo_noche', $activity['supervisor_campo_noche'] ?? null);
                $this->rememberFieldOption($usuario, 'rq_mina.plan.supervisor_seguridad_dia', $activity['supervisor_seguridad_dia'] ?? null);
                $this->rememberFieldOption($usuario, 'rq_mina.plan.supervisor_seguridad_noche', $activity['supervisor_seguridad_noche'] ?? null);

            }

            foreach (($group['transportes'] ?? []) as $transport) {
                $this->rememberFieldOption($usuario, 'rq_mina.plan.transporte_alcance', $transport['alcance'] ?? null);
                $this->rememberFieldOption($usuario, 'rq_mina.plan.unidad_carga', $transport['unidad_carga'] ?? null);
                $this->rememberFieldOption($usuario, 'rq_mina.plan.unidades_transporte', $transport['unidades_transporte'] ?? null);
                $this->rememberFieldOption($usuario, 'rq_mina.plan.placas_transporte', $transport['placas_asignadas'] ?? null);
                $this->rememberFieldOption($usuario, 'rq_mina.plan.transporte_indicaciones', $transport['indicaciones'] ?? null);
            }
        }
    }

    private function rememberFieldOption(?Usuario $usuario, string $fieldKey, mixed $value): void
    {
        $text = preg_replace('/\s+/u', ' ', trim((string) $value));
        if (!$text) {
            return;
        }

        $text = mb_substr($text, 0, 1000);
        $normalized = $this->normalizeFieldOptionValue($text);
        if (!$normalized) {
            return;
        }

        try {
            $option = RQMinaFieldOption::query()
                ->where('field_key', $fieldKey)
                ->where('value_normalized', $normalized)
                ->first();

            if (!$option) {
                $option = new RQMinaFieldOption([
                    'id' => (string) Str::uuid(),
                    'field_key' => $fieldKey,
                    'value_normalized' => $normalized,
                    'usage_count' => 0,
                    'created_by_usuario_id' => $usuario?->id,
                ]);
            }

            $option->value = $text;
            $option->usage_count = ((int) $option->usage_count) + 1;
            $option->save();
        } catch (\Throwable $exception) {
            Log::warning('rqmina.field_option_remember_failed', [
                'field_key' => $fieldKey,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function normalizeFieldOptionValue(string $value): string
    {
        $normalized = Str::ascii(Str::lower(preg_replace('/\s+/u', ' ', trim($value))));

        return mb_substr($normalized, 0, 191);
    }

    public function delete(Usuario $usuario, RQMina $rqMina): bool
    {
        if (!$this->policy->delete($usuario, $rqMina)) {
            return false;
        }

        return (bool) DB::transaction(function () use ($rqMina, $usuario): bool {
            $rqId = (string) $rqMina->id;
            $lockedRq = RQMina::query()->whereKey($rqId)->lockForUpdate()->first();
            if (!$lockedRq || !$this->policy->delete($usuario, $lockedRq)) {
                return false;
            }
            $deleted = [];

            $planIds = $this->collectIdsByColumn('rq_mina_planes', 'rq_mina_id', $rqId);
            $transportServiceIds = $this->collectIdsByColumn('transporte_servicios', 'rq_mina_id', $rqId);
            $rqDetalleIds = $this->collectIdsByColumn('rq_mina_detalle', 'rq_mina_id', $rqId);
            $rqProsergeIds = $this->collectIdsByColumn('rq_proserge', 'rq_mina_id', $rqId);
            $grupoTrabajoIds = $this->uniqueIds(
                $this->collectIdsByColumn('grupo_trabajo', 'rq_mina_id', $rqId),
                $this->collectIdsWhereIn('grupo_trabajo', 'rq_proserge_id', $rqProsergeIds),
            );
            $grupoTrabajoDetalleIds = $this->collectIdsWhereIn('grupo_trabajo_detalle', 'grupo_trabajo_id', $grupoTrabajoIds);
            $assignmentIds = $this->uniqueIds(
                $this->collectIdsWhereIn('rq_proserge_detalle', 'rq_proserge_id', $rqProsergeIds),
                $this->collectIdsWhereIn('rq_proserge_detalle', 'rq_mina_detalle_id', $rqDetalleIds),
            );

            $asistenciaEncabezadoIds = $this->collectIdsWhereIn('asistencia_encabezado', 'grupo_trabajo_id', $grupoTrabajoIds);
            $asistenciaDetalleIds = $this->uniqueIds(
                $this->collectIdsWhereIn('asistencia_detalle', 'asistencia_id', $asistenciaEncabezadoIds, false),
                $this->collectIdsWhereIn('asistencia_detalle', 'asistencia_encabezado_id', $asistenciaEncabezadoIds, false),
            );

            $actividadGrupoIds = $this->collectIdsByColumn('rq_mina_actividad_grupos', 'rq_mina_id', $rqId);
            $actividadIds = $this->uniqueIds(
                $this->collectIdsByColumn('rq_mina_actividades', 'rq_mina_id', $rqId),
                $this->collectIdsWhereIn('rq_mina_actividades', 'grupo_id', $actividadGrupoIds),
                $this->collectIdsWhereIn('rq_mina_actividades', 'rq_mina_actividad_grupo_id', $actividadGrupoIds),
            );
            $actividadTransporteIds = $this->uniqueIds(
                $this->collectIdsByColumn('rq_mina_actividad_transportes', 'rq_mina_id', $rqId),
                $this->collectIdsWhereIn('rq_mina_actividad_transportes', 'grupo_id', $actividadGrupoIds),
                $this->collectIdsWhereIn('rq_mina_actividad_transportes', 'rq_mina_actividad_grupo_id', $actividadGrupoIds),
                $this->collectIdsWhereIn('rq_mina_actividad_transportes', 'actividad_id', $actividadIds),
                $this->collectIdsWhereIn('rq_mina_actividad_transportes', 'rq_mina_actividad_id', $actividadIds),
            );

            $herramientaListaIds = $this->collectIdsByColumn('parada_herramienta_listas', 'rq_mina_id', $rqId);
            $herramientaGrupoIds = $this->uniqueIds(
                $this->collectIdsWhereIn('parada_herramienta_grupos', 'lista_id', $herramientaListaIds),
                $this->collectIdsWhereIn('parada_herramienta_grupos', 'parada_herramienta_lista_id', $herramientaListaIds),
                $this->collectIdsWhereIn('parada_herramienta_grupos', 'grupo_trabajo_id', $grupoTrabajoIds),
            );

            // Evaluaciones tambien bloquea trabajador antes de sus evaluaciones.
            $attendanceWorkerIds = DB::table('asistencia_detalle')->whereIn('id', $asistenciaDetalleIds)
                ->pluck('trabajador_id')->filter()->unique()->all();
            Personal::query()->whereIn('id', $attendanceWorkerIds)->orderBy('id')->lockForUpdate()->get(['id']);

            $referenceScopes = [
                'grupo_trabajo' => ['rq_mina_id' => [$rqId], 'rq_proserge_id' => $rqProsergeIds, 'rq_mina_plan_id' => $planIds, 'rq_mina_actividad_grupo_id' => $actividadGrupoIds],
                'rq_proserge_detalle' => ['rq_proserge_id' => $rqProsergeIds, 'rq_mina_detalle_id' => $rqDetalleIds],
                'grupo_trabajo_detalle' => ['grupo_trabajo_id' => $grupoTrabajoIds, 'rq_proserge_detalle_id' => $assignmentIds],
                'grupo_trabajo_actividades' => ['grupo_trabajo_id' => $grupoTrabajoIds, 'rq_mina_actividad_id' => $actividadIds],
                'grupo_trabajo_detalle_actividades' => ['grupo_trabajo_detalle_id' => $grupoTrabajoDetalleIds, 'rq_mina_actividad_id' => $actividadIds],
                'asistencia_detalle' => ['asistencia_id' => $asistenciaEncabezadoIds, 'asistencia_encabezado_id' => $asistenciaEncabezadoIds, 'grupo_trabajo_detalle_id' => $grupoTrabajoDetalleIds, 'rq_proserge_detalle_id' => $assignmentIds],
                'faltas' => ['asistencia_detalle_id' => $asistenciaDetalleIds, 'asistencia_encabezado_id' => $asistenciaEncabezadoIds, 'asistencia_id' => $asistenciaEncabezadoIds, 'grupo_trabajo_id' => $grupoTrabajoIds, 'rq_mina_id' => [$rqId]],
                'rq_mina_actividad_grupos' => ['rq_mina_id' => [$rqId], 'rq_mina_plan_id' => $planIds],
                'rq_mina_actividades' => ['rq_mina_id' => [$rqId], 'grupo_id' => $actividadGrupoIds, 'rq_mina_actividad_grupo_id' => $actividadGrupoIds],
                'rq_mina_actividad_transportes' => ['rq_mina_id' => [$rqId], 'grupo_id' => $actividadGrupoIds, 'rq_mina_actividad_grupo_id' => $actividadGrupoIds, 'actividad_id' => $actividadIds, 'rq_mina_actividad_id' => $actividadIds, 'rq_mina_plan_id' => $planIds],
                'parada_herramienta_grupos' => ['lista_id' => $herramientaListaIds, 'parada_herramienta_lista_id' => $herramientaListaIds, 'grupo_trabajo_id' => $grupoTrabajoIds],
                'transporte_servicios' => ['rq_mina_id' => [$rqId], 'rq_mina_plan_id' => $planIds],
                'transporte_servicio_alcances' => ['transporte_servicio_id' => $transportServiceIds, 'rq_mina_actividad_grupo_id' => $actividadGrupoIds, 'rq_mina_actividad_id' => $actividadIds, 'grupo_trabajo_id' => $grupoTrabajoIds],
                'transporte_servicio_pasajeros' => ['transporte_servicio_id' => $transportServiceIds, 'grupo_trabajo_detalle_id' => $grupoTrabajoDetalleIds],
                'parada_ejecucion_resumen' => ['rq_mina_id' => [$rqId], 'rq_mina_plan_id' => $planIds, 'rq_mina_actividad_grupo_id' => $actividadGrupoIds, 'rq_mina_actividad_id' => $actividadIds],
            ];
            foreach ($referenceScopes as $table => $columns) {
                $this->assertScopedReferences($table, $columns);
            }

            $evaluatedWorkerIds = [];
            if ($this->tableHasColumn('evaluacion_desempeno', 'asistencia_detalle_id')) {
                $evaluatedWorkerIds = DB::table('evaluacion_desempeno')
                    ->whereIn('asistencia_detalle_id', $asistenciaDetalleIds)
                    ->lockForUpdate()
                    ->pluck('trabajador_id')->unique()->all();
            }

            foreach ([
                'faltas',
                'evaluacion_desempeno',
                'evaluacion_supervisor',
                'evaluacion_residente',
                'promedio_desempeno',
            ] as $table) {
                $this->deleteWhereIn($table, 'asistencia_detalle_id', $asistenciaDetalleIds, $deleted);
                $this->deleteWhereIn($table, 'asistencia_id', $asistenciaEncabezadoIds, $deleted);
                $this->deleteWhereIn($table, 'asistencia_encabezado_id', $asistenciaEncabezadoIds, $deleted);
                $this->deleteWhereIn($table, 'grupo_trabajo_id', $grupoTrabajoIds, $deleted);
                $this->deleteByColumn($table, 'rq_mina_id', $rqId, $deleted);
            }

            foreach ($evaluatedWorkerIds as $workerId) {
                app(\App\Modules\Evaluaciones\Services\PromedioDesempenoService::class)->refreshForTrabajador((string) $workerId);
            }

            $this->deleteWhereIn('asistencia_detalle', 'id', $asistenciaDetalleIds, $deleted);
            $this->deleteWhereIn('asistencia_detalle', 'asistencia_id', $asistenciaEncabezadoIds, $deleted);
            $this->deleteWhereIn('asistencia_detalle', 'asistencia_encabezado_id', $asistenciaEncabezadoIds, $deleted);
            $this->deleteWhereIn('asistencia_encabezado', 'id', $asistenciaEncabezadoIds, $deleted);

            $this->deleteWhereIn('parada_herramienta_items', 'grupo_id', $herramientaGrupoIds, $deleted);
            $this->deleteWhereIn('parada_herramienta_items', 'parada_herramienta_grupo_id', $herramientaGrupoIds, $deleted);
            $this->deleteWhereIn('parada_herramienta_grupos', 'id', $herramientaGrupoIds, $deleted);
            $this->deleteWhereIn('parada_herramienta_listas', 'id', $herramientaListaIds, $deleted);

            $this->deleteWhereIn('transporte_servicio_eventos', 'transporte_servicio_id', $transportServiceIds, $deleted);
            $this->deleteWhereIn('transporte_servicio_pasajeros', 'transporte_servicio_id', $transportServiceIds, $deleted);
            $this->deleteWhereIn('transporte_servicio_alcances', 'transporte_servicio_id', $transportServiceIds, $deleted);
            $this->deleteWhereIn('transporte_servicios', 'id', $transportServiceIds, $deleted);
            $this->deleteByColumn('parada_ejecucion_resumen', 'rq_mina_id', $rqId, $deleted);

            // Las actividades no pueden borrarse mientras tengan asignaciones principales.
            $this->deleteWhereIn('grupo_trabajo_detalle_actividades', 'grupo_trabajo_detalle_id', $grupoTrabajoDetalleIds, $deleted);
            $this->deleteWhereIn('grupo_trabajo_actividades', 'grupo_trabajo_id', $grupoTrabajoIds, $deleted);

            $this->deleteWhereIn('rq_mina_actividad_transporte_eventos', 'transporte_id', $actividadTransporteIds, $deleted);
            $this->deleteWhereIn('rq_mina_actividad_transporte_eventos', 'rq_mina_actividad_transporte_id', $actividadTransporteIds, $deleted);
            $this->deleteByColumn('rq_mina_actividad_transporte_eventos', 'rq_mina_id', $rqId, $deleted);
            $this->deleteWhereIn('rq_mina_actividad_transportes', 'id', $actividadTransporteIds, $deleted);
            $this->deleteWhereIn('rq_mina_actividad_turnos', 'actividad_id', $actividadIds, $deleted);
            $this->deleteWhereIn('rq_mina_actividad_turnos', 'rq_mina_actividad_id', $actividadIds, $deleted);
            $this->deleteWhereIn('rq_mina_actividades', 'id', $actividadIds, $deleted);
            $this->deleteWhereIn('rq_mina_actividad_grupos', 'id', $actividadGrupoIds, $deleted);

            foreach ([
                'rq_mina_transporte_detalle',
                'rq_mina_transportes',
                'rq_mina_transporte_detalles',
                'rq_mina_supervisores',
                'rq_mina_registro_supervisores',
                'rq_mina_supervisor_registros',
                'rq_mina_historial',
                'rq_mina_comentarios',
            ] as $table) {
                $this->deleteByColumn($table, 'rq_mina_id', $rqId, $deleted);
            }

            $this->deleteWhereIn('rq_mina_detalle_cambios', 'rq_mina_detalle_id', $rqDetalleIds, $deleted);
            $this->deleteWhereIn('rq_mina_detalle_cambios', 'rq_proserge_id', $rqProsergeIds, $deleted);
            $this->deleteByColumn('rq_mina_detalle_cambios', 'rq_mina_id', $rqId, $deleted);

            $this->deleteWhereIn('rq_proserge_detalle', 'rq_proserge_id', $rqProsergeIds, $deleted);
            $this->deleteWhereIn('rq_proserge_detalle', 'rq_mina_detalle_id', $rqDetalleIds, $deleted);

            $this->deleteWhereIn('grupo_trabajo_detalle', 'grupo_trabajo_id', $grupoTrabajoIds, $deleted);
            $this->deleteWhereIn('grupo_trabajo_detalles', 'grupo_trabajo_id', $grupoTrabajoIds, $deleted);
            $this->deleteWhereIn('grupo_trabajo', 'id', $grupoTrabajoIds, $deleted);

            $this->deleteWhereIn('rq_proserge', 'id', $rqProsergeIds, $deleted);
            $this->deleteWhereIn('rq_mina_detalle', 'id', $rqDetalleIds, $deleted);
            $this->deleteWhereIn('rq_mina_planes', 'id', $planIds, $deleted);

            $rqDeleted = RQMina::query()->whereKey($rqId)->delete();
            $this->addDeletedCount($deleted, 'rq_mina', $rqDeleted);

            $audit = [
                'rq_mina_id' => $rqId,
                'actor_usuario_id' => (string) $usuario->id,
                'rq_proserge_ids' => $rqProsergeIds,
                'grupo_trabajo_ids' => $grupoTrabajoIds,
                'deleted' => $deleted,
            ];
            DB::afterCommit(static fn () => Log::info('rqmina.deleted_with_dependencies', $audit));

            return $rqDeleted > 0;
        }, 3);
    }

    private function assertScopedReferences(string $table, array $referenceScopes): void
    {
        $columns = [];
        foreach ($referenceScopes as $column => $ids) {
            if ($this->tableHasColumn($table, $column)) {
                $columns[$column] = $ids;
            }
        }
        if ($columns === []) {
            return;
        }
        $hasCrossedReferences = DB::table($table)
            ->where(function ($query) use ($columns): void {
                foreach ($columns as $column => $ids) {
                    $query->orWhereIn($column, $ids);
                }
            })->where(function ($query) use ($columns): void {
                foreach ($columns as $column => $ids) {
                    $query->orWhere(function ($reference) use ($column, $ids): void {
                        $reference->whereNotNull($column)->whereNotIn($column, $ids);
                    });
                }
            })->lockForUpdate()->exists();
        if ($hasCrossedReferences) {
            throw new RQMinaDeletionConflictException;
        }
    }

    private function collectIdsByColumn(string $table, string $column, string $value): array
    {
        if (!$this->tableHasColumn($table, $column) || !Schema::hasColumn($table, 'id')) {
            return [];
        }

        return DB::table($table)
            ->where($column, $value)
            ->lockForUpdate()
            ->pluck('id')
            ->map(fn ($id): string => (string) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function collectIdsWhereIn(string $table, string $column, array $values, bool $lock = true): array
    {
        $values = $this->uniqueIds($values);

        if (empty($values) || !$this->tableHasColumn($table, $column) || !Schema::hasColumn($table, 'id')) {
            return [];
        }

        $query = DB::table($table)->whereIn($column, $values);
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query
            ->pluck('id')
            ->map(fn ($id): string => (string) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function deleteByColumn(string $table, string $column, string $value, array &$deleted): void
    {
        if (!$this->tableHasColumn($table, $column)) {
            return;
        }

        $this->addDeletedCount($deleted, $table, DB::table($table)->where($column, $value)->delete());
    }

    private function deleteWhereIn(string $table, string $column, array $values, array &$deleted): void
    {
        $values = $this->uniqueIds($values);

        if (empty($values) || !$this->tableHasColumn($table, $column)) {
            return;
        }

        $this->addDeletedCount($deleted, $table, DB::table($table)->whereIn($column, $values)->delete());
    }

    private function tableHasColumn(string $table, string $column): bool
    {
        return Schema::hasTable($table) && Schema::hasColumn($table, $column);
    }

    private function addDeletedCount(array &$deleted, string $table, int $count): void
    {
        if ($count <= 0) {
            return;
        }

        $deleted[$table] = ($deleted[$table] ?? 0) + $count;
    }

    private function uniqueIds(array ...$groups): array
    {
        return collect($groups)
            ->flatten()
            ->map(fn ($id): string => (string) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function canUpdate(Usuario $usuario, RQMina $rqMina): bool
    {
        return $this->policy->update($usuario, $rqMina);
    }

    public function canAccessMina(Usuario $usuario, string $minaId): bool
    {
        return $this->policy->canAccessMina($usuario, $minaId);
    }

    private function isPrivileged(Usuario $usuario): bool
    {
        return count(array_intersect(PermissionMatrix::activeRoleNames($usuario), ['ADMIN', 'GERENTE', 'SUPERADMIN'])) > 0
            || PermissionMatrix::userCanDirect($usuario, 'rq_mina', 'administrar');
    }

    private function applyMineScope($query, Usuario $usuario): void
    {
        if ($this->isPrivileged($usuario)) {
            return;
        }

        $scopeTable = \Illuminate\Support\Facades\Schema::hasTable('usuario_mina_scope') ? 'usuario_mina_scope' : 'usuario_mina_scopes';
        $minaIds = \DB::table($scopeTable)->where('usuario_id', $usuario->id)->pluck('mina_id');
        $query->whereIn('mina_id', $minaIds);
    }

    public function getAvailableMinas(Usuario $usuario): Collection
    {
        if ($this->isPrivileged($usuario)) {
            return Mina::query()->where('estado', 'ACTIVO')->orderBy('nombre')->get(['id', 'nombre']);
        }

        $minaIds = DB::table('usuario_mina_scope')->where('usuario_id', $usuario->id)->pluck('mina_id');

        Log::info('rqmina.available_minas_scope_loaded', [
            'usuario_id' => (string) $usuario->id,
            'scope_minas' => $minaIds->map(fn ($id) => (string) $id)->values()->all(),
        ]);

        return Mina::query()
            ->whereIn('id', $minaIds)
            ->where('estado', 'ACTIVO')
            ->orderBy('nombre')
            ->get(['id', 'nombre']);
    }

    public function getLugarOptions(Usuario $usuario): Collection
    {
        $minas = $this->getAvailableMinas($usuario)
            ->map(fn (Mina $mina): array => [
                'tipo' => 'MINA',
                'id' => (string) $mina->id,
                'nombre' => (string) $mina->nombre,
                'label' => 'Mina - '.$mina->nombre,
            ]);

        $talleres = Taller::query()
            ->where('estado', 'ACTIVO')
            ->orderBy('nombre')
            ->get(['id', 'nombre'])
            ->map(fn (Taller $taller): array => [
                'tipo' => 'TALLER',
                'id' => (string) $taller->id,
                'nombre' => (string) $taller->nombre,
                'label' => 'Taller - '.$taller->nombre,
            ]);

        $oficinas = Oficina::query()
            ->where('estado', 'ACTIVO')
            ->orderBy('nombre')
            ->get(['id', 'nombre'])
            ->map(fn (Oficina $oficina): array => [
                'tipo' => 'OFICINA',
                'id' => (string) $oficina->id,
                'nombre' => (string) $oficina->nombre,
                'label' => 'Oficina - '.$oficina->nombre,
            ]);

        return $minas->concat($talleres)->concat($oficinas)->values();
    }

    public function resolveDestination(
        Usuario $usuario,
        mixed $destinoTipo = null,
        mixed $destinoId = null,
        mixed $legacyMinaId = null,
        mixed $legacyMinaName = null,
    ): ?array {
        $tipo = strtoupper(trim((string) $destinoTipo));
        $id = trim((string) $destinoId);
        $legacyId = trim((string) $legacyMinaId);
        $legacyName = trim((string) $legacyMinaName);

        if ($tipo === '' && $id === '') {
            if ($legacyId !== '') {
                $tipo = 'MINA';
                $id = $legacyId;
            } elseif ($legacyName !== '') {
                $mina = $this->findAvailableMinaByName($usuario, $legacyName);
                if (!$mina) {
                    return null;
                }

                return [
                    'tipo' => 'MINA',
                    'id' => (string) $mina->id,
                    'nombre' => (string) $mina->nombre,
                    'mina_id' => (string) $mina->id,
                ];
            }
        }

        if (!in_array($tipo, ['MINA', 'TALLER', 'OFICINA'], true) || $id === '') {
            return null;
        }

        if ($tipo === 'MINA') {
            $mina = Mina::query()
                ->where('id', $id)
                ->where('estado', 'ACTIVO')
                ->first(['id', 'nombre']);

            return $mina ? [
                'tipo' => 'MINA',
                'id' => (string) $mina->id,
                'nombre' => (string) $mina->nombre,
                'mina_id' => (string) $mina->id,
            ] : null;
        }

        $item = $tipo === 'TALLER'
            ? Taller::query()->where('id', $id)->where('estado', 'ACTIVO')->first(['id', 'nombre'])
            : Oficina::query()->where('id', $id)->where('estado', 'ACTIVO')->first(['id', 'nombre']);

        if (!$item) {
            return null;
        }

        $anchorMinaId = $this->resolveAnchorMinaId($usuario, $legacyId);
        if (!$anchorMinaId) {
            return null;
        }

        return [
            'tipo' => $tipo,
            'id' => (string) $item->id,
            'nombre' => (string) $item->nombre,
            'mina_id' => $anchorMinaId,
        ];
    }

    private function normalizeDetalleRows(mixed $items): array
    {
        if (!is_array($items)) {
            return [];
        }

        $unique = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $puesto = preg_replace('/\s+/u', ' ', trim((string) ($item['puesto'] ?? '')));
            $cantidad = max(0, (int) ($item['cantidad'] ?? 0));
            $key = $this->normalizeFieldOptionValue($puesto);

            if ($puesto === '' || $cantidad <= 0 || $key === '') {
                continue;
            }

            if (!isset($unique[$key])) {
                $unique[$key] = [
                    'puesto' => $puesto,
                    'cantidad' => 0,
                ];
            }

            $unique[$key]['cantidad'] += $cantidad;
        }

        return array_values($unique);
    }

    private function backupForCantidad(int $cantidad): int
    {
        return (int) round(max(0, $cantidad) * 0.2);
    }

    private function buildDetalleRow(string $rqMinaId, array $item, int $cantidadAtendida = 0, ?string $id = null): array
    {
        $cantidad = max(0, (int) ($item['cantidad'] ?? 0));
        $backup = $this->backupForCantidad($cantidad);

        return [
            'id' => $id ?: (string) Str::uuid(),
            'rq_mina_id' => $rqMinaId,
            'puesto' => trim((string) ($item['puesto'] ?? '')),
            'cantidad' => $cantidad,
            'cantidad_backup' => $backup,
            'cantidad_total' => $cantidad + $backup,
            'cantidad_atendida' => max(0, $cantidadAtendida),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    private function buildDetalleRows(string $rqMinaId, array $items): array
    {
        return collect($items)
            ->map(fn (array $item): array => $this->buildDetalleRow($rqMinaId, $item))
            ->values()
            ->all();
    }

    private function replaceDetalle(RQMina $rqMina, array $detallePayload, Usuario $usuario): array
    {
        $normalized = $this->normalizeDetalleRows($detallePayload);
        $existingRows = $rqMina->detalle()->lockForUpdate()->get();
        $trackChanges = $this->shouldTrackDetalleChanges($rqMina);
        $existingByKey = [];

        foreach ($existingRows as $row) {
            $key = $this->normalizeFieldOptionValue((string) $row->puesto);
            if ($key !== '' && !isset($existingByKey[$key])) {
                $existingByKey[$key] = $row;
            }
        }

        $keptIds = [];
        foreach ($normalized as $item) {
            $key = $this->normalizeFieldOptionValue((string) $item['puesto']);
            if (isset($existingByKey[$key])) {
                $keptIds[(string) $existingByKey[$key]->id] = true;
            }
        }

        foreach ($existingRows as $row) {
            if (!isset($keptIds[(string) $row->id]) && $row->asignaciones()->exists()) {
                throw new \InvalidArgumentException('No se puede quitar ni renombrar el puesto «'.$row->puesto.'» porque tiene historial de asignaciones. Conserva el puesto y revisa el pedido con RR. HH.');
            }
        }

        $rowsForLog = [];
        $assignmentsRetired = false;
        foreach ($normalized as $item) {
            $key = $this->normalizeFieldOptionValue((string) ($item['puesto'] ?? ''));
            $existing = $key !== '' ? ($existingByKey[$key] ?? null) : null;

            if ($existing) {
                $previousTotal = (int) ($existing->cantidad_total ?: $existing->cantidad);
                $previousCantidad = (int) $existing->cantidad;
                $row = $this->buildDetalleRow(
                    (string) $rqMina->id,
                    $item,
                    (int) $existing->cantidad_atendida,
                    (string) $existing->id
                );
                $update = $row;
                unset($update['id'], $update['rq_mina_id'], $update['created_at']);
                $existing->fill($update);
                $existing->save();

                $removedAssignments = $this->trimAssignmentsForDetalle($existing, (int) $row['cantidad_total'], $usuario);
                $assignmentsRetired = $assignmentsRetired || $removedAssignments > 0;
                if ($trackChanges && ($previousTotal !== (int) $row['cantidad_total'] || $previousCantidad !== (int) $row['cantidad'])) {
                    $tipo = (int) $row['cantidad_total'] > $previousTotal
                        ? RQMinaDetalleCambio::TIPO_CANTIDAD_AUMENTADA
                        : RQMinaDetalleCambio::TIPO_CANTIDAD_REDUCIDA;

                    $this->recordDetalleChange(
                        rqMina: $rqMina,
                        detalle: $existing,
                        puesto: (string) $row['puesto'],
                        tipo: $tipo,
                        cantidadAnterior: $previousTotal,
                        cantidadNueva: (int) $row['cantidad_total'],
                        asignacionesRetiradas: $removedAssignments,
                        usuario: $usuario,
                        mensaje: $this->detalleChangeMessage($tipo, (string) $row['puesto'], $previousTotal, (int) $row['cantidad_total'], $removedAssignments)
                    );
                } elseif ($removedAssignments > 0) {
                    $previousAssigned = (int) $row['cantidad_total'] + $removedAssignments;
                    $this->recordDetalleChange(
                        rqMina: $rqMina,
                        detalle: $existing,
                        puesto: (string) $row['puesto'],
                        tipo: RQMinaDetalleCambio::TIPO_CANTIDAD_REDUCIDA,
                        cantidadAnterior: $previousAssigned,
                        cantidadNueva: (int) $row['cantidad_total'],
                        asignacionesRetiradas: $removedAssignments,
                        usuario: $usuario,
                        mensaje: $this->detalleChangeMessage(RQMinaDetalleCambio::TIPO_CANTIDAD_REDUCIDA, (string) $row['puesto'], $previousAssigned, (int) $row['cantidad_total'], $removedAssignments)
                    );
                }

                $rowsForLog[] = $row;
                continue;
            }

            $row = $this->buildDetalleRow((string) $rqMina->id, $item);
            /** @var RQMinaDetalle $created */
            $created = $rqMina->detalle()->create($row);
            if ($trackChanges) {
                $this->recordDetalleChange(
                    rqMina: $rqMina,
                    detalle: $created,
                    puesto: (string) $row['puesto'],
                    tipo: RQMinaDetalleCambio::TIPO_PUESTO_AGREGADO,
                    cantidadAnterior: 0,
                    cantidadNueva: (int) $row['cantidad_total'],
                    asignacionesRetiradas: 0,
                    usuario: $usuario,
                    mensaje: $this->detalleChangeMessage(RQMinaDetalleCambio::TIPO_PUESTO_AGREGADO, (string) $row['puesto'], 0, (int) $row['cantidad_total'], 0)
                );
            }
            $rowsForLog[] = $row;
        }

        foreach ($existingRows as $row) {
            if (isset($keptIds[(string) $row->id])) {
                continue;
            }

            $previousTotal = (int) ($row->cantidad_total ?: $row->cantidad);

            if ($trackChanges) {
                $this->recordDetalleChange(
                    rqMina: $rqMina,
                    detalle: $row,
                    puesto: (string) $row->puesto,
                    tipo: RQMinaDetalleCambio::TIPO_PUESTO_RETIRADO,
                    cantidadAnterior: $previousTotal,
                    cantidadNueva: 0,
                    asignacionesRetiradas: 0,
                    usuario: $usuario,
                    mensaje: $this->detalleChangeMessage(RQMinaDetalleCambio::TIPO_PUESTO_RETIRADO, (string) $row->puesto, $previousTotal, 0, 0)
                );
            }

            $row->delete();
        }

        if ($assignmentsRetired) {
            $this->rqProsergeService->recalculateEstadoForRqMina((string) $rqMina->id);
        }

        return $rowsForLog;
    }

    private function shouldTrackDetalleChanges(RQMina $rqMina): bool
    {
        return strtoupper((string) $rqMina->estado) === 'ENVIADO'
            || $rqMina->rqProserge()->exists();
    }

    private function trimAssignmentsForDetalle(RQMinaDetalle $detalle, int $targetTotal, Usuario $usuario): int
    {
        $assignments = $detalle->asignaciones()
            ->whereIn('estado', RQProsergeDetalle::ESTADOS_ACTIVOS)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->get(['id', 'rq_proserge_id']);

        $surplus = max(0, $assignments->count() - $targetTotal);
        if ($surplus === 0) {
            return 0;
        }

        $idsToRetire = $assignments->take($surplus)->pluck('id');
        $retirements = $detalle->asignaciones()
            ->whereIn('id', $idsToRetire)
            ->whereIn('estado', RQProsergeDetalle::ESTADOS_ACTIVOS)
            ->whereHas('rqProserge', fn ($rq) => $rq->where('rq_mina_id', $detalle->rq_mina_id));

        if ($retirements->count() !== $surplus) {
            throw new \InvalidArgumentException('No se puede reducir el puesto «'.$detalle->puesto.'» porque hay asignaciones vinculadas a otra parada. Revisa esos vínculos con RR. HH.');
        }

        $this->ensureAssignmentsCanBeRetired($detalle, $idsToRetire);

        $retirements->update([
            'estado' => RQProsergeDetalle::ESTADO_RETIRADO,
            'retirado_por_id' => $usuario->id,
            'retirado_at' => now(),
            'motivo_retiro' => 'Reducción del pedido de personal en RQ Mina.',
        ]);

        return $surplus;
    }

    private function ensureAssignmentsCanBeRetired(RQMinaDetalle $detalle, Collection $assignmentIds): void
    {
        if (Schema::hasColumn('grupo_trabajo_detalle', 'rq_proserge_detalle_id')) {
            $distributions = DB::table('grupo_trabajo_detalle')->whereIn('rq_proserge_detalle_id', $assignmentIds);
            if (Schema::hasColumn('grupo_trabajo_detalle', 'estado_distribucion')) {
                $distributions->where(fn ($query) => $query
                    ->whereIn('estado_distribucion', \App\Models\GrupoTrabajoDetalle::ESTADOS_DISTRIBUCION_ACTIVOS)
                    ->orWhereNull('estado_distribucion'));
            }

            if ($distributions->exists()) {
                throw new \InvalidArgumentException('No se puede reducir el puesto «'.$detalle->puesto.'» porque las asignaciones a retirar siguen distribuidas en Man Power. Revisa la distribución antes de reducir el pedido.');
            }
        }

        if (Schema::hasColumn('asistencia_detalle', 'rq_proserge_detalle_id')
            && DB::table('asistencia_detalle')->whereIn('rq_proserge_detalle_id', $assignmentIds)->exists()) {
            throw new \InvalidArgumentException('No se puede reducir el puesto «'.$detalle->puesto.'» porque las asignaciones a retirar tienen asistencia registrada. Revisa el pedido con RR. HH.');
        }
    }

    private function recordDetalleChange(
        RQMina $rqMina,
        ?RQMinaDetalle $detalle,
        string $puesto,
        string $tipo,
        ?int $cantidadAnterior,
        ?int $cantidadNueva,
        int $asignacionesRetiradas,
        ?Usuario $usuario,
        string $mensaje
    ): void {
        $rqProsergeId = $rqMina->rqProserge()
            ->orderByDesc('created_at')
            ->value('id');

        RQMinaDetalleCambio::query()->create([
            'id' => (string) Str::uuid(),
            'rq_mina_id' => (string) $rqMina->id,
            'rq_mina_detalle_id' => $detalle?->id,
            'rq_proserge_id' => $rqProsergeId,
            'puesto' => $puesto,
            'tipo' => $tipo,
            'cantidad_anterior' => $cantidadAnterior,
            'cantidad_nueva' => $cantidadNueva,
            'asignaciones_retiradas' => max(0, $asignacionesRetiradas),
            'mensaje' => $mensaje,
            'estado' => RQMinaDetalleCambio::ESTADO_PENDIENTE,
            'created_by_usuario_id' => $usuario?->id,
        ]);
    }

    private function detalleChangeMessage(string $tipo, string $puesto, int $anterior, int $nuevo, int $retiradas): string
    {
        $accion = match ($tipo) {
            RQMinaDetalleCambio::TIPO_PUESTO_AGREGADO => 'Se agrego el cargo',
            RQMinaDetalleCambio::TIPO_PUESTO_RETIRADO => 'Se retiro el cargo',
            RQMinaDetalleCambio::TIPO_CANTIDAD_AUMENTADA => 'Aumento la cantidad solicitada para',
            RQMinaDetalleCambio::TIPO_CANTIDAD_REDUCIDA => 'Disminuyo la cantidad solicitada para',
            default => 'Cambio el pedido de',
        };

        $mensaje = sprintf('%s %s: %d -> %d.', $accion, $puesto, $anterior, $nuevo);

        if ($retiradas > 0) {
            $mensaje .= sprintf(' Se retiro %d asignacion(es) empezando por la ultima registrada.', $retiradas);
        }

        return $mensaje;
    }

    private function buildTransporteRows(string $rqMinaId, array $items): array
    {
        return collect($items)
            ->filter(fn ($item): bool => is_array($item))
            ->map(function (array $item) use ($rqMinaId): ?array {
                $transporte = trim((string) ($item['transporte'] ?? ''));
                $cantidad = (int) ($item['cantidad'] ?? 0);

                if ($transporte === '' || $cantidad <= 0) {
                    return null;
                }

                return [
                    'id' => (string) Str::uuid(),
                    'rq_mina_id' => $rqMinaId,
                    'transporte' => $transporte,
                    'cantidad' => $cantidad,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    private function resolveDetallePayload(array $payload): array
    {
        $detalle = $this->normalizeDetalleRows($payload['detalle'] ?? []);

        if (!empty($detalle)) {
            return $detalle;
        }

        $fromPlan = collect($payload['plan_operativo'] ?? [])
            ->filter(fn ($group): bool => is_array($group) && !empty($group['actividades'] ?? []))
            ->map(function (array $group): array {
                $label = trim(implode(' / ', array_filter([
                    (string) ($group['area_operativa'] ?? ''),
                    (string) ($group['modulo'] ?? ''),
                    (string) ($group['nombre'] ?? ''),
                ])));

                return [
                    'puesto' => $label !== '' ? 'Plan operativo - ' . $label : 'Plan operativo',
                    'cantidad' => max(1, count($group['actividades'] ?? [])),
                ];
            })
            ->values()
            ->all();

        if (!empty($fromPlan)) {
            return $this->normalizeDetalleRows($fromPlan);
        }

        return [
            [
                'puesto' => 'Parada registrada',
                'cantidad' => 1,
            ],
        ];
    }

    private function replacePlanOperativo(RQMina $rqMina, mixed $groups, ?Usuario $usuario = null, ?string $planId = null): void
    {
        $plan = $this->planService->resolvePlanForLegacyPayload($rqMina, $planId, $usuario);
        $previousTransportes = $this->snapshotActividadTransportes($rqMina, $plan);
        $normalized = $this->normalizePlanOperativo($groups);
        $gruposExistentes = $this->gruposDelPlan($rqMina, $plan)->keyBy(fn ($grupo): string => $this->rowIdKey($grupo->id));
        $transportesBloqueados = RQMinaActividadTransporte::query()
            ->whereIn('grupo_id', $gruposExistentes->modelKeys())
            ->lockForUpdate()
            ->get();
        foreach ($gruposExistentes as $grupoExistente) {
            $grupoExistente->setRelation('transportes', $transportesBloqueados->where('grupo_id', $grupoExistente->id)->values());
        }
        $normalized = $this->restaurarIdentidadesLegacy($normalized, $gruposExistentes);

        // El plan es dueno del requerimiento, no de la atencion logistica. El pool de
        // reserva rescata placas, documentos, estados y recepcion de los requerimientos
        // que ya no se reutilizan por id.
        $logisticaReservada = $this->reservarDatosLogisticos($gruposExistentes, $this->idsTransporteDelPayload($normalized));
        $normalized = $this->aplicarDatosLogisticosReservados($normalized, $logisticaReservada);
        $this->validarRetirosDelPlan($gruposExistentes, $normalized);

        $this->recordTransportPlanChanges($rqMina, $previousTransportes, $normalized, $usuario);

        $gruposConservados = [];

        foreach ($normalized as $groupIndex => $group) {
            $grupo = $gruposExistentes->get($this->rowIdKey($group['id'] ?? null));
            $atributosGrupo = [
                'rq_mina_id' => (string) $rqMina->id,
                'rq_mina_plan_id' => (string) $plan->id,
                'area_operativa' => $group['area_operativa'],
                'modulo' => $group['modulo'],
                'nombre' => $group['nombre'],
                'observaciones' => $group['observaciones'],
                'orden' => $groupIndex + 1,
            ];

            if ($grupo) {
                $grupo->forceFill($atributosGrupo)->save();
            } else {
                $grupo = RQMinaActividadGrupo::query()->create(['id' => (string) Str::uuid(), ...$atributosGrupo]);
            }

            $gruposConservados[$grupo->id] = true;
            $grupo->load('actividades.turnos');
            $actividadesExistentes = $grupo->actividades->keyBy(fn ($actividad): string => $this->rowIdKey($actividad->id));
            $transportesExistentes = $transportesBloqueados->where('grupo_id', $grupo->id)->keyBy(fn ($transporte): string => $this->rowIdKey($transporte->id));

            $actividadIdsByClientKey = [];
            $actividadesDelGrupo = [];

            foreach ($group['actividades'] as $activityIndex => $activity) {
                $actividad = $actividadesExistentes->get($this->rowIdKey($activity['id'] ?? null));
                $atributosActividad = [
                    'grupo_id' => (string) $grupo->id,
                    'sait' => $activity['sait'],
                    'sector' => $activity['sector'],
                    'area' => $activity['area'],
                    'ait_trabajo' => $activity['ait_trabajo'],
                    'ot_obligatorio' => array_key_exists('ot_obligatorio', $activity)
                        ? $activity['ot_obligatorio']
                        : ($activity['ait_trabajo'] === null ? $actividad?->ot_obligatorio : null),
                    'detalle_trabajos_relevantes' => $activity['detalle_trabajos_relevantes'],
                    'supervisor_campo_dia' => $activity['supervisor_campo_dia'],
                    'supervisor_campo_noche' => $activity['supervisor_campo_noche'],
                    'supervisor_seguridad_dia' => $activity['supervisor_seguridad_dia'],
                    'supervisor_seguridad_noche' => $activity['supervisor_seguridad_noche'],
                    'orden' => $activityIndex + 1,
                ];

                if ($actividad) {
                    $actividad->forceFill($atributosActividad)->save();
                } else {
                    $actividad = RQMinaActividad::query()->create(['id' => (string) Str::uuid(), ...$atributosActividad]);
                }

                $actividadesDelGrupo[] = (string) $actividad->id;

                foreach (array_unique([(string) $activity['client_key'], (string) $activity['id']]) as $clave) {
                    if ($clave !== '') {
                        $actividadIdsByClientKey[$clave] = (string) $actividad->id;
                    }
                }

                // Los turnos no tienen referencias externas: se reemplazan por actividad.
                $actividad->turnos()->delete();

                $turnoRows = [];
                foreach ($activity['turnos'] as $turnIndex => $turno) {
                    $turnoRows[] = [
                        'id' => (string) Str::uuid(),
                        'actividad_id' => (string) $actividad->id,
                        'fecha' => $turno['fecha'],
                        'dia_label' => $turno['dia_label'],
                        'turno_a' => $turno['turno_a'],
                        'real_turno_a' => $turno['real_turno_a'],
                        'turno_b' => $turno['turno_b'],
                        'real_turno_b' => $turno['real_turno_b'],
                        'real' => $turno['real_turno_b'],
                        'orden' => $turnIndex + 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                if (!empty($turnoRows)) {
                    $actividad->turnos()->insert($turnoRows);
                }
            }

            $transportesDelGrupo = [];
            foreach ($group['transportes'] as $transportIndex => $transporte) {
                $actividadId = $transporte['actividad_key'] !== ''
                    ? ($actividadIdsByClientKey[$transporte['actividad_key']] ?? null)
                    : null;

                $atributosRequerimiento = [
                    'grupo_id' => (string) $grupo->id,
                    'actividad_id' => $actividadId,
                    'rq_mina_plan_id' => (string) $plan->id,
                    'alcance' => $transporte['alcance'],
                    'unidad_carga' => $transporte['unidad_carga'],
                    'fecha' => $transporte['fecha'],
                    'turno' => $transporte['turno'],
                    'tipo_transporte' => $transporte['tipo_transporte'],
                    'capacidad_requerida' => $transporte['capacidad_requerida'],
                    'cantidad_unidades_requeridas' => $transporte['cantidad_unidades_requeridas'],
                    'origen_snapshot' => $transporte['origen_snapshot'],
                    'destino_snapshot' => $transporte['destino_snapshot'],
                    'unidades_transporte' => $transporte['unidades_transporte'],
                    'fecha_inicio' => $transporte['fecha_inicio'],
                    'fecha_fin' => $transporte['fecha_fin'],
                    'dias_uso' => $transporte['dias_uso'],
                    'indicaciones' => $transporte['indicaciones'],
                    'observaciones' => $transporte['observaciones'],
                    'orden' => $transportIndex + 1,
                    'updated_at' => now(),
                ];

                $existente = $transportesExistentes->get($this->rowIdKey($transporte['id'] ?? null));

                if ($existente) {
                    // Actualizar en su lugar conserva el id, y con el el historial de
                    // eventos y la carpeta de documentos que registro Logistica.
                    if (!empty($transporte['_identidad_legacy'])) {
                        $atributosRequerimiento['documentos'] = $this->normalizeTransportDocuments($existente->documentos);
                    }
                    $existente->forceFill($atributosRequerimiento)->save();
                    $transportesDelGrupo[] = (string) $existente->id;

                    continue;
                }

                $nuevo = RQMinaActividadTransporte::query()->create([
                    ...$atributosRequerimiento,
                    'id' => (string) Str::uuid(),
                    'created_at' => now(),
                    'origen' => $transporte['origen'],
                    'placas_asignadas' => $transporte['placas_asignadas'],
                    'capacidad_camion' => $transporte['capacidad_camion'] ?? null,
                    'estado_logistico' => $transporte['estado_logistico'],
                    'comentario_cambio' => $transporte['comentario_cambio'],
                    'incidencia_operativa' => $transporte['incidencia_operativa'],
                    'recepcion_fecha' => $transporte['recepcion_fecha'],
                    'recepcion_estado' => $transporte['recepcion_estado'],
                    'recepcion_observacion' => $transporte['recepcion_observacion'],
                    'doc_vehiculo_path' => $transporte['doc_vehiculo_path'] ?? null,
                    'doc_proserge_path' => $transporte['doc_proserge_path'] ?? null,
                    'doc_mantenimiento_path' => $transporte['doc_mantenimiento_path'] ?? null,
                    'doc_checklist_path' => $transporte['doc_checklist_path'] ?? null,
                    'documentos' => $this->normalizeTransportDocuments($transporte['documentos'] ?? []),
                ]);

                $transportesDelGrupo[] = (string) $nuevo->id;
            }

            // Borrar lo que el formulario ya no envia (cascade cubre turnos y eventos).
            $this->deleteRemovedRows(RQMinaActividadTransporte::query()->where('grupo_id', (string) $grupo->id), $transportesDelGrupo);
            $this->deleteRemovedRows(RQMinaActividad::query()->where('grupo_id', (string) $grupo->id), $actividadesDelGrupo);
        }

        $planesGrupos = RQMinaActividadGrupo::query()
            ->where('rq_mina_id', (string) $rqMina->id)
            ->whereNotIn('id', array_keys($gruposConservados));

        if ($this->isDefaultPlan($plan)) {
            $planesGrupos->where(function ($query) use ($plan): void {
                $query->where('rq_mina_plan_id', (string) $plan->id)->orWhereNull('rq_mina_plan_id');
            });
        } else {
            $planesGrupos->where('rq_mina_plan_id', (string) $plan->id);
        }

        $planesGrupos->delete();
    }

    private function restaurarIdentidadesLegacy(array $groups, EloquentCollection $existingGroups): array
    {
        $existingByName = $existingGroups->groupBy(fn ($group): string => $this->normalizeFieldOptionValue((string) $group->nombre));
        $incomingNames = array_count_values(array_map(fn (array $group): string => $this->normalizeFieldOptionValue($group['nombre']), $groups));

        foreach ($groups as $groupIndex => $group) {
            $name = $this->normalizeFieldOptionValue($group['nombre']);
            if (empty($group['id']) && ($incomingNames[$name] ?? 0) === 1 && ($existingByName->get($name)?->count() ?? 0) === 1) {
                $groups[$groupIndex]['id'] = (string) $existingByName->get($name)->first()->id;
            }
            $existing = $existingGroups->get($this->rowIdKey($groups[$groupIndex]['id'] ?? null));
            if (!$existing) {
                continue;
            }

            $activitiesBySait = $existing->actividades->groupBy(fn ($activity): string => $this->normalizeFieldOptionValue((string) $activity->sait));
            $incomingSaits = array_count_values(array_map(fn (array $activity): string => $this->normalizeFieldOptionValue((string) $activity['sait']), $group['actividades']));
            foreach ($group['actividades'] as $activityIndex => $activity) {
                $sait = $this->normalizeFieldOptionValue((string) $activity['sait']);
                if (empty($activity['id']) && $sait !== '' && ($incomingSaits[$sait] ?? 0) === 1 && ($activitiesBySait->get($sait)?->count() ?? 0) === 1) {
                    $groups[$groupIndex]['actividades'][$activityIndex]['id'] = (string) $activitiesBySait->get($sait)->first()->id;
                }
            }
        }

        return $groups;
    }

    private function validarRetirosDelPlan(EloquentCollection $existingGroups, array $groups): void
    {
        foreach ([
            collect($groups)->pluck('id'),
            collect($groups)->pluck('actividades')->flatten(1)->pluck('id'),
            collect($groups)->pluck('transportes')->flatten(1)->pluck('id'),
        ] as $ids) {
            if ($ids->filter()->map(fn ($id): string => $this->rowIdKey($id))->duplicates()->isNotEmpty()) {
                throw new \InvalidArgumentException('El plan contiene identificadores de filas repetidos. Recarga el plan y conserva una sola fila por requerimiento.');
            }
        }
        $incomingGroups = collect($groups)->keyBy(fn (array $group): string => $this->rowIdKey($group['id'] ?? null));
        $removedGroups = [];
        $removedActivities = [];
        $removedTransports = new EloquentCollection;
        foreach ($existingGroups as $group) {
            $incoming = $incomingGroups->get($this->rowIdKey($group->id));
            if (!$incoming) {
                $removedGroups[] = (string) $group->id;
            }
            $activityIds = array_map(fn ($id): string => $this->rowIdKey($id), array_column($incoming['actividades'] ?? [], 'id'));
            $transportIds = array_map(fn ($id): string => $this->rowIdKey($id), array_column($incoming['transportes'] ?? [], 'id'));
            foreach ($group->actividades as $activity) {
                if (!in_array($this->rowIdKey($activity->id), $activityIds, true)) {
                    $removedActivities[] = (string) $activity->id;
                }
            }
            foreach ($group->transportes as $transport) {
                if (!in_array($this->rowIdKey($transport->id), $transportIds, true)) {
                    $removedTransports->push($transport);
                }
            }
        }

        $eventTransportIds = $removedTransports->isNotEmpty() && Schema::hasTable('rq_mina_actividad_transporte_eventos')
            ? RQMinaActividadTransporteEvento::query()->whereIn('transporte_id', $removedTransports->modelKeys())->pluck('transporte_id')->map(fn ($id): string => $this->rowIdKey($id))->all()
            : [];
        foreach ($removedTransports as $transport) {
            $otherEvidence = collect(['recepcion_fecha', 'recepcion_observacion', 'incidencia_operativa', 'comentario_cambio'])
                ->contains(fn (string $field): bool => !$this->transportValueIsEmpty($transport->{$field}));
            if ($transport->estadoAtencion() !== RQMinaActividadTransporte::ATENCION_REQUERIDO
                || !empty($this->normalizeTransportDocuments($transport->documentos))
                || $otherEvidence || in_array($this->rowIdKey($transport->id), $eventTransportIds, true)) {
                throw new \InvalidArgumentException('No se puede quitar el transporte «'.$transport->unidad_carga.'» ni su grupo porque tiene atención o evidencia de Logística. Conserva el requerimiento y revisa el retiro con Logística.');
            }
        }

        foreach ([
            ['grupo_trabajo', 'rq_mina_actividad_grupo_id', $removedGroups],
            ['transporte_servicio_alcances', 'rq_mina_actividad_grupo_id', $removedGroups],
            ['parada_ejecucion_resumen', 'rq_mina_actividad_grupo_id', $removedGroups],
            ['grupo_trabajo_actividades', 'rq_mina_actividad_id', $removedActivities],
            ['grupo_trabajo_detalle_actividades', 'rq_mina_actividad_id', $removedActivities],
            ['parada_ejecucion_resumen', 'rq_mina_actividad_id', $removedActivities],
            ['transporte_servicio_alcances', 'rq_mina_actividad_id', $removedActivities],
        ] as [$table, $column, $ids]) {
            if ($ids !== [] && $this->tableHasColumn($table, $column) && DB::table($table)->whereIn($column, $ids)->exists()) {
                throw new \InvalidArgumentException('No se puede quitar un grupo o actividad con historial de Man Power, ejecución o Transporte. Conserva la estructura y revisa sus vínculos operativos.');
            }
        }
    }

    /**
     * Elimina las filas que ya no vienen en el payload.
     *
     * @param  array<int, string>  $idsConservados
     */
    private function deleteRemovedRows($query, array $idsConservados): void
    {
        if ($idsConservados === []) {
            $query->delete();

            return;
        }

        $query->whereNotIn('id', $idsConservados)->delete();
    }

    /**
     * Ids de transporte que el formulario reutilizara, para no rescatar sus datos
     * desde el pool de reserva.
     *
     * @param  array<int, array<string, mixed>>  $groups
     * @return array<int, string>
     */
    private function idsTransporteDelPayload(array $groups): array
    {
        $ids = [];

        foreach ($groups as $group) {
            foreach (($group['transportes'] ?? []) as $transporte) {
                $id = $this->rowIdKey($transporte['id'] ?? null);
                if ($id !== '') {
                    $ids[] = $id;
                }
            }
        }

        return $ids;
    }

    /**
     * Grupos que pertenecen al plan (incluye legacy sin plan cuando es el inicial).
     */
    private function gruposDelPlan(RQMina $rqMina, ?RQMinaPlan $plan = null): EloquentCollection
    {
        $query = RQMinaActividadGrupo::query()
            ->where('rq_mina_id', (string) $rqMina->id)
            ->with(['actividades.turnos', 'transportes'])
            ->orderBy('orden');

        if ($plan) {
            $query->where(function ($inner) use ($plan): void {
                $inner->where('rq_mina_plan_id', (string) $plan->id);

                if ($this->isDefaultPlan($plan)) {
                    $inner->orWhereNull('rq_mina_plan_id');
                }
            });
        }

        return $query->get();
    }

    private function isDefaultPlan(RQMinaPlan $plan): bool
    {
        return (string) $plan->codigo === RQMinaPlan::CODIGO_DEFAULT && (int) $plan->version === 1;
    }

    private function normalizePlanOperativo(mixed $groups): array
    {
        if (!is_array($groups)) {
            return [];
        }

        $normalized = [];
        foreach ($groups as $group) {
            if (!is_array($group)) {
                continue;
            }

            $nombre = trim((string) ($group['nombre'] ?? ''));
            $areaOperativa = trim((string) ($group['area_operativa'] ?? ''));
            $modulo = trim((string) ($group['modulo'] ?? ''));
            $observaciones = trim((string) ($group['observaciones'] ?? ''));
            $actividades = $this->normalizePlanActividades($group['actividades'] ?? []);
            $transportes = $this->normalizePlanTransportes($group['transportes'] ?? []);

            if ($nombre === '' && $areaOperativa === '' && $modulo === '' && empty($actividades) && empty($transportes)) {
                continue;
            }

            $normalized[] = [
                // Id enviado por el editor: permite actualizar en su lugar en vez de
                // recrear la fila (y perder historial y documentos asociados).
                'id' => $this->normalizeRowId($group['id'] ?? null),
                'nombre' => $nombre !== '' ? $nombre : 'Grupo ' . (count($normalized) + 1),
                'area_operativa' => $areaOperativa !== '' ? $areaOperativa : null,
                'modulo' => $modulo !== '' ? $modulo : null,
                'observaciones' => $observaciones !== '' ? $observaciones : null,
                'actividades' => $actividades,
                'transportes' => $transportes,
            ];
        }

        return $normalized;
    }

    private function normalizePlanActividades(mixed $items): array
    {
        if (!is_array($items)) {
            return [];
        }

        $normalized = [];
        foreach ($items as $index => $item) {
            if (!is_array($item)) {
                continue;
            }

            $tipo = $item['tipo_trabajo'] ?? null;
            $ot = $item['ot_obligatorio'] ?? '';
            if (!in_array($tipo, [null, '', 'AIT', 'OT'], true) || !is_string($ot)) {
                throw new \InvalidArgumentException('Selecciona AIT trabajo u OT obligatorio en la actividad.');
            }
            $ot = trim($ot);
            $ait = trim((string) ($item['ait_trabajo'] ?? ''));
            if ($tipo === 'OT' && $ot === '') {
                throw new \InvalidArgumentException('Ingresa la referencia de OT obligatorio en la actividad.');
            }
            if (($tipo === 'AIT' && $ot !== '') || ($ait !== '' && ($tipo === 'OT' || $ot !== ''))) {
                throw new \InvalidArgumentException('Registra solo una referencia de trabajo por actividad: AIT u OT.');
            }

            $row = [
                'id' => $this->normalizeRowId($item['id'] ?? null),
                'client_key' => trim((string) ($item['client_key'] ?? $item['key'] ?? $index)),
                'sait' => trim((string) ($item['sait'] ?? '')),
                'sector' => trim((string) ($item['sector'] ?? '')),
                'area' => trim((string) ($item['area'] ?? '')),
                'ait_trabajo' => $ait,
                'detalle_trabajos_relevantes' => trim((string) ($item['detalle_trabajos_relevantes'] ?? '')),
                'supervisor_campo_dia' => trim((string) ($item['supervisor_campo_dia'] ?? '')),
                'supervisor_campo_noche' => trim((string) ($item['supervisor_campo_noche'] ?? '')),
                'supervisor_seguridad_dia' => trim((string) ($item['supervisor_seguridad_dia'] ?? '')),
                'supervisor_seguridad_noche' => trim((string) ($item['supervisor_seguridad_noche'] ?? '')),
                'turnos' => $this->normalizePlanTurnos($item['turnos'] ?? []),
            ];

            $hasText = collect($row)
                ->except(['id', 'client_key', 'turnos'])
                ->filter(fn ($value): bool => trim((string) $value) !== '')
                ->isNotEmpty();

            if (!$hasText && $ot === '' && empty($row['turnos'])) {
                continue;
            }

            if ($tipo || array_key_exists('ot_obligatorio', $item)) {
                $row['ot_obligatorio'] = $ot !== '' ? $ot : null;
            }

            foreach (['sait', 'sector', 'area', 'ait_trabajo', 'detalle_trabajos_relevantes', 'supervisor_campo_dia', 'supervisor_campo_noche', 'supervisor_seguridad_dia', 'supervisor_seguridad_noche'] as $field) {
                $row[$field] = $row[$field] !== '' ? $row[$field] : null;
            }

            $normalized[] = $row;
        }

        return $normalized;
    }

    private function normalizePlanTurnos(mixed $items): array
    {
        if (!is_array($items)) {
            return [];
        }

        $normalized = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $fecha = trim((string) ($item['fecha'] ?? ''));
            $diaLabel = trim((string) ($item['dia_label'] ?? ''));
            $turnoA = trim((string) ($item['turno_a'] ?? ''));
            $realTurnoA = trim((string) ($item['real_turno_a'] ?? ''));
            $turnoB = trim((string) ($item['turno_b'] ?? ''));
            $realTurnoB = trim((string) ($item['real_turno_b'] ?? $item['real'] ?? ''));

            if ($fecha === '' && $diaLabel === '' && $turnoA === '' && $realTurnoA === '' && $turnoB === '' && $realTurnoB === '') {
                continue;
            }

            $normalized[] = [
                'fecha' => $fecha !== '' ? $fecha : null,
                'dia_label' => $diaLabel !== '' ? $diaLabel : null,
                'turno_a' => $turnoA !== '' ? $turnoA : null,
                'real_turno_a' => $realTurnoA !== '' ? $realTurnoA : null,
                'turno_b' => $turnoB !== '' ? $turnoB : null,
                'real_turno_b' => $realTurnoB !== '' ? $realTurnoB : null,
                'real' => $realTurnoB !== '' ? $realTurnoB : null,
            ];
        }

        return $normalized;
    }

    private function normalizePlanTransportes(mixed $items): array
    {
        if (!is_array($items)) {
            return [];
        }

        $normalized = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $fechaInicio = $this->normalizeDateValue($item['fecha_inicio'] ?? null);
            $fechaFin = $this->normalizeDateValue($item['fecha_fin'] ?? null);
            $recepcionFecha = $this->normalizeDateValue($item['recepcion_fecha'] ?? null);

            $row = [
                'id' => $this->normalizeRowId($item['id'] ?? null),
                'actividad_key' => trim((string) ($item['actividad_key'] ?? '')),
                'alcance' => trim((string) ($item['alcance'] ?? '')),
                'unidad_carga' => trim((string) ($item['unidad_carga'] ?? '')),
                'fecha' => $this->normalizeDateValue($item['fecha'] ?? null),
                'turno' => $this->normalizeTransportTurno($item['turno'] ?? null),
                'tipo_transporte' => $this->normalizeTransportTipo($item['tipo_transporte'] ?? $item['tipo'] ?? null),
                'capacidad_requerida' => $this->normalizePositiveInteger($item['capacidad_requerida'] ?? null),
                'cantidad_unidades_requeridas' => $this->normalizePositiveInteger($item['cantidad_unidades_requeridas'] ?? null),
                'origen' => $this->normalizeTransportEnum(
                    $item['origen'] ?? null,
                    RQMinaActividadTransporte::origenes(),
                    RQMinaActividadTransporte::ORIGEN_EMPRESA,
                    true
                ),
                'origen_snapshot' => trim((string) ($item['origen_snapshot'] ?? '')),
                'destino_snapshot' => trim((string) ($item['destino_snapshot'] ?? '')),
                'unidades_transporte' => trim((string) ($item['unidades_transporte'] ?? '')),
                'placas_asignadas' => trim((string) ($item['placas_asignadas'] ?? '')),
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'dias_uso' => $this->calculateDiasUso($fechaInicio, $fechaFin, $item['dias_uso'] ?? null),
                // Null cuando el formulario no envia el dato: significa "sin gestionar
                // aun" y permite conservar el estado que ya registro Logistica.
                'estado_logistico' => $this->normalizeTransportEnum(
                    $item['estado_logistico'] ?? null,
                    RQMinaActividadTransporte::estadosLogisticos(),
                    RQMinaActividadTransporte::ESTADO_REQUERIDO,
                    true
                ),
                'indicaciones' => trim((string) ($item['indicaciones'] ?? '')),
                'observaciones' => trim((string) ($item['observaciones'] ?? '')),
                'comentario_cambio' => trim((string) ($item['comentario_cambio'] ?? '')),
                'incidencia_operativa' => trim((string) ($item['incidencia_operativa'] ?? '')),
                'recepcion_fecha' => $recepcionFecha,
                'recepcion_estado' => $this->normalizeTransportEnum(
                    $item['recepcion_estado'] ?? null,
                    RQMinaActividadTransporte::estadosRecepcion(),
                    RQMinaActividadTransporte::RECEPCION_PENDIENTE,
                    true
                ),
                'recepcion_observacion' => trim((string) ($item['recepcion_observacion'] ?? '')),
            ];

            $hasData = collect($row)
                ->except(['id', 'actividad_key', 'origen', 'estado_logistico', 'recepcion_estado'])
                ->filter(fn ($value): bool => trim((string) $value) !== '')
                ->isNotEmpty();

            if (!$hasData) {
                continue;
            }

            foreach ([
                'alcance',
                'unidad_carga',
                'unidades_transporte',
                'placas_asignadas',
                'origen_snapshot',
                'destino_snapshot',
                'indicaciones',
                'observaciones',
                'comentario_cambio',
                'incidencia_operativa',
                'recepcion_observacion',
            ] as $field) {
                $row[$field] = $row[$field] !== '' ? $row[$field] : null;
            }

            $normalized[] = $row;
        }

        return $normalized;
    }

    /**
     * Id de fila enviado por el editor. Solo se acepta si existe en el plan, para
     * que un id ajeno no pueda reasignar filas de otra parada o de otro plan.
     */
    private function normalizeRowId(mixed $value): ?string
    {
        $id = trim((string) $value);

        return $id !== '' && Str::isUuid($id) ? $id : null;
    }

    /**
     * Clave de comparacion de ids. Se usa en minusculas porque los ids generados
     * con Str::uuid() van en minusculas y no conviene depender del collation de la
     * base de datos para reconocer la misma fila.
     */
    private function rowIdKey(mixed $value): string
    {
        return Str::lower(trim((string) $value));
    }

    private function normalizeTransportTurno(mixed $value): ?string
    {
        $text = strtoupper(trim((string) $value));

        return match ($text) {
            'A', 'DIA', 'DÍA' => 'A',
            'B', 'NOCHE' => 'B',
            default => null,
        };
    }

    private function normalizeTransportTipo(mixed $value): ?string
    {
        $text = strtoupper(trim((string) $value));

        return in_array($text, ['PERSONAL', 'CARGA'], true) ? $text : null;
    }

    private function normalizePositiveInteger(mixed $value): ?int
    {
        return is_numeric($value) ? max(0, (int) $value) : null;
    }

    private function normalizeTransportEnum(mixed $value, array $allowed, string $default, bool $nullable = false): ?string
    {
        $text = strtoupper(trim((string) $value));

        if ($text === '') {
            return $nullable ? null : $default;
        }

        return in_array($text, $allowed, true) ? $text : $default;
    }

    private function normalizeDateValue(mixed $value): ?string
    {
        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }

        try {
            return Carbon::parse($text)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function calculateDiasUso(?string $fechaInicio, ?string $fechaFin, mixed $provided = null): ?int
    {
        if ($fechaInicio && $fechaFin) {
            try {
                $inicio = Carbon::parse($fechaInicio)->startOfDay();
                $fin = Carbon::parse($fechaFin)->startOfDay();

                if ($fin->lt($inicio)) {
                    return null;
                }

                return $inicio->diffInDays($fin) + 1;
            } catch (\Throwable) {
                return null;
            }
        }

        if (is_numeric($provided)) {
            return max(0, (int) $provided);
        }

        return null;
    }

    private function snapshotActividadTransportes(RQMina $rqMina, ?RQMinaPlan $plan = null): array
    {
        $query = RQMinaActividadGrupo::query()
            ->where('rq_mina_id', (string) $rqMina->id)
            ->with('transportes')
            ->orderBy('orden');

        if ($plan) {
            $query->where(function ($inner) use ($plan): void {
                $inner->where('rq_mina_plan_id', (string) $plan->id);

                if ($this->isDefaultPlan($plan)) {
                    $inner->orWhereNull('rq_mina_plan_id');
                }
            });
        }

        $groups = $query->get();
        $snapshots = [];

        foreach ($groups as $groupIndex => $group) {
            foreach ($group->transportes as $transportIndex => $transport) {
                $snapshot = [
                    'key' => $this->transportPlanKey([
                        'alcance' => (string) ($transport->alcance ?? ''),
                        'unidad_carga' => (string) ($transport->unidad_carga ?? ''),
                        'unidades_transporte' => (string) ($transport->unidades_transporte ?? ''),
                        'placas_asignadas' => (string) ($transport->placas_asignadas ?? ''),
                    ], (string) ($group->nombre ?? ''), (int) $groupIndex, (int) $transportIndex),
                    'grupo' => (string) ($group->nombre ?? ''),
                    'alcance' => (string) ($transport->alcance ?? ''),
                    'unidad_carga' => (string) ($transport->unidad_carga ?? ''),
                    'origen' => (string) ($transport->origen ?? ''),
                    'unidades_transporte' => (string) ($transport->unidades_transporte ?? ''),
                    'placas_asignadas' => (string) ($transport->placas_asignadas ?? ''),
                    'fecha_inicio' => $transport->fecha_inicio?->toDateString(),
                    'fecha_fin' => $transport->fecha_fin?->toDateString(),
                    'dias_uso' => $transport->dias_uso,
                    'estado_logistico' => (string) ($transport->estado_logistico ?? ''),
                    'indicaciones' => (string) ($transport->indicaciones ?? ''),
                    'comentario_cambio' => (string) ($transport->comentario_cambio ?? ''),
                    'incidencia_operativa' => (string) ($transport->incidencia_operativa ?? ''),
                    'recepcion_fecha' => $transport->recepcion_fecha?->toDateString(),
                    'recepcion_estado' => (string) ($transport->recepcion_estado ?? ''),
                    'recepcion_observacion' => (string) ($transport->recepcion_observacion ?? ''),
                ];

                $snapshots[$snapshot['key']] = $snapshot;
            }
        }

        return $snapshots;
    }

    /**
     * Atencion logistica vigente de los requerimientos del plan. Se lee antes de
     * reemplazar grupos para poder rescatarla despues del guardado.
     *
     * @return array<int, array<string, mixed>>
     */
    private function reservarDatosLogisticos(EloquentCollection $grupos, array $idsReutilizados = []): array
    {
        $reservados = [];

        foreach ($grupos as $group) {
            foreach ($group->transportes as $transport) {
                // Si el formulario reenvia el id, el requerimiento se actualiza en su
                // lugar: no hay nada que rescatar ni que reinyectar.
                if (in_array($this->rowIdKey($transport->id), $idsReutilizados, true)) {
                    continue;
                }

                $reservados[] = [
                    'grupo_id' => (string) $group->id,
                    'transporte_id' => (string) $transport->id,
                    'firma' => $this->transportSignature((string) ($transport->alcance ?? ''), (string) ($transport->unidad_carga ?? '')),
                    'datos' => [
                        'origen' => $transport->origen,
                        'placas_asignadas' => $transport->placas_asignadas,
                        'capacidad_camion' => $transport->capacidad_camion,
                        'estado_logistico' => $transport->estado_logistico,
                        'indicaciones' => $transport->indicaciones,
                        'comentario_cambio' => $transport->comentario_cambio,
                        'incidencia_operativa' => $transport->incidencia_operativa,
                        'recepcion_fecha' => $transport->recepcion_fecha?->toDateString(),
                        'recepcion_estado' => $transport->recepcion_estado,
                        'recepcion_observacion' => $transport->recepcion_observacion,
                        'doc_vehiculo_path' => $transport->doc_vehiculo_path,
                        'doc_proserge_path' => $transport->doc_proserge_path,
                        'doc_mantenimiento_path' => $transport->doc_mantenimiento_path,
                        'doc_checklist_path' => $transport->doc_checklist_path,
                        'documentos' => $this->normalizeTransportDocuments($transport->documentos) ?? [],
                    ],
                ];
            }
        }

        return $reservados;
    }

    /**
     * Reinyecta la atencion logistica reservada sobre el plan nuevo. Solo completa
     * campos que el formulario de RQ Mina no gestiona o que vienen vacios.
     *
     * @param  array<int, array<string, mixed>>  $groups
     * @param  array<int, array<string, mixed>>  $reservados
     * @return array<int, array<string, mixed>>
     */
    private function aplicarDatosLogisticosReservados(array $groups, array $reservados): array
    {
        $usados = [];
        $firmasNuevas = $this->contarFirmasPorGrupo($groups);

        foreach ($groups as $groupIndex => $group) {
            foreach (($group['transportes'] ?? []) as $transportIndex => $transporte) {
                if (!empty($transporte['id'])) {
                    continue;
                }
                $firma = $this->transportSignature(
                    (string) ($transporte['alcance'] ?? ''),
                    (string) ($transporte['unidad_carga'] ?? '')
                );
                $candidato = $this->buscarReservaLogistica(
                    $reservados,
                    $usados,
                    (string) ($group['id'] ?? ''),
                    $firma,
                    $firma !== ''
                        && ($firmasNuevas[$groupIndex][$firma] ?? 0) === 1
                );

                if ($candidato !== null) {
                    $usados[$candidato] = true;
                    $groups[$groupIndex]['transportes'][$transportIndex]['id'] = $reservados[$candidato]['transporte_id'];
                    $groups[$groupIndex]['transportes'][$transportIndex]['_identidad_legacy'] = true;

                    foreach ($reservados[$candidato]['datos'] as $field => $value) {
                        if ($this->transportValueIsEmpty($transporte[$field] ?? null)) {
                            $groups[$groupIndex]['transportes'][$transportIndex][$field] = $value;
                        }
                    }
                }

                $estado = $groups[$groupIndex]['transportes'][$transportIndex]['estado_logistico'] ?? null;
                $recepcion = $groups[$groupIndex]['transportes'][$transportIndex]['recepcion_estado'] ?? null;

                $groups[$groupIndex]['transportes'][$transportIndex]['estado_logistico'] = $this->transportValueIsEmpty($estado)
                    ? RQMinaActividadTransporte::ESTADO_REQUERIDO
                    : $estado;
                $groups[$groupIndex]['transportes'][$transportIndex]['recepcion_estado'] = $this->transportValueIsEmpty($recepcion)
                    ? RQMinaActividadTransporte::RECEPCION_PENDIENTE
                    : $recepcion;
            }
        }

        return $groups;
    }

    /**
     * Solo reutiliza un transporte identificado sin ambiguedad dentro de su grupo.
     */
    private function buscarReservaLogistica(
        array $reservados,
        array $usados,
        string $grupoId,
        string $firma,
        bool $firmaConfiable
    ): ?int {
        if ($grupoId === '' || !$firmaConfiable) {
            return null;
        }
        $candidatos = [];
        foreach ($reservados as $index => $reservado) {
            if (!isset($usados[$index]) && $this->rowIdKey($reservado['grupo_id']) === $this->rowIdKey($grupoId) && $reservado['firma'] === $firma) {
                $candidatos[] = $index;
            }
        }

        return count($candidatos) === 1 ? $candidatos[0] : null;
    }

    /**
     * Cuenta cuantas veces aparece cada firma dentro de un mismo grupo para
     * detectar requerimientos repetidos y evitar cruces de datos.
     *
     * @param  array<int, array<string, mixed>>  $groups
     * @return array<int, array<string, int>>
     */
    private function contarFirmasPorGrupo(array $groups): array
    {
        $firmas = [];

        foreach ($groups as $groupIndex => $group) {
            foreach (($group['transportes'] ?? []) as $transporte) {
                $firma = $this->transportSignature(
                    (string) ($transporte['alcance'] ?? ''),
                    (string) ($transporte['unidad_carga'] ?? '')
                );

                if ($firma === '') {
                    continue;
                }

                $firmas[$groupIndex][$firma] = ($firmas[$groupIndex][$firma] ?? 0) + 1;
            }
        }

        return $firmas;
    }

    private function transportSignature(string $alcance, string $unidadCarga): string
    {
        $alcance = mb_strtolower(trim($alcance));
        $unidadCarga = mb_strtolower(trim($unidadCarga));

        if ($alcance === '' && $unidadCarga === '') {
            return '';
        }

        return $alcance . '|' . $unidadCarga;
    }

    private function transportValueIsEmpty(mixed $value): bool
    {
        if (is_array($value)) {
            return $value === [];
        }

        return $value === null || trim((string) $value) === '';
    }

    private function normalizeTransportDocuments(mixed $documents): ?array
    {
        if (is_string($documents)) {
            $documents = json_decode($documents, true);
        }

        $clean = collect(is_array($documents) ? $documents : [])
            ->filter(fn ($document): bool => is_array($document) && trim((string) ($document['path'] ?? '')) !== '')
            ->values()
            ->all();

        return $clean === [] ? null : $clean;
    }

    private function normalizedTransportSnapshots(array $groups): array
    {
        $snapshots = [];

        foreach ($groups as $groupIndex => $group) {
            foreach (($group['transportes'] ?? []) as $transportIndex => $transport) {
                $snapshot = $this->transportSnapshotFromRow($transport, (string) ($group['nombre'] ?? ''), (int) $groupIndex, (int) $transportIndex);
                $snapshots[$snapshot['key']] = $snapshot;
            }
        }

        return $snapshots;
    }

    private function transportSnapshotFromRow(array $row, string $groupName, int $groupIndex, int $transportIndex): array
    {
        return [
            'key' => $this->transportPlanKey($row, $groupName, $groupIndex, $transportIndex),
            'grupo' => $groupName,
            'alcance' => $row['alcance'] ?? null,
            'unidad_carga' => $row['unidad_carga'] ?? null,
            'origen' => $row['origen'] ?? null,
            'unidades_transporte' => $row['unidades_transporte'] ?? null,
            'placas_asignadas' => $row['placas_asignadas'] ?? null,
            'fecha_inicio' => $row['fecha_inicio'] ?? null,
            'fecha_fin' => $row['fecha_fin'] ?? null,
            'dias_uso' => $row['dias_uso'] ?? null,
            'estado_logistico' => $row['estado_logistico'] ?? null,
            'indicaciones' => $row['indicaciones'] ?? null,
            'comentario_cambio' => $row['comentario_cambio'] ?? null,
            'incidencia_operativa' => $row['incidencia_operativa'] ?? null,
            'recepcion_fecha' => $row['recepcion_fecha'] ?? null,
            'recepcion_estado' => $row['recepcion_estado'] ?? null,
            'recepcion_observacion' => $row['recepcion_observacion'] ?? null,
        ];
    }

    private function transportPlanKey(array $row, string $groupName, int $groupIndex, int $transportIndex): string
    {
        $parts = [
            mb_strtolower(trim($groupName)),
            mb_strtolower(trim((string) ($row['alcance'] ?? ''))),
            mb_strtolower(trim((string) ($row['unidad_carga'] ?? ''))),
            mb_strtolower(trim((string) ($row['unidades_transporte'] ?? ''))),
            mb_strtolower(trim((string) ($row['placas_asignadas'] ?? ''))),
            (string) $groupIndex,
            (string) $transportIndex,
        ];

        return md5(implode('|', $parts));
    }

    private function comparableTransportSnapshot(array $snapshot): array
    {
        unset($snapshot['key']);

        ksort($snapshot);

        return $snapshot;
    }

    private function recordTransportPlanChanges(RQMina $rqMina, array $previous, array $groups, ?Usuario $usuario): void
    {
        $current = $this->normalizedTransportSnapshots($groups);

        foreach ($current as $key => $snapshot) {
            if (!isset($previous[$key])) {
                $this->recordTransportEvent(
                    $rqMina,
                    RQMinaActividadTransporteEvento::TIPO_REGISTRO,
                    null,
                    $snapshot['estado_logistico'] ?? null,
                    'Registro de transporte en plan operativo.',
                    $snapshot,
                    $usuario
                );
                continue;
            }

            if ($this->comparableTransportSnapshot($previous[$key]) !== $this->comparableTransportSnapshot($snapshot)) {
                $this->recordTransportEvent(
                    $rqMina,
                    RQMinaActividadTransporteEvento::TIPO_CAMBIO,
                    $previous[$key]['estado_logistico'] ?? null,
                    $snapshot['estado_logistico'] ?? null,
                    $snapshot['comentario_cambio'] ?: 'Cambio en datos de transporte.',
                    ['anterior' => $previous[$key], 'nuevo' => $snapshot],
                    $usuario
                );
            }
        }

        foreach ($previous as $key => $snapshot) {
            if (isset($current[$key])) {
                continue;
            }

            $this->recordTransportEvent(
                $rqMina,
                RQMinaActividadTransporteEvento::TIPO_RETIRO,
                $snapshot['estado_logistico'] ?? null,
                RQMinaActividadTransporte::ESTADO_RETIRADO,
                'Transporte retirado del plan operativo.',
                $snapshot,
                $usuario
            );
        }
    }

    private function recordTransportEvent(
        RQMina $rqMina,
        string $tipo,
        ?string $estadoAnterior,
        ?string $estadoNuevo,
        ?string $descripcion,
        array $snapshot,
        ?Usuario $usuario
    ): void {
        RQMinaActividadTransporteEvento::query()->create([
            'id' => (string) Str::uuid(),
            'rq_mina_id' => (string) $rqMina->id,
            'transporte_id' => null,
            'tipo' => $tipo,
            'estado_anterior' => $estadoAnterior,
            'estado_nuevo' => $estadoNuevo,
            'descripcion' => $descripcion,
            'transporte_snapshot' => $snapshot,
            'fecha_evento' => now(),
            'usuario_id' => $usuario?->id,
        ]);
    }

    private function resolveSupervisorId(mixed $supervisorId): ?string
    {
        $id = trim((string) $supervisorId);
        if ($id === '') {
            return null;
        }

        return Personal::query()
            ->where('id', $id)
            ->where('es_supervisor', true)
            ->exists()
                ? $id
                : null;
    }

    private function findAvailableMinaByName(Usuario $usuario, string $name): ?Mina
    {
        $normalized = mb_strtolower(trim($name));

        return $this->getAvailableMinas($usuario)
            ->first(fn (Mina $mina): bool => mb_strtolower(trim((string) $mina->nombre)) === $normalized);
    }

    private function resolveAnchorMinaId(Usuario $usuario, string $preferredMinaId = ''): ?string
    {
        if (
            $preferredMinaId !== ''
            && Mina::query()->where('id', $preferredMinaId)->where('estado', 'ACTIVO')->exists()
            && $this->policy->canAccessMina($usuario, $preferredMinaId)
        ) {
            return $preferredMinaId;
        }

        $available = $this->getAvailableMinas($usuario)->first();

        return $available ? (string) $available->id : null;
    }

    public function createForUser(Usuario $usuario, array $payload): array
    {
        $rqMina = $this->create($usuario, $payload);
        
        if (!$rqMina) {
            return ['success' => false, 'message' => 'No tienes permiso para crear solicitudes en esta mina'];
        }
        
        return ['success' => true, 'message' => 'Solicitud creada correctamente', 'data' => $rqMina];
    }

    public function updateForUser(Usuario $usuario, string $id, array $payload): array
    {
        $rqMina = RQMina::query()->find($id);
        
        if (!$rqMina) {
            return ['success' => false, 'message' => 'Solicitud no encontrada'];
        }
        
        try {
            $updated = $this->update($usuario, $rqMina, $payload);
        } catch (\InvalidArgumentException $exception) {
            return ['success' => false, 'message' => $exception->getMessage()];
        }
        
        if (!$updated) {
            return ['success' => false, 'message' => 'No tienes permiso para actualizar esta solicitud'];
        }
        
        return ['success' => true, 'message' => 'Solicitud actualizada correctamente', 'data' => $updated];
    }
}
