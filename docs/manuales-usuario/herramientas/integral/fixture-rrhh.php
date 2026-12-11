<?php

use App\Models\ExamenMinero;
use App\Models\MinaRequisito;
use App\Models\Personal;
use App\Models\PersonalBloqueo;
use App\Models\PersonalContrato;
use App\Models\PersonalContratoDato;
use App\Models\PersonalMina;
use App\Models\PersonalMinaExamen;
use App\Modules\Personal\Services\PersonalContratoService;
use App\Modules\Personal\Services\PersonalIngresoService;
use App\Modules\Personal\Services\PersonalMinaDashboardService;
use App\Modules\Personal\Services\PersonalMinaHabilitacionService;
use App\Modules\Personal\Support\PersonalFichaCatalog;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

if (in_array($screen, ['ficha-publica-clave', 'ficha-publica-formulario'], true)) {
    return view('ficha-public.ingreso', [
        'authorized' => $screen === 'ficha-publica-formulario',
        'data' => PersonalFichaCatalog::emptyData(),
        'sections' => PersonalFichaCatalog::sections(),
        'familiares' => $app->make(PersonalIngresoService::class)->familyRowsForForm(),
        'documentRequirements' => PersonalFichaCatalog::documentRequirements(),
        'declarationCheckboxes' => PersonalFichaCatalog::declarationCheckboxes(),
        'puestoOptions' => ['Técnica de mantenimiento'],
    ])->render();
}

if (!in_array($screen, ['documentos', 'bienestar', 'bienestar-nuevo', 'bienestar-cartilla', 'bienestar-editar', 'contratos-individual', 'contrato-detalle', 'habilitacion'], true)) {
    return null;
}

$worker = (new Personal)->forceFill([
    'id' => '03000000-0000-4000-8000-000000000001',
    'dni' => '10003001',
    'tipo_documento' => 'DNI',
    'numero_documento' => '10003001',
    'nombre_completo' => 'VALERIA DEMOSTRACIÓN',
    'puesto' => 'Técnica de mantenimiento',
    'estado' => 'ACTIVO',
])->setRelation('fichaColaborador', null);
$today = Carbon::today();
$contractFile = 'Contrato firmado de demostración.pdf';

if ($screen === 'habilitacion') {
    $miningService = $app->make(PersonalMinaHabilitacionService::class);
    $worker->forceFill(['estado' => 'INACTIVO', 'minas_activas_count' => 1]);
    $worker->setRelation('contratoLaboralActual', null);
    $mine = (object) ['id' => '03000000-0000-4000-8000-000000000031', 'nombre' => 'Mina Demostración Norte'];
    $otherMine = (object) ['id' => '03000000-0000-4000-8000-000000000032', 'nombre' => 'Mina Demostración Sur'];
    $catalogExam = (new ExamenMinero)->forceFill([
        'id' => '03000000-0000-4000-8000-000000000035',
        'nombre' => 'Inducción de seguridad',
        'tipo' => 'Curso',
        'categoria_operativa' => 'CURSO',
        'activo' => true,
        'max_intentos' => 2,
        'permite_convalidacion' => true,
    ])->setRelation('precios', collect());
    $requirement = (new MinaRequisito)->forceFill([
        'id' => '03000000-0000-4000-8000-000000000036',
        'mina_id' => $mine->id,
        'examen_id' => $catalogExam->id,
        'activo' => true,
        'obligatorio' => true,
        'permite_no_aplica' => true,
        'permite_convalidacion_mina' => true,
        'convalidar_desde_otras_minas' => true,
    ])->setRelation('examen', $catalogExam);
    $exam = (new PersonalMinaExamen)->forceFill([
        'id' => '03000000-0000-4000-8000-000000000033',
        'nombre_snapshot' => $catalogExam->nombre,
        'estado' => 'PENDIENTE',
        'max_intentos_snapshot' => 2,
        'obligatorio_snapshot' => true,
    ])->setRelation('intentos', collect())->setRelation('examen', $catalogExam)->setRelation('requisitoMina', $requirement);
    $assignment = (new PersonalMina)->forceFill([
        'id' => '03000000-0000-4000-8000-000000000034',
        'personal_id' => $worker->id,
        'mina_id' => $mine->id,
        'estado_habilitacion' => 'EN_PROCESO',
        'activo' => true,
    ])->setRelation('personal', $worker)->setRelation('mina', $mine)->setRelation('examenes', collect([$exam]));

    return view('personal.habilitacion-minera.index', [
        'service' => $miningService,
        'selectedWorker' => $worker,
        'workers' => new LengthAwarePaginator([$worker], 1, 20),
        'workersTotal' => 1,
        'mineBoard' => [
            ['mine' => $mine, 'state' => 'EN_PROCESO', 'label' => 'En proceso', 'reason' => 'Falta registrar inducción', 'assignment' => $assignment, 'summary' => ['total' => 1, 'resueltos' => 0]],
            ['mine' => $otherMine, 'state' => 'NEUTRO', 'label' => 'Disponible', 'reason' => 'Sin proceso iniciado.'],
        ],
        'mines' => collect([$mine, $otherMine]),
        'assignments' => new LengthAwarePaginator([], 0, 15),
        'requirements' => collect([$requirement]),
        'exams' => collect([$catalogExam]),
        'allExams' => collect([$catalogExam]),
        'requirementSyncs' => collect(),
        'filters' => [],
        'miningDashboard' => $app->make(PersonalMinaDashboardService::class)->emptyDashboard(),
        'dashboardFilters' => [],
        'stateOptions' => $miningService->habilitationStateOptions(),
        'examStateOptions' => $miningService->examStateOptions(),
        'attemptResultOptions' => $miningService->attemptResultOptions(),
        'importPreview' => null,
        'importPreviewOpen' => false,
        'upcomingExpirations' => collect(),
        'scheduledControl' => null,
        'scheduledControlFilters' => null,
        'emoClinics' => collect(),
    ])->render();
}

