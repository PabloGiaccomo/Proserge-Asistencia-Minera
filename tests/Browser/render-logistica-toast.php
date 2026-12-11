<?php

use App\Modules\Epps\Services\EppService;
use App\Modules\Logistica\Services\LogisticaDashboardService;
use App\Support\Rbac\PermissionCatalog;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\ViewErrorBag;

putenv('APP_ENV=testing');
putenv('DB_DATABASE=proserge_app_test');
putenv('DB_URL=');
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (config('database.connections.mysql.database') !== 'proserge_app_test') {
    throw new RuntimeException('Only the isolated test database is permitted.');
}
$standalone = ($argv[1] ?? '') === 'standalone';
$request = Request::create('http://synthetic.local/'.($standalone ? 'epps' : 'logistica?tab=entregas'));
$request->setLaravelSession($app['session.store']);
$app->instance('request', $request);
$app['url']->setRequest($request);
session([
    'success' => 'Movimiento registrado con firma del trabajador. La evidencia esta disponible en el Kardex.',
    'user.permissions' => PermissionCatalog::fullAccessMatrix(),
]);
view()->share('errors', new ViewErrorBag);
$data = app(EppService::class)->pageData(['q' => 'NONEXISTENT-TOAST-BROWSER']);
if ($standalone) {
    echo view('epps.index', $data)->render();
} else {
    $logistics = app(LogisticaDashboardService::class)->pageData(['tab' => 'entregas']);
    $logistics['eppModule'] = $data;
    $logistics['activeTab'] = 'entregas';
    echo view('logistica.index', $logistics)->render();
}
