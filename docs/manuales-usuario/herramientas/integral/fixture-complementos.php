<?php

declare(strict_types=1);

use App\Models\EppRegistro;
use App\Models\EvaluacionesImportLote;
use App\Models\Personal;
use App\Modules\Personal\Resources\PersonalIndexResource;
use App\Modules\Personal\Support\PersonalExportConfig;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

if ($screen === 'personal-importar') {
    return view('personal.import')->render();
}

if (in_array($screen, ['personal-video', 'personal-video-resultados'], true)) {
    DB::connection()->getPdo()->exec("CREATE TABLE minas (id TEXT, nombre TEXT, estado TEXT);
        INSERT INTO minas VALUES ('mina-demo','Mina Demostración Norte','ACTIVO');");
    $sample = collect(range(1, 26))->map(function (int $number) use ($request): array {
        $worker = new Personal(['id' => 'video-persona-'.$number, 'dni' => sprintf('000000%02d', $number),
            'nombre_completo' => 'PERSONA DE DEMOSTRACIÓN '.$number, 'puesto' => 'OPERARIO',
            'estado' => 'INACTIVO', 'contrato' => 'FIJO']);
        $worker->setRelation('minas', collect());

        return PersonalIndexResource::make($worker)->resolve($request);
    });
    $query = trim((string) $request->query('q', ''));
    if ($query !== '') {
        $sample = $sample->filter(fn (array $worker): bool => str_contains((string) ($worker['dni'] ?? ''), $query))->values();
    }
    $total = $sample->count();
    $page = max(1, min((int) $request->query('page', 1), max(1, (int) ceil($total / 25))));
    $rows = $sample->forPage($page, 25)->values()->all();
    $paginationMeta = ['total' => $total, 'currentPage' => $page, 'lastPage' => max(1, (int) ceil($total / 25)),
        'perPage' => 25, 'from' => $total ? ($page - 1) * 25 + 1 : null,
        'to' => $total ? ($page - 1) * 25 + count($rows) : null, 'serverSide' => true];
    $view = view('personal.index', ['trabajadores' => $rows, 'puestoOptions' => ['OPERARIO'],
        'contractTypeOptions' => ['FIJO'], 'minas' => collect(), 'talleres' => collect(), 'oficinas' => collect(),
        'paginationMeta' => $paginationMeta]);

    return $screen === 'personal-video' ? $view->render() : json_encode([
        'html' => $view->fragment('personal-rows'),
        'pagination' => $paginationMeta,
    ], JSON_THROW_ON_ERROR);
}

if ($screen === 'personal' || $screen === 'personal-exportar') {
    DB::connection()->getPdo()->exec("CREATE TABLE minas (id TEXT, nombre TEXT, estado TEXT);
        INSERT INTO minas VALUES ('mina-demo','Mina Demostración Norte','ACTIVO');");
    $rows = collect(range(1, 4))->map(function ($n) use ($request): array {
        $worker = new Personal(['id' => 'demo-persona-'.$n, 'dni' => sprintf('000000%02d', $n), 'nombre_completo' => 'PERSONA DE DEMOSTRACIÓN '.$n,
            'puesto' => $n % 2 === 0 ? 'TÉCNICO' : 'OPERARIO', 'estado' => 'INACTIVO', 'contrato' => 'FIJO']);
        $worker->setRelation('minas', collect());

        return PersonalIndexResource::make($worker)->resolve($request);
    })->all();
    if ($screen === 'personal-exportar') {
        return view('personal.export', [
            'availableColumns' => ['dni' => 'DNI', 'nombre_completo' => 'Apellidos y Nombres', 'puesto' => 'Puesto'],
            'recommendedColumns' => ['dni', 'nombre_completo'], 'selectedWorkers' => [],
            'config' => PersonalExportConfig::fromInput([], ['dni', 'nombre_completo'], true),
            'previewTable' => ['headers' => [], 'rows' => []],
        ])->render();
    }

    return view('personal.index', [
        'trabajadores' => $rows, 'puestoOptions' => ['OPERARIO', 'TÉCNICO'], 'contractTypeOptions' => ['FIJO'],
        'minas' => collect([(object) ['id' => 'mina-demo', 'nombre' => 'Mina Demostración Norte']]), 'talleres' => collect(), 'oficinas' => collect(),
        'paginationMeta' => ['total' => 4, 'currentPage' => 1, 'lastPage' => 1, 'perPage' => 25, 'from' => 1, 'to' => 4, 'serverSide' => true],
    ])->render();
}

if ($screen === 'evaluaciones-importar' || $screen === 'evaluaciones-diario') {
    $daily = $screen === 'evaluaciones-diario';
    $sheet = $daily ? 'EV DESEMPENO' : 'EV SUPERVISORES';
    $entry = ['source_sheet' => $sheet, 'source_row' => 8, 'dni' => '00000001', 'name' => 'Persona de demostración',
        'date' => '2026-11-15', 'payload' => ['total' => 15], 'review_status' => 'blocked', 'reason' => 'Revisar la referencia de la persona en el archivo'];
    $batch = new EvaluacionesImportLote(['id' => 'lote-demostracion', 'hash' => str_repeat('a', 64), 'estado' => 'PREVIEW']);

    return view('evaluaciones.historical-import', [
        'daily' => $daily, 'batch' => $batch, 'filters' => [], 'status' => 'blocked',
        'manifest' => ['proposed' => [], 'blocked' => [$entry], 'unchanged' => [], 'warnings' => []],
        'paginator' => new LengthAwarePaginator([$entry], 1, 50),
    ])->render();
}

if (in_array($screen, ['logistica-dashboard', 'logistica-identificacion', 'logistica-kardex', 'logistica-epp', 'logistica-servicios', 'logistica-vencimientos', 'logistica-costos', 'logistica-cesados'], true)) {
    $tab = substr($screen, strlen('logistica-'));
    $mine = (object) ['id' => 'mina-ejemplo', 'nombre' => 'Mina Demostración Norte'];
    $catalog = collect([
        new EppRegistro(['id' => 'guantes-demo', 'codigo' => 'DEMO-GUA-01', 'nombre' => 'GUANTES DE DEMOSTRACIÓN', 'categoria' => 'EPP', 'estado' => 'ACTIVO', 'requiere_talla' => true, 'tallas' => ['M', 'L'], 'politica_devolucion' => 'RETORNABLE']),
        new EppRegistro(['id' => 'casco-demo', 'codigo' => 'DEMO-CAS-01', 'nombre' => 'CASCO DE DEMOSTRACIÓN', 'categoria' => 'EPP', 'estado' => 'ACTIVO', 'requiere_color' => true, 'colores' => ['BLANCO']]),
    ]);
    $epp = [
        'catalogo' => $catalog, 'eppsActivos' => $catalog, 'minas' => collect([$mine]),
        'conteos' => ['unidades_entregadas' => 0, 'unidades_pendientes' => 0, 'trabajadores' => 0],
        'entregas' => new LengthAwarePaginator([], 0, 10), 'filters' => ['per_page' => 10], 'perPageOptions' => [10, 25, 50, 100],
        'estadosEntrega' => ['ENTREGADO', 'CAMBIADO', 'USO_INCORRECTO', 'PERDIDA_OLVIDO', 'DEVUELTO'],
        'tiposMovimientoEntrega' => ['ENTREGA', 'CAMBIO', 'DEVOLUCION'],
    ];
    if ($tab === 'epp') {
        return view('epps.index', $epp)->render();
    }
    $items = $catalog->map(fn (EppRegistro $row): array => [
        'id' => $row->id, 'codigo' => $row->codigo, 'nombre' => $row->nombre, 'categoria' => $row->categoria,
        'vida_util' => 30, 'estado' => $row->estado, 'tallas' => $row->tallas, 'colores' => $row->colores, 'otros_atributos' => [],
    ]);

    $emptyPanels = array_fill_keys(['filterChips', 'mineSummary', 'coverageByItem', 'missingHeatmap', 'sizeSummary',
        'stockRows', 'urgentActions', 'expiringDeliveries', 'recentDeliveries'], collect());
    $parada = ['id' => 'parada-demo', 'mina_nombre' => $mine->nombre, 'area' => 'Mantenimiento',
        'estado' => 'EN_CURSO', 'estado_label' => 'En ejecución',
        'fecha_inicio_label' => '05/12/2026', 'fecha_fin_label' => '06/12/2026'];
    $solicitud = [
        'id' => 'transporte-demo-pendiente', 'rq_mina_id' => $parada['id'], 'parada' => $mine->nombre,
        'grupo' => 'Montaje de demostración', 'alcance' => 'Grupo', 'unidad_carga' => 'Equipo',
        'tipo_transporte_label' => 'Carga', 'turno_label' => 'Día', 'solicitado' => 'Camión de carga',
        'cantidad_unidades_requeridas' => 1, 'fecha_inicio_label' => '05/12/2026', 'fecha_fin_label' => '06/12/2026',
    ];
    $asignado = array_replace($solicitud, [
        'id' => 'transporte-demo-asignado', 'grupo' => 'Inspección de demostración', 'atendido' => true,
        'estado_label' => 'Asignado', 'estado_tone' => 'success', 'estado_logistico' => 'ASIGNADO',
        'origen' => 'EMPRESA', 'origen_label' => 'Empresa', 'placas_asignadas' => 'DEM-101',
        'fecha_inicio' => '2026-12-05', 'fecha_fin' => '2026-12-06',
    ]);

    return view('logistica.index', [
        'activeTab' => $tab, 'identityRows' => $items, 'identityCatalogRows' => $items,
        'filters' => [], 'options' => ['minas' => collect([$mine]), 'cargos' => collect(), 'epps' => $catalog,
            'paradas' => collect([$parada])], 'metrics' => [],
        'eppModule' => $epp,
        'serviceRows' => collect([$solicitud, $asignado]),
        'herramientasModule' => ['items' => [[
            'rq_mina_id' => $parada['id'], 'lugar' => $mine->nombre, 'area' => $parada['area'],
            'semana' => 49, 'anio_semana' => 2026, 'grupos_count' => 1, 'estado_lista' => 'BORRADOR',
            'puede_completar_requerimiento' => true,
        ]]],
    ] + $emptyPanels)->render();
}

return null;
