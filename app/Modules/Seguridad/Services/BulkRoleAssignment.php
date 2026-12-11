<?php

namespace App\Modules\Seguridad\Services;

use App\Models\Rol;
use App\Models\Usuario;
use App\Support\Rbac\PermissionMatrix;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JsonException;

class BulkRoleAssignment
{
    public function __construct(private readonly SpatieRoleProjection $projection) {}

    public function assignableRoles(): Collection
    {
        return $this->activeRoles()->orderBy('nombre')->get()
            ->filter(fn (Rol $role): bool => RoleManagementService::allowsAdditionalAssignment($role));
    }

    public function preview(Usuario $actor, array $selection): array
    {
        $roles = $this->activeRoles()->whereIn('id', $selection['roles'])->orderBy('nombre')->get()
            ->filter(fn (Rol $role): bool => RoleManagementService::allowsAdditionalAssignment($role));
        $this->assertRoles($roles->count(), $selection['roles']);
        $users = Usuario::query()->with(['personal:id,nombre_completo', 'rolesAdicionales:id'])
            ->whereIn('id', $selection['usuarios'])->orderBy('email')->get();
        $changes = $this->changes($users, $roles->modelKeys(), count($selection['usuarios']));

        $revision = [
            'purpose' => 'usuarios.asignar-roles',
            'id' => (string) Str::uuid(),
            'actor' => $actor->id,
            'expires_at' => now()->addMinutes(15)->timestamp,
            'selection' => $selection,
            'fingerprint' => $this->fingerprint($roles, $changes),
        ];

        return [
            'usuarios' => $users,
            'roles' => $roles,
            'tipo' => $selection['tipo'],
            'motivo' => $selection['motivo'],
            'resultado' => $changes['result'],
            'por_usuario' => collect($changes['pairs'])->groupBy('usuario_id')->map(fn ($pairs) => $pairs->pluck('rol_id')->all()),
            'token' => Crypt::encryptString(json_encode($revision, JSON_THROW_ON_ERROR)),
        ];
    }

    public function confirm(Usuario $actor, string $token): array
    {
        try {
            $revision = json_decode(Crypt::decryptString($token), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            $revision = null;
        }

        if (($revision['purpose'] ?? null) !== 'usuarios.asignar-roles'
            || $revision['actor'] !== $actor->id || $revision['expires_at'] <= now()->timestamp) {
            throw ValidationException::withMessages(['revision' => 'La revisión ya no está disponible. Prepara una nueva asignación.']);
        }

        return $this->projection->mutate(function () use ($actor, $revision): array {
            $currentActor = Usuario::query()->lockForUpdate()->find($actor->id);
            abort_unless($currentActor && $this->isActive($currentActor)
                && PermissionMatrix::userCanDirect($currentActor, 'usuarios', 'ver')
                && PermissionMatrix::userCanDirect($currentActor, 'usuarios', 'asignar'), 403);

            $saved = DB::table('usuario_roles_lotes')->where('id', $revision['id'])->where('actor_id', $actor->id)->value('resultado');
            if ($saved !== null) {
                return json_decode($saved, true, flags: JSON_THROW_ON_ERROR);
            }

            $selection = $revision['selection'];
            $roles = $this->activeRoles()->whereIn('id', $selection['roles'])->orderBy('id')->lockForUpdate()->get()
                ->filter(fn (Rol $role): bool => RoleManagementService::allowsAdditionalAssignment($role));
            $this->assertRoles($roles->count(), $selection['roles']);
            $users = Usuario::query()->whereIn('id', $selection['usuarios'])->orderBy('id')->lockForUpdate()
                ->with('rolesAdicionales:id')->get();

            $changes = $this->changes($users, $roles->modelKeys(), count($selection['usuarios']));
            if (($revision['fingerprint'] ?? null) !== $this->fingerprint($roles, $changes)) {
                throw ValidationException::withMessages(['revision' => 'Los usuarios o permisos del lote cambiaron. Prepara una nueva revisión.']);
            }
            $now = now();
            $rows = array_map(fn (array $pair): array => [
                'id' => (string) Str::uuid(), ...$pair, 'tipo' => $selection['tipo'], 'created_at' => $now, 'updated_at' => $now,
            ], $changes['pairs']);

            DB::table('usuario_roles')->insert($rows);
            DB::table('usuario_roles_lotes')->insert([
                'id' => $revision['id'], 'actor_id' => $actor->id, 'origen' => 'usuarios.asignar-roles',
                'motivo' => $selection['motivo'],
                'seleccion' => json_encode($selection, JSON_THROW_ON_ERROR),
                'asignaciones' => json_encode($changes['pairs'], JSON_THROW_ON_ERROR),
                'resultado' => json_encode($changes['result'], JSON_THROW_ON_ERROR), 'created_at' => $now,
            ]);

            return $changes['result'];
        });
    }

    private function changes(Collection $users, array $roles, int $selected): array
    {
        $active = $users->filter(fn (Usuario $user): bool => $this->isActive($user));
        $pairs = [];
        $existing = 0;
        foreach ($active as $user) {
            $currentRoles = $user->rolesAdicionales->modelKeys();
            $currentRoles[] = $user->rol_id;
            $missing = array_diff($roles, $currentRoles);
            $existing += count($roles) - count($missing);
            foreach ($missing as $roleId) {
                $pairs[] = ['usuario_id' => $user->id, 'rol_id' => $roleId];
            }
        }

        return [
            'pairs' => $pairs,
            'result' => ['agregadas' => count($pairs), 'existentes' => $existing, 'omitidos' => $selected - $active->count()],
        ];
    }

    private function fingerprint(Collection $roles, array $changes): string
    {
        $grants = $roles->keyBy('id')->sortKeys()->map(fn (Rol $role): array => [
            $role->nombre, PermissionMatrix::normalizeForRoles([$role]),
        ]);
        $pairs = collect($changes['pairs'])->sortBy(['usuario_id', 'rol_id'])->values();

        return hash('sha256', json_encode([$grants, $pairs, $changes['result']], JSON_THROW_ON_ERROR));
    }

    private function isActive(Usuario $user): bool
    {
        return strtoupper((string) ($user->estado ?? 'ACTIVO')) === 'ACTIVO';
    }

    private function activeRoles(): Builder
    {
        return Rol::query()->whereRaw("UPPER(TRIM(estado)) = 'ACTIVO'");
    }

    private function assertRoles(int $count, array $roles): void
    {
        if ($count !== count($roles)) {
            throw ValidationException::withMessages(['roles' => 'Algún rol ya no está activo o no puede asignarse como adicional.']);
        }
    }
}
