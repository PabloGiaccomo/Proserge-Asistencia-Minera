<?php

use Illuminate\Contracts\Console\Kernel;

putenv('APP_ENV=testing');
putenv('DB_DATABASE=proserge_app_test');
putenv('DB_URL=');
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$plan = [];
foreach (range(0, 7) as $group) {
    $activities = [];
    foreach (range(0, 3) as $activity) {
        $activities[] = ['id' => "activity-$group-$activity", 'client_key' => "key-$group-$activity", 'sait' => "SAIT-$group-$activity", 'ait_trabajo' => 'AIT prueba', 'turnos' => []];
    }
    $plan[] = ['id' => "group-$group", 'nombre' => "Grupo $group", 'actividades' => $activities, 'transportes' => [
        ['id' => "transport-$group", 'unidad_carga' => 'Bus', 'atencion' => 'ASIGNADO', 'atencion_label' => 'Asignado', 'atencion_tone' => 'success', 'placas_asignadas' => 'DEMO-01'],
    ]];
}

echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head><body>';
echo view('rq-mina.partials.plan-operativo-editor', ['editorId' => 'performanceEditor', 'planOperativo' => $plan, 'paradaFechaInicio' => '2026-11-02', 'paradaFechaFin' => '2026-11-15'])->render();
echo '</body></html>';
