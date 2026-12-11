<?php

namespace App\Modules\Seguridad\Services;

use App\Models\Usuario;
use App\Modules\Seguridad\Models\SpatieUsuario;
use App\Support\Rbac\PermissionCatalog;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Facades\Schema;
use WeakMap;

#[Scoped]
class SpatieAuthorization
{
    private WeakMap $matrices;

    private ?bool $available = null;

    public function __construct()
    {
        $this->matrices = new WeakMap;
    }

    public function resolve(Usuario $user, array $legacy): array
    {
        if (! $user->exists || ! ($this->available ??= Schema::hasTable(config('permission.table_names.role_has_permissions')))) {
            return $legacy;
        }

        $projected = $this->matrices[$user] ??= $this->projectedMatrix($user);

        return $projected === $legacy ? $projected : $legacy;
    }

    private function projectedMatrix(Usuario $user): array
    {
        $matrix = PermissionCatalog::emptyMatrix();
        $projection = SpatieUsuario::query()->find($user->id);
        foreach ($projection?->getPermissionsViaRoles()->where('guard_name', SpatieUsuario::GUARD) ?? [] as $grant) {
            $parts = explode('.', $grant->name, 2);
            if (count($parts) === 2 && isset($matrix[$parts[0]][$parts[1]])) {
                $matrix[$parts[0]][$parts[1]] = true;
            }
        }

        return $matrix;
    }
}
