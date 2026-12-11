<?php

use App\Modules\System\Services\CompanyAppearance;
use App\Support\Rbac\PermissionCatalog;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\ViewErrorBag;

putenv('APP_ENV=testing');
putenv('DB_DATABASE=proserge_app_test');
putenv('DB_URL=');
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$app['request']->setLaravelSession($app['session.store']);
session()->put('user.permissions', PermissionCatalog::matrixFromSelections([
    'apariencia' => ['ver', 'actualizar'], 'smtp' => ['ver', 'actualizar', 'probar'],
]));
view()->share('errors', new ViewErrorBag);

echo json_encode([
    'login' => view('auth.login')->render(),
    'settings' => view('system.appearance', ['appearance' => $app->make(CompanyAppearance::class)->current()])->render(),
    'smtp' => view('system.smtp', ['smtp' => [
        'fields' => ['host' => 'smtp.qa.test', 'scheme' => 'smtp'], 'pending' => true,
        'active' => false, 'has_draft' => true, 'has_password' => true,
    ]])->render(),
], JSON_THROW_ON_ERROR);
