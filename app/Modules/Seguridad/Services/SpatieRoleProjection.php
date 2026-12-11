<?php

namespace App\Modules\Seguridad\Services;

use App\Models\Rol;
use App\Models\Usuario;
use App\Modules\Seguridad\Models\SpatieRol;
use App\Modules\Seguridad\Models\SpatieUsuario;
use App\Support\Rbac\PermissionCatalog;
use App\Support\Rbac\PermissionMatrix;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class SpatieRoleProjection
{
    public function compare(bool $apply = false): array
    {
        $tables = config('permission.table_names');
        if (! $apply) {
            return $this->compareSnapshots($tables);
        }

        return $this->withLock(0, function () use ($tables): array {
            DB::transaction(fn () => $this->refresh($tables), 3);
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return $this->compareSnapshots($tables);
        });
    }

    public function mutate(Closure $mutation, int $attempts = 1): mixed
    {
        $tables = config('permission.table_names');
        if (! Schema::hasTable($tables['role_has_permissions'])) {
            return DB::transaction($mutation, $attempts);
        }

        try {
            return $this->withLock(5, function () use ($mutation, $tables, $attempts): mixed {
                $result = DB::transaction(function () use ($mutation, $tables): mixed {
                    $result = $mutation();
                    $this->refresh($tables);

                    return $result;
                }, $attempts);
                app(PermissionRegistrar::class)->forgetCachedPermissions();

                return $result;
            });
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages(['roles' => 'Hay otra actualización de roles en curso. Vuelve a intentarlo.']);
        }
    }

    private function withLock(int $seconds, Closure $operation): mixed
    {
        $connection = DB::connection();
        $lock = 'proserge:spatie:'.sha1($connection->getDatabaseName());
        if ((int) $connection->scalar('SELECT GET_LOCK(?, ?)', [$lock, $seconds], false) !== 1) {
            throw new LockTimeoutException;
        }

        try {
            return $operation();
        } finally {
            $connection->scalar('SELECT RELEASE_LOCK(?)', [$lock], false);
        }
    }

    private function refresh(array $tables): void
    {
        $expected = $this->legacyState();
        $current = $this->projectedState($tables);
        if ($this->hasDifferences($this->differences($expected, $current))) {
            $this->synchronize($tables, $expected, $current);
        }
    }

    public function hasDifferences(array $report): bool
    {
        return collect($report)->contains(fn (array $row): bool => $row['pending'] > 0 || $row['obsolete'] > 0);
    }

    private function compareSnapshots(array $tables): array
    {
        return DB::transaction(fn (): array => $this->differences($this->legacyState(), $this->projectedState($tables)));
    }

    private function legacyState(): array
    {
        $roles = Rol::query()->get()->keyBy('id');
        $activeRoles = $roles->filter(fn (Rol $role): bool => strtoupper(trim($role->estado ?? 'ACTIVO')) === 'ACTIVO');
        $assignments = [];

        Usuario::query()->with('rolesAdicionales:id')->select(['id', 'rol_id', 'estado'])
            ->chunkById(500, function ($users) use ($activeRoles, &$assignments): void {
                foreach ($users as $user) {
                    if (strtoupper($user->estado ?? 'ACTIVO') !== 'ACTIVO') {
                        continue;
                    }

                    $roleIds = $user->rolesAdicionales->modelKeys();
                    $roleIds[] = $user->rol_id;
                    $roleIds = collect($roleIds)->filter(fn (?string $id): bool => $activeRoles->has($id))->unique()->sort()->values()->all();
                    if ($roleIds !== []) {
                        $assignments[$user->id] = $roleIds;
                    }
                }
            });

        return [
            'Permisos' => array_fill_keys($this->permissionNames(PermissionCatalog::fullAccessMatrix()), true),
            'Roles' => $roles->pluck('nombre', 'id')->all(),
            'Permisos por rol' => $roles->map(fn (Rol $role): array => $this->permissionNames(PermissionMatrix::normalizeForRoles([$role])))->all(),
            'Usuarios con roles' => $assignments,
            'Usuarios con permisos directos' => [],
        ];
    }

    private function projectedState(array $tables): array
    {
        $permissions = Permission::query()->where('guard_name', SpatieUsuario::GUARD)->pluck('name');
        $roles = SpatieRol::query()->where('guard_name', SpatieUsuario::GUARD)->with('permissions')->get()->keyBy('id');
        $morph = (new SpatieUsuario)->getMorphClass();

        $assignments = DB::table($tables['model_has_roles'])->where('model_type', $morph)
            ->whereIn('role_id', $roles->keys())->orderBy('role_id')->get(['model_id', 'role_id'])
            ->groupBy('model_id')->map(fn ($rows): array => $rows->pluck('role_id')->all());
        $directGrants = DB::table($tables['model_has_permissions'].' as assignment')
            ->join($tables['permissions'].' as permission', 'permission.id', '=', 'assignment.permission_id')
            ->where('assignment.model_type', $morph)->where('permission.guard_name', SpatieUsuario::GUARD)
            ->pluck('assignment.model_id')->unique();

        return [
            'Permisos' => array_fill_keys($permissions->all(), true),
            'Roles' => $roles->pluck('name', 'id')->all(),
            'Permisos por rol' => $roles->map(fn (SpatieRol $role): array => $role->permissions->map(
                fn (Permission $permission): string => $permission->guard_name === SpatieUsuario::GUARD
                    ? $permission->name
                    : $permission->guard_name.':'.$permission->name,
            )->sort()->values()->all())->all(),
            'Usuarios con roles' => $assignments->all(),
            'Usuarios con permisos directos' => array_fill_keys($directGrants->all(), true),
        ];
    }

    private function synchronize(array $tables, array $expected, array $current): void
    {
        $guard = SpatieUsuario::GUARD;
        $permissions = Permission::query()->where('guard_name', $guard);
        $roles = SpatieRol::query()->where('guard_name', $guard);

        (clone $permissions)->whereIn('name', array_keys(array_diff_key($current['Permisos'], $expected['Permisos'])))->delete();

        // Clear old names before importing the current labels, which may have been reused.
        (clone $roles)->whereIn('id', array_keys(array_diff_assoc($current['Roles'], $expected['Roles'])))->delete();

        $permissionRows = collect(array_keys($expected['Permisos']))->map(fn (string $name): array => ['name' => $name, 'guard_name' => $guard]);
        Permission::query()->upsert($permissionRows->all(), ['name', 'guard_name'], ['name']);
        $roleRows = collect($expected['Roles'])->map(fn (string $name, string $id): array => ['id' => $id, 'name' => $name, 'guard_name' => $guard]);
        SpatieRol::query()->upsert($roleRows->values()->all(), ['id'], ['name']);

        $permissionIds = $permissions->pluck('id', 'name');
        foreach ($roles->orderBy('id')->cursor() as $role) {
            $role->permissions()->sync($permissionIds->only($expected['Permisos por rol'][$role->id])->values()->all());
        }

        $morph = (new SpatieUsuario)->getMorphClass();
        DB::table($tables['model_has_permissions'])->where('model_type', $morph)->whereIn('permission_id', $permissionIds->values())->delete();
        DB::table($tables['model_has_roles'])->where('model_type', $morph)->whereIn('role_id', array_keys($expected['Roles']))->delete();
        $rows = [];
        foreach ($expected['Usuarios con roles'] as $userId => $roleIds) {
            foreach ($roleIds as $roleId) {
                $rows[] = ['model_id' => $userId, 'model_type' => $morph, 'role_id' => $roleId];
            }
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table($tables['model_has_roles'])->insert($chunk);
        }
    }

    private function permissionNames(array $matrix): array
    {
        return collect($matrix)->flatMap(fn (array $actions, string $module) => collect($actions)
            ->filter()->keys()->map(fn (string $action): string => $module.'.'.$action))->sort()->values()->all();
    }

    private function differences(array $expected, array $current): array
    {
        $report = [];
        foreach ($expected as $section => $entries) {
            $projected = $current[$section];
            $report[] = [
                'section' => $section,
                'pending' => count(array_filter($entries, fn ($value, $key): bool => ($projected[$key] ?? null) !== $value, ARRAY_FILTER_USE_BOTH)),
                'obsolete' => count(array_diff_key($projected, $entries)),
            ];
        }

        return $report;
    }
}
