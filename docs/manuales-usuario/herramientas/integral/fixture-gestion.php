<?php

declare(strict_types=1);

use App\Models\Rol;
use App\Support\Rbac\PermissionCatalog;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

$managementScreens = [
    'herramientas', 'herramientas-detalle', 'herramientas-entregas', 'herramientas-recepcion',
    'catalogos', 'minas', 'mina-detalle', 'mina-form', 'mina-nueva', 'talleres', 'taller-form', 'taller-nuevo', 'oficinas', 'oficina-form', 'oficina-nueva',
    'paraderos', 'paradero-detalle', 'notificaciones', 'usuario-editar', 'usuario-scope', 'roles-listado', 'rol-crear',
];

if (!in_array($screen, $managementScreens, true)) {
    return null;
}

$toolParadaId = 'manual-parada';
$toolList = [
    'rq_mina_id' => $toolParadaId,
    'lugar' => 'Mina Demostración',
    'area' => 'Mantenimiento',
    'semana' => 49,
    'anio_semana' => 2026,
    'grupos_count' => 1,
    'estado_lista' => 'BORRADOR',
    'puede_completar_requerimiento' => true,
    'puede_editar' => true,
    'puede_actualizar_pedido' => true,
    'parada_iniciada' => false,
    'parada_finalizada' => false,
    'dias_para_limite' => 3,
    'fecha_inicio' => '2026-12-05',
    'fecha_fin' => '2026-12-06',
    'fecha_limite_envio' => '2026-12-03',
    'supervisor_responsable' => ['nombre' => 'Supervisor de demostración', 'correo' => 'supervision@example.test'],
    'observaciones' => 'Preparar material para el grupo de montaje.',
    'grupos' => [
        [
            'id' => 'grupo-montaje',
            'nombre' => 'Montaje de demostración',
            'observaciones' => 'Separar equipos por grupo.',
            'base' => [
                [
                    'id' => 'herramienta-demostracion',
                    'descripcion' => 'Llave de torque',
                    'cantidad_solicitada' => 2,
                    'cantidad_entregada' => 2,
                    'cantidad_recibida' => 1,
                    'observaciones' => 'Retorno al cierre de la parada.',
                    'recepcion_estado' => 'INCOMPLETO',
                ],
                [
                    'id' => 'herramienta-adicional',
                    'descripcion' => 'Juego de dados',
                    'cantidad_solicitada' => 1,
                    'cantidad_entregada' => 1,
                    'cantidad_recibida' => 1,
                ],
            ],
            'adicional' => [],
            'consumibles_base' => [
                ['id' => 'consumible-demostracion', 'descripcion' => 'Cinta de señalización', 'cantidad_solicitada' => 4, 'unidad' => 'rollo'],
            ],
            'consumibles_adicional' => [],
        ],
    ],
];

if ($screen === 'herramientas') {
    return view('parada-herramientas.index', [
        'items' => [
            $toolList,
            array_replace($toolList, [
                'rq_mina_id' => 'parada-en-ejecucion',
                'area' => 'Montaje',
                'semana' => 48,
                'estado_lista' => 'ENVIADO',
                'puede_completar_requerimiento' => false,
                'parada_iniciada' => true,
            ]),
            array_replace($toolList, [
                'rq_mina_id' => 'parada-finalizada',
                'area' => 'Inspección',
                'semana' => 47,
                'estado_lista' => 'ENVIADO',
                'puede_completar_requerimiento' => false,
                'parada_iniciada' => true,
                'parada_finalizada' => true,
                'limite_envio_vencido' => true,
            ]),
        ],
        'filters' => [],
        'deadlineAlerts' => [['rq_mina_id' => $toolParadaId, 'dias_para_limite' => 3, 'lugar' => 'Mina Demostración']],
    ])->render();
}

if ($screen === 'herramientas-detalle') {
    return view('parada-herramientas.show', ['item' => $toolList])->render();
}

