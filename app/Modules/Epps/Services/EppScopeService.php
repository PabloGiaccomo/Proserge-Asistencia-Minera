<?php

namespace App\Modules\Epps\Services;

use App\Models\EppAlmacen;
use App\Models\EppEntrega;
use App\Models\EppOperacion;
use App\Models\Mina;
use App\Models\Personal;
use App\Models\PersonalMina;
use App\Models\Usuario;
use App\Support\Rbac\MinaScopeAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class EppScopeService
{
    public function scopeWorkers(Builder $query, Usuario $actor): Builder
    {
        if ($actor->estado !== 'ACTIVO') {
            return $query->whereRaw('1 = 0');
        }
        if (! MinaScopeAccess::isPrivileged($actor)) {
            $query->whereHas('relacionesMina', fn ($mine) => $mine->where('activo', true)->whereIn('mina_id', $actor->scopesMina()->select('mina_id')));
        }

        return $query;
    }

    public function scopeDeliveries(Builder $query, Usuario $actor): Builder
    {
        if ($actor->estado !== 'ACTIVO') {
            return $query->whereRaw('1 = 0');
        }

        return $this->scopeDestinations($query, $actor)
            ->where(fn ($delivery) => $delivery->whereNotNull('mina_destino_id')
                ->orWhereHas('personal', fn ($worker) => $this->scopeWorkers($worker, $actor)))
            ->where(fn ($row) => $row->whereNull('operacion_id')->orWhereHas('operacion', fn ($operation) => $operation->whereIn('almacen_id', $this->visibleWarehouseIds($actor))
                ->orWhere(fn ($catalog) => $catalog->whereNull('almacen_id')->where('resumen_json->origin', 'ENTREGAS_CAMBIOS'))));
    }

    public function scopeReadableWorkers(Builder $query, Usuario $actor): Builder
    {
        if ($actor->estado !== 'ACTIVO' || MinaScopeAccess::isPrivileged($actor)) {
            return $this->scopeWorkers($query, $actor);
        }

        $deliveries = $this->scopeDeliveries(EppEntrega::query()->whereNotNull('mina_destino_id'), $actor);

        return $query->where(fn ($workers) => $workers->where(fn ($assigned) => $this->scopeWorkers($assigned, $actor))
            ->orWhereIn('personal.id', $deliveries->select('personal_id')));
    }

    public function assertWarehouseAccess(Usuario $usuario, EppAlmacen $almacen): void
    {
        if (! $this->canAccessWarehouse($usuario, $almacen)) {
            throw new AuthorizationException('No tienes acceso a este almacen EPP.');
        }
    }

    public function scopeDestinations(Builder $query, Usuario $actor): Builder
    {
        return $query->when(! MinaScopeAccess::isPrivileged($actor), fn ($rows) => $rows->where(fn ($destination) => $destination
            ->whereNull('mina_destino_id')->orWhereIn('mina_destino_id', $actor->scopesMina()->select('mina_id'))));
    }

    public function assertDestinationAccess(Usuario $actor, string $minaId, bool $active = true, bool $lock = false): void
    {
        $mine = Mina::query()
            ->when($active, fn ($query) => $query->activeOperational())
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->find($minaId);
        if (! $mine) {
            throw new \InvalidArgumentException('Selecciona una unidad minera de destino activa.');
        }
        if ($actor->estado !== 'ACTIVO' || ! MinaScopeAccess::allows($actor, $minaId)) {
            throw new AuthorizationException('No tienes acceso a esta unidad minera de destino.');
        }
    }

    public function assertDestinationFilter(Usuario $actor, ?string $minaId): void
    {
        if ($minaId && $minaId !== 'sin_mina') {
            abort_unless(Str::isUuid($minaId) && Mina::query()->whereKey($minaId)->exists(), 422, 'Selecciona una unidad minera de destino valida.');
            $this->assertDestinationAccess($actor, $minaId, false);
        }
    }

    public function canAccessOperationDestinations(Usuario $actor, EppOperacion $operation): bool
    {
        if (MinaScopeAccess::isPrivileged($actor)) {
            return true;
        }
        [$destination, $sources] = $this->operationDestinations($operation);

        return $sources->push($destination)->filter()->every(fn ($mineId) => MinaScopeAccess::allows($actor, $mineId));
    }

    public function canReadOperation(Usuario $actor, EppOperacion $operation): bool
    {
        if ($actor->estado !== 'ACTIVO' || ! $operation->personal) {
            return false;
        }
        if (MinaScopeAccess::isPrivileged($actor)) {
            return true;
        }

        [$destination, $sources] = $this->operationDestinations($operation);
        $mineIds = $sources->filter()->push($destination)->filter()->unique();
        if (! $mineIds->every(fn ($mineId) => MinaScopeAccess::allows($actor, $mineId))) {
            return false;
        }

        // La evidencia compartida incluye sus origenes, incluso si alguno no tiene destino.
        return $this->canAccessPersonal($actor, $operation->personal)
            || ($operation->isCatalogWorkflow() && $operation->aceptacion !== null && $mineIds->isNotEmpty()
                && ($operation->tipo !== 'ENTREGA' || $destination)
                && $sources->every(fn ($mineId) => (bool) $mineId));
    }

    private function operationDestinations(EppOperacion $operation): array
    {
        $payload = $operation->aceptacion?->contenido_json ?? $operation->resumen_json ?? [];
        $sourceIds = collect($payload['details'] ?? [])->pluck('original_delivery_id')
            ->push(data_get($payload, 'input._epp_replaces_entrega_id'), $payload['closing_delivery_id'] ?? null, $payload['entrega_origen_id'] ?? null)
            ->filter()->unique();
        $mines = $sourceIds->isEmpty() ? collect() : EppEntrega::query()
            ->where('personal_id', $operation->personal_id)->whereIn('id', $sourceIds)->pluck('mina_destino_id', 'id');

        return [data_get($payload, 'destination.mine_id'), $sourceIds->map(fn ($id) => $mines->get($id))];
    }

    public function assertReadablePersonal(Usuario $actor, Personal $personal): void
    {
        if (! $this->scopeReadableWorkers(Personal::query()->whereKey($personal->id), $actor)->exists()) {
            throw new AuthorizationException('No tienes acceso al historial EPP de este trabajador.');
        }
    }

    public function assertPersonalAccess(Usuario $usuario, Personal $personal): void
    {
        if (! $this->canAccessPersonal($usuario, $personal)) {
            throw new AuthorizationException('No tienes acceso a este trabajador.');
        }
    }

    public function canAccessWarehouse(Usuario $usuario, EppAlmacen $almacen): bool
    {
        return $usuario->estado === 'ACTIVO'
            && MinaScopeAccess::allows($usuario, $almacen->mina_id);
    }

    public function canAccessPersonal(Usuario $usuario, Personal $personal): bool
    {
        if ($usuario->estado !== 'ACTIVO') {
            return false;
        }
        if (MinaScopeAccess::isPrivileged($usuario)) {
            return true;
        }

        return PersonalMina::query()
            ->where('personal_id', $personal->id)
            ->where('activo', true)
            ->whereIn('mina_id', $usuario->scopesMina()->select('mina_id'))
            ->exists();
    }

    public function visibleWarehouseIds(Usuario $usuario): array
    {
        if ($usuario->estado !== 'ACTIVO') {
            return [];
        }

        $query = EppAlmacen::query();
        if (! MinaScopeAccess::isPrivileged($usuario)) {
            $query->whereIn('mina_id', $usuario->scopesMina()->select('mina_id'));
        }

        return $query->pluck('id')->all();
    }
}
