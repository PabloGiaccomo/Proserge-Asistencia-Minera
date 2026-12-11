<?php

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
view()->share('errors', new Illuminate\Support\ViewErrorBag);

$base = '09000000-0000-4000-8000-00000000000';
$screen = $argv[1] ?? '';

if (in_array($screen, ['bandeja', 'bandeja-resultados'], true)) {
    $search = $argv[2] ?? '';
    $permissions = App\Support\Rbac\PermissionCatalog::matrixFromSelections([
        'personal' => ['ver', 'editar', 'actualizar', 'eliminar'],
        'personal_ingresos' => ['ver', 'aprobar'],
    ]);
    session(['user.permissions' => $permissions]);

    $rows = collect(['MORALES', 'RUIZ', 'SALAZAR', 'VEGA', 'GARCÍA', 'AGUILAR'])
        ->map(function (string $surname, int $index) use ($base): App\Models\PersonalIngreso {
            $row = new App\Models\PersonalIngreso;
            $row->forceFill([
                'id' => $base.($index + 4),
                'tipo_documento' => 'DNI',
                'numero_documento' => '1000010'.$index,
                'proposito' => $index === 1 ? 'ACTUALIZACION' : 'ALTA',
                'estado' => 'FICHA_RECIBIDA',
                'submitted_at' => '2026-11-16 14:15:00',
                'datos_json' => [
                    'apellido_paterno' => $surname,
                    'nombres' => 'PERSONA DE PRUEBA',
                    'puesto' => 'TÉCNICO DE MANTENIMIENTO',
                    'correo' => 'persona'.$index.'@example.test',
                    'telefono' => '90000000'.$index,
                ],
            ]);
            $person = (new App\Models\Personal)->forceFill(['nombre_completo' => $surname.' PERSONA DE PRUEBA']);
            $row->setRelation('personalExistente', $index === 1 ? $person : null);
            $row->setRelation('personalCreado', null);

            return $row;
        })
        ->filter(fn ($row) => stripos($row->datos_json['apellido_paterno'], $search) !== false
            || str_contains($row->numero_documento, $search));
    $listing = [
        'rows' => $rows,
        'rowsTotal' => $rows->count(),
        'canReviewBatch' => true,
        'ingresosService' => app(App\Modules\Personal\Services\PersonalIngresoService::class),
    ];

    if ($screen === 'bandeja-resultados') {
        $service = Mockery::mock(App\Modules\Personal\Services\PersonalIngresoService::class)->makePartial();
        $service->shouldReceive('list')->with(['estado' => 'FICHA_RECIBIDA', 'search' => $search])->once()->andReturn($rows);
        $request = Illuminate\Http\Request::create('/personal/fichas/temporales', 'GET', [
            'estado' => 'FICHA_RECIBIDA',
            'q' => $search,
        ], server: ['HTTP_ACCEPT' => 'application/json']);
        echo (new App\Modules\Personal\Controllers\PersonalIngresoController($service))->index($request)->getContent();
        Mockery::close();

        return;
    }

    echo view('personal.fichas.ingresos', $listing + [
        'recentBatches' => [],
        'dailyKey' => ['fecha' => '2026-11-17', 'clave' => '123456'],
        'publicUrl' => url('/ingreso'),
        'estadoFilter' => 'FICHA_RECIBIDA',
        'search' => $search,
        'statusLabels' => ['' => 'Todos', 'FICHA_RECIBIDA' => 'Ficha recibida'],
    ])->render();
    return;
}

$fixture = match ($screen) {
    'contratos' => ['personal.contratos.carga-firmados', ['lote' => null, 'maxBytes' => 1024 * 1024, 'canPreviewPdf' => true]],
    'revision' => ['personal.fichas.ingresos-lote', [
        'batch' => ['id' => $base.'1', 'revision' => str_repeat('c', 64), 'vencido' => false, 'filas' => [
            ['id' => $base.'2', 'ingreso_id' => $base.'4', 'trabajador' => 'Trabajador de prueba 1', 'proposito' => 'ALTA',
                'fecha_inicio_contrato' => '2026-11-04', 'fecha_fin_contrato' => null, 'estado' => 'LISTA', 'mensaje' => null],
            ['id' => $base.'3', 'ingreso_id' => $base.'5', 'trabajador' => 'Trabajador de prueba 2', 'proposito' => 'ACTUALIZACION',
                'fecha_inicio_contrato' => null, 'fecha_fin_contrato' => null, 'estado' => 'LISTA', 'mensaje' => null],
        ]],
    ]],
};

echo view(...$fixture)->render();