if ($screen === 'herramientas-entregas' || $screen === 'herramientas-recepcion') {
    $receiving = $screen === 'herramientas-recepcion';

    return view('parada-herramientas.pedido', [
        'item' => array_replace($toolList, [
            'estado_lista' => 'ENVIADO',
            'puede_completar_requerimiento' => false,
            'puede_editar' => false,
            'parada_iniciada' => true,
            'parada_finalizada' => $receiving,
            'fecha_recepcion_default' => '2026-12-06',
        ]),
        'modo' => $receiving ? 'recepcion' : 'entrega',
    ])->render();
}

if ($screen === 'catalogos') {
    return view('catalogos.index')->render();
}

$stop = [
    'id' => 'paradero-demostracion',
    'nombre' => 'Paradero de demostración',
    'ubicacion' => 'Acceso norte',
    'estado' => 'ACTIVO',
    'activo' => true,
    'mina' => 'Mina Demostración',
];

$mine = [
    'id' => 'mina-demostracion',
    'nombre' => 'Mina Demostración',
    'unidad_minera' => 'Unidad de capacitación',
    'ubicacion' => 'Sector de demostración',
    'color' => '#19D3C5',
    'estado' => 'ACTIVO',
    'activo' => true,
    'paraderos' => [$stop],
];

$workshop = ['id' => 'taller-demostracion', 'nombre' => 'Taller de demostración', 'ubicacion' => 'Patio de capacitación', 'estado' => 'ACTIVO', 'activo' => true];
$office = ['id' => 'oficina-demostracion', 'nombre' => 'Oficina de demostración', 'ubicacion' => 'Sede de capacitación', 'estado' => 'ACTIVO', 'activo' => true];
$catalogFixture = match ($screen) {
    'minas' => ['catalogos.minas.index', ['data' => [$mine]]],
    'mina-nueva' => ['catalogos.minas.create', ['item' => null]],
    'mina-form' => ['catalogos.minas.edit', ['item' => $mine]],
    'mina-detalle' => ['catalogos.minas.show', ['item' => $mine]],
    'talleres' => ['catalogos.talleres.index', ['data' => [$workshop]]],
    'taller-nuevo' => ['catalogos.talleres.create', ['item' => null]],
    'taller-form' => ['catalogos.talleres.edit', ['item' => $workshop]],
    'oficinas' => ['catalogos.oficinas.index', ['data' => [$office]]],
    'oficina-nueva' => ['catalogos.oficinas.create', ['item' => null]],
    'oficina-form' => ['catalogos.oficinas.edit', ['item' => $office]],
    'paraderos' => ['catalogos.paraderos.index', ['data' => [$stop]]],
    'paradero-detalle' => ['catalogos.paraderos.show', ['item' => $stop]],
    default => null,
};

if ($catalogFixture !== null) {
    return view($catalogFixture[0], $catalogFixture[1])->render();
}

$mineOption = (object) ['id' => $mine['id'], 'nombre' => $mine['nombre']];
$notificationTypes = collect([
    (object) ['id' => 'tipo-parada', 'module' => 'rq_mina', 'code' => 'PARADA_DEMO', 'default_title' => 'Actualización de parada de demostración', 'category' => 'OPERACION', 'default_priority' => 'medium', 'is_active' => true],
    (object) ['id' => 'tipo-herramientas', 'module' => 'rq_mina', 'code' => 'HERRAMIENTAS_DEMO', 'default_title' => 'Lista de herramientas por vencer', 'category' => 'OPERACION', 'default_priority' => 'high', 'is_active' => true],
]);