$block = (new PersonalBloqueo)->forceFill([
    'id' => '03000000-0000-4000-8000-000000000002',
    'personal_id' => $worker->id,
    'tipo' => 'vacaciones',
    'fecha_inicio' => '2026-11-25',
    'fecha_fin' => '2026-11-30',
    'motivo' => 'Vacaciones programadas de demostración',
    'detalle' => 'Periodo de práctica para el manual',
    'estado' => 'ACTIVO',
])->setRelation('bloqueadoPor', (object) ['personal' => null, 'email' => 'bienestar@example.test']);

if ($screen === 'documentos') {
    $rows = [
        ['dni_vigente', 'APROBADO', 'DNI de ejemplo.pdf'],
        ['certificado_unico_laboral', 'OBSERVADO', 'Certificado de ejemplo.pdf'],
        ['cv_documentado', 'CARGADO', 'CV de ejemplo.pdf'],
        ['vida_ley_notarial', 'PENDIENTE', null],
        ['matrimonio_union', 'NO_APLICA', null],
    ];
    $requirements = PersonalFichaCatalog::documentRequirements();
    $matrix = [];
    foreach ($rows as $index => [$key, $state, $name]) {
        $requirement = $requirements[$key];
        $matrix[] = [
            'key' => $key,
            'label' => $requirement['label'],
            'description' => $requirement['description'],
            'estado' => $state,
            'required' => $requirement['required'],
            'conditional' => isset($requirement['condition']),
            'applies' => $state !== 'NO_APLICA',
            'pending_review' => $state === 'CARGADO',
            'missing_file' => $state === 'PENDIENTE',
            'archivo' => $name ? (object) [
                'id' => '03000000-0000-4000-8000-00000000001'.$index,
                'nombre_original' => $name,
                'created_at' => Carbon::parse('2026-11-20 10:15'),
                'size' => 160000,
            ] : null,
            'observacion' => $state === 'OBSERVADO' ? 'Adjuntar una copia completa y legible.' : null,
            'special' => $requirement['special'] ?? null,
            'vida_ley_entrega_fisica' => 'PENDIENTE',
            'vida_ley_entrega_observacion' => null,
        ];
    }

    return view('personal.documentos.index', [
        'trabajador' => $worker,
        'ficha' => (object) ['id' => '03000000-0000-4000-8000-000000000020'],
        'contratoDatos' => (new PersonalContratoDato)->forceFill([
            'signed_at' => '2026-11-20 10:15',
            'signed_contract_original_name' => $contractFile,
            'signed_contract_size' => 160000,
        ]),
        'documentMatrix' => $matrix,
        'documentStateLabels' => PersonalFichaCatalog::documentStateLabels(),
        'vidaLeyPhysicalStateLabels' => PersonalFichaCatalog::vidaLeyPhysicalStateLabels(),
        'documentTypeOptions' => array_column($matrix, 'label', 'key'),
        'documentSummary' => ['aprobados' => 1, 'cargados' => 1, 'pendientes' => 1, 'observados' => 1, 'no_aplica' => 1, 'total' => 5],
        'canViewContracts' => true,
        'canEditWorker' => true,
        'canUploadDocuments' => true,
        'canDownloadDocuments' => true,
        'canReviewDocuments' => true,
        'extraArchivos' => collect(),
        'isMujer' => false,
    ])->render();
}

