<?php

declare(strict_types=1);

use App\Support\Rbac\PermissionCatalog;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\ViewErrorBag;

$root = dirname(__DIR__, 4);
$screen = $argv[1] ?? 'inicio';
$work = $root.'/outputs/manuales-usuario/integral/_trabajo';
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->useEnvironmentPath($work)->loadEnvironmentFrom('manual-sin-dotenv');
$app->afterBootstrapping(Illuminate\Foundation\Bootstrap\LoadConfiguration::class, function ($app) use ($work): void {
    $app['config']->set([
        'database.default' => 'sqlite',
        'database.connections' => ['sqlite' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']],
        'session.driver' => 'array', 'cache.default' => 'array', 'app.debug' => false,
        'view.compiled' => $work.'/blade', 'filesystems.disks.local.root' => $work.'/private',
    ]);
});
$app->make(Kernel::class)->bootstrap();
$request = Request::create($argv[2] ?? 'http://manual.proserge.test/inicio');
$request->setLaravelSession($app['session.store']);
$app->instance('request', $request);
$app['url']->setRequest($request);
$permissions = $request->query('demo_access') === 'consulta'
    ? PermissionCatalog::matrixFromSelections(['inicio' => ['ver'], 'faltas' => ['ver'], 'notificaciones' => ['ver']])
    : PermissionCatalog::fullAccessMatrix();
session(['user' => [
    'id' => 'cuenta-demostracion', 'name' => 'Cuenta de demostración', 'email' => 'manual@example.test',
    'rol' => 'DEMOSTRACIÓN', 'permissions' => $permissions,
]]);
view()->share('errors', new ViewErrorBag);

if ($screen === 'api-video') {
    $response = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($request);
    echo json_encode(['status' => $response->getStatusCode(),
        'body' => json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR)], JSON_THROW_ON_ERROR);
    return;
}
if ($screen === 'inicio') {
    echo app(App\Modules\Personal\Controllers\PersonalPageController::class)->home()->render();
    return;
}
if ($screen === 'login') {
    echo view('auth.login')->render();
    return;
}
if ($screen === 'perfil') {
    echo view('perfil.index', [
        'perfil' => ['id' => 'cuenta-demostracion', 'nombre' => 'Cuenta de demostración',
            'email' => 'manual@example.test', 'rol' => 'DEMOSTRACIÓN', 'estado' => 'ACTIVO'],
        'accesoGeneral' => false,
        'minasDeAcceso' => ['Mina Demostración Norte'],
        'habilitaciones' => [['mina' => 'Mina Demostración Norte', 'estado' => 'HABILITADO']],
        'evaluacionesResumen' => ['total' => 2, 'promedio' => '17.00', 'ultima' => '25/11/2026'],
    ])->render();
    return;
}
foreach (['fixture-rrhh.php', 'fixture-operaciones.php', 'fixture-gestion.php', 'fixture-complementos.php'] as $fixture) {
    if (is_file(__DIR__.'/'.$fixture)) {
        $html = require __DIR__.'/'.$fixture;
        if (is_string($html)) {
            echo $html;
            return;
        }
    }
}
throw new RuntimeException('Escenario no disponible: '.$screen);
