<?php

declare(strict_types=1);

if (!in_array($screen, [
    'rq-mina', 'rq-proserge', 'man-power', 'man-power-seleccion', 'man-power-grupos', 'man-power-grupo',
    'mi-asistencia-detalle', 'asistencia-abierta', 'asistencia-cerrada', 'asistencia-individual',
    'asistencia-masiva', 'falta-detalle', 'falta-corregir',
], true)) {
    return null;
}

$demoId = static fn (int $id): string => sprintf('11000000-0000-4000-8000-%012d', $id);
$start = '2026-11-30';
$workDay = '2026-12-01';
$end = '2026-12-05';
$mine = 'Mina de demostración';
$site = 'Parada de mantenimiento';
$position = 'Técnico mecánico';
$plan = [
    'id' => $demoId(3), 'codigo' => 'PO-01', 'nombre' => 'Mantenimiento de planta',
    'estado' => 'VIGENTE', 'fecha_inicio' => $start, 'fecha_fin' => $end, 'archivado' => false,
];
$activity = [
    'id' => $demoId(5), 'grupo_id' => $demoId(4), 'sait' => 'SAIT 01',
    'area' => 'Planta', 'sector' => 'Chancado',
];
$operationGroup = [
    'id' => $demoId(4), 'nombre' => 'Frente mecánico', 'area' => 'Planta',
    'rq_mina_plan_id' => $plan['id'], 'actividades' => [$activity],
    'transportes' => [['cantidad_unidades_requeridas' => 1]],
];
$parada = [
    'id' => $demoId(1), 'rq_mina_id' => $demoId(1), 'mina_id' => $demoId(2),
    'lugar' => $mine, 'mina_nombre' => $mine, 'destino_nombre' => $mine,
    'unidad_minera' => $mine, 'area' => $site, 'destino_tipo' => 'MINA', 'destino_id' => $demoId(2),
    'estado' => 'ENVIADO', 'fecha_inicio' => $start, 'fecha_fin' => $end,
    'creador' => 'Cuenta de demostración', 'supervisor' => ['nombre' => 'Rocío de Prueba'],
    'total_requerido' => 3, 'asignados_fecha' => 2, 'grupos_fecha' => 1,
    'planes_count' => 1, 'plan_vigente' => $plan,
];

if ($screen === 'rq-mina') {
    $base = [
        ...$parada,
        'detalle' => [['puesto' => $position, 'cantidad' => 3, 'cantidad_backup' => 0, 'cantidad_total' => 3]],
        'plans' => [$plan], 'plan_operativo' => [$operationGroup],
    ];

    return view('rq-mina.index', ['data' => [
        'items' => [$base, [...$parada, 'id' => $demoId(6), 'area' => 'Inspección de equipos', 'estado' => 'BORRADOR']],
        'minaOptions' => [['id' => $demoId(2), 'nombre' => $mine]],
        'estadoOptions' => ['borrador', 'enviado', 'cerrado', 'cancelado'],
        'creadores' => [['id' => $demoId(7), 'nombre' => 'Cuenta de demostración']],
    ]])->render();
}

$responsible = ['id' => $demoId(8), 'nombre_completo' => 'Rocío de Prueba', 'dni' => '00000011', 'puesto' => $position];
$candidate = ['id' => $demoId(9), 'nombre_completo' => 'Marcos de Prueba', 'dni' => '00000012', 'puesto' => $position];
$dates = [
    'fecha_inicio' => '30/11/2026', 'fecha_fin' => '05/12/2026',
    'fecha_inicio_iso' => $start, 'fecha_fin_iso' => $end,
];

