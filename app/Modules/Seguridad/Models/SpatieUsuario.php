<?php

namespace App\Modules\Seguridad\Models;

use App\Models\Usuario;
use Spatie\Permission\Traits\HasRoles;

class SpatieUsuario extends Usuario
{
    use HasRoles;

    public const GUARD = 'proserge';

    protected string $guard_name = self::GUARD;

    public function getMorphClass(): string
    {
        return (new Usuario)->getMorphClass();
    }
}
