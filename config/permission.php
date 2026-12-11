<?php

use App\Modules\Seguridad\Models\SpatieRol;
use Spatie\Permission\Models\Permission;

return [
    'models' => [
        'permission' => Permission::class,
        'role' => SpatieRol::class,
    ],

    'table_names' => [
        'roles' => 'spatie_roles',
        'permissions' => 'spatie_permissions',
        'model_has_permissions' => 'spatie_model_has_permissions',
        'model_has_roles' => 'spatie_model_has_roles',
        'role_has_permissions' => 'spatie_role_has_permissions',
    ],

    // The current authorization stays in effect while the projected permissions are verified.
    'register_permission_check_method' => false,
    'proserge_authorization' => (bool) env('PROSERGE_SPATIE_AUTHORIZATION', false),
];