if (in_array($screen, ['falta-detalle', 'falta-corregir'], true)) {
    $item = (object) [
        'id' => $demoId(34), 'estado' => 'ACTIVA', 'fecha' => $workDay,
        'trabajador_nombre' => $candidate['nombre_completo'], 'trabajador_documento' => $candidate['dni'],
        'destino_tipo' => 'MINA', 'destino_nombre' => $mine, 'asistencia_detalle_id' => $demoId(33),
        'motivo' => 'AUSENCIA', 'descripcion' => 'Ausencia registrada al cierre de la jornada.',
        'observaciones' => null, 'motivo_correccion' => null, 'corregido_at' => null, 'motivo_anulacion' => null,
    ];
    if ($request->query('demo_state') === 'corregida') {
        $item->estado = 'CORREGIDA';
        $item->motivo_correccion = 'Asistencia comprobada en el registro de entrenamiento.';
        $item->corregido_at = $workDay.' 09:00:00';
    }

    return view($screen === 'falta-detalle' ? 'faltas.show' : 'faltas.corregir', ['item' => $item])->render();
}

$attendanceViews = [
    'mi-asistencia-detalle' => 'mi-asistencia.show', 'asistencia-abierta' => 'asistencia.show',
    'asistencia-cerrada' => 'asistencia.show', 'asistencia-individual' => 'asistencia.marcar',
    'asistencia-masiva' => 'asistencia.masivo',
];
if (isset($attendanceViews[$screen])) {
    $isClosed = $screen === 'asistencia-cerrada';
    $attendanceMember = static fn (int $id, array $worker, string $state, ?string $time): array => [
        ...$worker, 'grupo_trabajo_detalle_id' => $demoId($id), 'estado_asistencia' => $state,
        'hora_marcado' => $time, 'posicion_asignacion' => 'TITULAR', 'tipo_asignacion' => 'REGULAR',
        'motivo_estado' => null, 'observaciones' => null,
    ];
    $attendanceGroup = [
        'grupo_id' => $demoId(30), 'estado_grupo' => 'PROGRAMADO', 'fecha' => $workDay, 'turno' => 'DIA',
        'servicio' => 'Inspección de equipos', 'mina_nombre' => $mine, 'destino' => ['nombre' => $mine],
        'horario_salida' => '07:00', 'supervisor' => $responsible,
        'asistencia' => [
            'estado' => $isClosed ? 'CERRADO' : 'REGISTRADO', 'responsable_registro' => $responsible['nombre_completo'],
            'metricas' => [
                'programado' => 2, 'presentes' => 1, 'ausentes' => $isClosed ? 1 : 0,
                'tardanzas' => 0, 'justificados' => 0, 'pendientes' => $isClosed ? 0 : 1, 'cobertura' => 50,
            ],
        ],
        'horario_marcacion' => ['permite_presente' => true, 'mensaje' => null, 'limite' => $workDay.'T07:00:00-05:00'],
        'integrantes' => [
            $attendanceMember(32, $responsible, 'PRESENTE', '06:55:00'),
            $attendanceMember(33, $candidate, $isClosed ? 'AUSENTE' : 'PENDIENTE', null),
        ],
    ];

    return view($attendanceViews[$screen], [
        'grupo' => $attendanceGroup, 'returnUrl' => route('mi-asistencia.index', ['fecha' => $workDay]),
        'user' => (object) ['name' => $responsible['nombre_completo'], 'email' => 'manual@example.test', 'personal' => (object) $responsible],
        'canRegister' => true, 'canClose' => true, 'canViewAll' => false, 'attendanceReady' => true,
    ])->render();
}

