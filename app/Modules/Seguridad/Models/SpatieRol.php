<?php

namespace App\Modules\Seguridad\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Spatie\Permission\Models\Role;

class SpatieRol extends Role
{
    use HasUuids;
}