if (in_array($screen, ['usuario-editar', 'usuario-scope', 'roles-listado', 'rol-crear'], true)) {
    $primaryRole = new Rol([
        'id' => 'rol-consulta',
        'nombre' => 'CONSULTA OPERATIVA DEMO',
        'descripcion' => 'Accede al listado de requerimientos de demostración.',
        'estado' => 'ACTIVO',
        'permisos' => PermissionCatalog::matrixFromSelections(['rq_mina' => ['ver']]),
    ]);
    $primaryRole->usuarios_count = 1;
    $areaRole = new Rol(['id' => 'rol-area', 'nombre' => 'LOGÍSTICA DEMO', 'estado' => 'ACTIVO']);
    $cargoRole = new Rol(['id' => 'rol-cargo', 'nombre' => 'COORDINADOR DEMO', 'estado' => 'ACTIVO']);
    $inactiveRole = new Rol(['id' => 'rol-inactivo', 'nombre' => 'ARCHIVO DEMO', 'estado' => 'INACTIVO']);
    $areaRole->setRelation('pivot', (object) ['tipo' => 'area']);
    $roles = collect([$primaryRole, $areaRole, $cargoRole, $inactiveRole]);

    if ($screen === 'roles-listado') {
        return view('seguridad.roles.index', ['roles' => $roles])->render();
    }

    if ($screen === 'rol-crear') {
        return view('seguridad.roles.create', [
            'rol' => new Rol(['estado' => 'ACTIVO', 'permisos' => []]),
            'mode' => 'create',
            'modules' => PermissionCatalog::availableModules(['notificaciones']),
            'actions' => PermissionCatalog::availableActions(['notificaciones']),
            'moduleActions' => PermissionCatalog::availableModuleActions(['notificaciones']),
            'notificationModules' => ['notificaciones' => PermissionCatalog::moduleLabel('notificaciones')],
            'notificationModuleActions' => ['notificaciones' => ['ver', 'actualizar']],
            'notificationTypes' => $notificationTypes,
        ])->render();
    }

    $usuario = (object) [
        'id' => 'usuario-demostracion',
        'email' => 'trabajador.demo@example.test',
        'estado' => 'ACTIVO',
        'rol_id' => $primaryRole->id,
        'rol' => $primaryRole,
        'rolesAdicionales' => collect([$areaRole]),
        'personal' => (object) ['nombre_completo' => 'Trabajador de demostración', 'dni' => '00000000', 'estado' => 'ACTIVO', 'puesto' => 'Auxiliar de demostración'],
        'scopesMina' => collect([(object) ['mina_id' => $mineOption->id, 'mina' => $mineOption]]),
    ];

    if ($screen === 'usuario-scope') {
        return view('seguridad.usuarios.scope', [
            'usuario' => $usuario,
            'minas' => collect([
                (object) ['id' => $mineOption->id, 'nombre' => $mineOption->nombre, 'estado' => 'ACTIVO'],
                (object) ['id' => 'mina-sur-demo', 'nombre' => 'Unidad Sur Demostración', 'estado' => 'ACTIVO'],
            ]),
            'scopeIds' => [$mineOption->id],
        ])->render();
    }

    return view('seguridad.usuarios.edit', [
        'usuario' => $usuario,
        'roles' => $roles->where('estado', 'ACTIVO'),
        'roleBuckets' => ['areas' => collect([$areaRole]), 'cargos' => collect([$cargoRole])],
        'hasEstadoColumn' => true,
        'notificationTypes' => $notificationTypes,
        'notificationPreferences' => collect([
            'tipo-herramientas' => (object) ['in_app_enabled' => true, 'minimum_priority' => 'high'],
        ]),
    ])->render();
}

$notificationDate = Carbon::parse('2026-11-30 09:00:00', 'America/Lima');
$notices = collect([
    (object) [
        'id' => 'aviso-herramientas',
        'status' => 'UNREAD',
        'created_at' => $notificationDate,
        'event' => (object) [
            'title' => 'Lista de herramientas por vencer',
            'message' => 'Revisa el requerimiento de montaje de Mina Demostración.',
            'module' => 'rq_mina',
            'priority' => 'high',
            'mina' => $mineOption,
            'action_route' => 'herramientas-parada.show',
            'action_label' => 'Ver lista',
        ],
    ],
    (object) [
        'id' => 'aviso-plan',
        'status' => 'READ',
        'created_at' => $notificationDate->copy()->subDay(),
        'event' => (object) [
            'title' => 'Plan de demostración actualizado',
            'message' => 'Ya están disponibles las fechas del plan operativo.',
            'module' => 'rq_mina',
            'priority' => 'medium',
            'mina' => $mineOption,
            'action_route' => null,
            'action_label' => null,
        ],
    ],
]);
view()->share('headerNotifications', $notices);
view()->share('headerUnreadCount', 1);

return $app->make(App\Modules\Personal\Controllers\PersonalPageController::class)->home()->render();