if ($screen === 'rq-proserge') {
    $assigned = [
        'id' => $demoId(10), 'nombre' => $responsible['nombre_completo'],
        'comentario' => 'Responsable del frente mecánico', 'estado' => 'ASIGNADO',
        'posicion_asignacion' => 'TITULAR', 'tipo_asignacion' => 'REGULAR', ...$dates,
    ];
    $positionData = [
        'id' => $demoId(11), 'nombre' => $position, 'requeridos' => 3, 'asignados' => 2,
        'titulares_requeridos' => 3, 'titulares_asignados' => 2, 'adicionales' => 0,
        'estado_cobertura' => 'PARCIAL', 'disponibilidad' => ['tipo' => 'pendiente', 'lineas' => ['Selecciona un trabajador.']],
        'personal_asignado' => [
            $assigned,
            [...$assigned, 'id' => $demoId(12), 'nombre' => $candidate['nombre_completo'], 'comentario' => 'Apoyo mecánico'],
        ],
        ...$dates,
    ];
    $rq = [
        'id' => $parada['id'], 'mina' => $mine, 'area' => $site, 'estado' => 'ENVIADO',
        'estado_cierre' => 'abierto', 'solicitado' => 3, 'atendido' => 2,
        'puestos' => [$positionData], ...$dates,
    ];

    return view('rq-proserge.index', ['data' => ['data' => [$rq]]])->render();
}

if ($screen === 'man-power') {
    return view('man-power.paradas', ['data' => [$parada], 'unidades' => [$mine]])->render();
}

$dayGroup = [
    'id' => $demoId(13), 'rq_mina_id' => $parada['id'], 'rq_mina_plan_id' => $plan['id'],
    'plan' => $plan, 'grupo_operativo' => $operationGroup, 'turno' => 'DIA', 'fecha' => $workDay,
    'nombre_snapshot' => 'Frente mecánico · Turno día', 'servicio' => $site, 'area' => 'Planta',
    'paradero' => 'Punto de encuentro de demostración', 'horario_salida' => '07:00',
    'estado' => 'PROGRAMADO', 'supervisor' => $responsible,
    'asignado' => 1, 'requerido' => 2, 'brecha' => 1, 'cantidad_planificada_snapshot' => 2,
    'detalle' => [[
        'id' => $demoId(14), 'rq_proserge_detalle_id' => $demoId(10), 'personal' => $responsible,
        'estado_distribucion' => 'ASIGNADO', 'puesto_asignado_snapshot' => $position,
        'posicion_asignacion_snapshot' => 'TITULAR', 'tipo_asignacion_snapshot' => 'REGULAR',
    ]],
    'movimientos' => [[
        'personal' => $responsible, 'tipo' => 'ASIGNACION', 'origen' => 'MAN_POWER',
        'ocurrido_at' => $start.' 09:30:00', 'actor' => ['email' => 'manual@example.test'],
        'motivo' => 'Distribución inicial del turno',
    ]],
];

if ($screen === 'man-power-grupo') {
    return view('man-power.grupo-detalle', ['grupo' => $dayGroup])->render();
}

$assignment = static fn (int $id, array $worker, bool $available): array => [
    'rq_proserge_detalle_id' => $demoId($id), 'rq_mina_detalle_id' => $demoId(11),
    'trabajador' => $worker['nombre_completo'], 'personal_id' => $worker['id'],
    'cargo_solicitado' => $position, 'puesto_asignado' => $position, 'disponible' => $available,
    'cargo_compartible' => false,
];
$context = [
    'selected' => ['rq_mina_id' => $parada['id'], 'plan_id' => $plan['id'], 'actividad_id' => $activity['id'], 'fecha' => $workDay],
    'rq_mina' => $parada, 'plan' => $plan, 'plans' => [$plan],
    'actividad' => $activity, 'actividades' => [$activity], 'grupos_operativos' => [$operationGroup],
    'asignaciones' => [$assignment(10, $responsible, false), $assignment(12, $candidate, true)],
];

return view('man-power.workspace', [
    'context' => $context,
    'contextsByTurn' => [
        'DIA' => [...$context, 'grupos_man_power' => [$dayGroup], 'resumen' => ['requeridos_por_plan' => 2, 'total_distribuido' => 1]],
        'NOCHE' => [...$context, 'grupos_man_power' => [], 'resumen' => ['requeridos_por_plan' => 1, 'total_distribuido' => 0]],
    ],
    'activeView' => $screen === 'man-power-grupos' ? 'grupos' : 'seleccion',
])->render();