if ($screen === 'bienestar') {
    return view('bienestar.index', [
        'filters' => ['fecha_inicio' => '2026-11-01', 'fecha_fin' => '2026-11-30'],
        'resumen' => ['total_activos_hoy' => 2, 'vacaciones_hoy' => 1, 'restriccion_hoy' => 1, 'trabajadores_no_disponibles_periodo' => 2],
        'trabajadoresBloqueados' => collect([
            ['personal_id' => $worker->id, 'nombre' => $worker->nombre_completo, 'dni' => $worker->dni, 'motivos' => [
                ['tipo' => 'Vacaciones', 'motivo' => 'Periodo programado'],
            ], 'registrado_por' => ['Equipo de Bienestar de demostración']],
            ['personal_id' => '03000000-0000-4000-8000-000000000003', 'nombre' => 'ALEX PRUEBA', 'dni' => '10003003', 'motivos' => [
                ['tipo' => 'Restricción temporal', 'motivo' => 'Restricción de demostración'],
            ], 'registrado_por' => ['Equipo de Bienestar de demostración']],
        ]),
    ])->render();
}

if ($screen === 'bienestar-nuevo') {
    return view('bienestar.create-bloqueo', ['trabajadores' => collect([$worker])])->render();
}

if ($screen === 'bienestar-editar') {
    return view('bienestar.edit-bloqueo', ['trabajador' => $worker, 'bloqueo' => $block, 'month' => '2026-11'])->render();
}

if ($screen === 'bienestar-cartilla') {
    $calendar = array_fill(0, 6, null);
    foreach (range(1, 30) as $day) {
        $calendar[] = [
            'day' => $day,
            'has_bloqueo' => $day >= 25,
            'tipo_key' => 'vacaciones',
            'bloqueos' => $day >= 25 ? collect([$block]) : collect(),
        ];
    }

    return view('bienestar.show', [
        'trabajador' => $worker,
        'soloCalendario' => false,
        'month' => '2026-11', 'monthLabel' => 'noviembre de 2026',
        'prevMonth' => '2026-10', 'nextMonth' => '2026-12',
        'calendar' => array_chunk($calendar, 7),
        'bloqueos' => collect([$block]),
        'history' => collect(),
    ])->render();
}

$contractService = $app->make(PersonalContratoService::class);
$current = (new PersonalContrato)->forceFill([
    'id' => '03000000-0000-4000-8000-000000000004',
    'personal_id' => $worker->id,
    'contrato_numero' => 1,
    'estado' => 'ACTIVO',
    'origen_registro' => 'NUEVO',
    'tipo_contrato' => 'FIJO',
    'puesto' => $worker->puesto,
    'area' => 'Operaciones',
    'fecha_inicio' => $today->copy()->subMonths(2),
    'fecha_fin' => $today->copy()->addDays(7),
    'signed_at' => $today->copy()->subMonths(2),
    'signed_contract_path' => 'demostracion/sin-archivo-real.pdf',
    'signed_contract_original_name' => $contractFile,
])->setRelation('activadoPor', null)->setRelation('cerradoPor', null);

if ($screen === 'contrato-detalle') {
    return view('personal.contratos.show', [
        'personal' => $worker,
        'contrato' => $current,
        'contratoService' => $contractService,
        'snapshot' => ['capturado_at' => $current->signed_at->format('Y-m-d H:i:s'), 'trabajador' => $worker->getAttributes()],
        'signedContractFileExists' => true,
    ])->render();
}

$next = (new PersonalContrato)->forceFill([
    'id' => '03000000-0000-4000-8000-000000000005',
    'personal_id' => $worker->id,
    'contrato_numero' => 2,
    'estado' => 'PREPARACION',
    'tipo_movimiento' => 'RENOVACION',
    'origen_contrato_id' => $current->id,
    'tipo_contrato' => 'FIJO',
    'puesto' => $worker->puesto,
    'area' => 'Operaciones',
    'fecha_inicio' => $current->fecha_fin->copy()->addDay(),
    'fecha_fin' => $current->fecha_fin->copy()->addMonths(3),
])->setRelation('activadoPor', null)->setRelation('cerradoPor', null);

return view('personal.contratos.index', [
    'personal' => $worker,
    'trabajador' => $worker->getAttributes(),
    'contratos' => collect([$next, $current]),
    'contratoService' => $contractService,
])->render();
