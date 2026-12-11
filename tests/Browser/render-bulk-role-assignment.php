<?php

use App\Models\Rol;
use App\Models\Usuario;
use App\Support\Rbac\PermissionCatalog;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\ViewErrorBag;

putenv('APP_ENV=testing');
putenv('DB_DATABASE=proserge_app_test');
putenv('DB_URL=');
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$app['request']->setLaravelSession($app['session.store']);
session()->put('user.permissions', PermissionCatalog::matrixFromSelections(['usuarios' => ['ver', 'asignar']]));
view()->share('errors', new ViewErrorBag);

$users = collect([
    new Usuario(['id' => '00000000-0000-4000-8000-000000000001', 'email' => 'qa-uno@example.test']),
    new Usuario(['id' => '00000000-0000-4000-8000-000000000002', 'email' => 'qa-dos@example.test']),
])->each(fn (Usuario $user) => $user->setRelation('personal', null));
$roles = collect([
    new Rol(['id' => '00000000-0000-4000-8000-000000000011', 'nombre' => 'Lectura QA']),
    new Rol(['id' => '00000000-0000-4000-8000-000000000012', 'nombre' => 'Exportación QA']),
]);
$result = ['agregadas' => 4, 'existentes' => 0, 'omitidos' => 0];
$render = fn (array $data): string => view('seguridad.usuarios.asignar-roles', $data)->render();

echo json_encode([
    'index' => $render(['usuarios' => new LengthAwarePaginator($users, 2, 35), 'roles' => $roles, 'search' => '']),
    'preview' => $render(['preview' => [
        'usuarios' => $users, 'roles' => $roles, 'resultado' => $result,
        'por_usuario' => $users->mapWithKeys(fn (Usuario $user) => [$user->id => $roles->pluck('id')->all()]),
        'token' => 'synthetic-revision', 'tipo' => 'cargo', 'motivo' => 'Validación QA',
    ]]),
    'result' => $render(['result' => $result]),
], JSON_THROW_ON_ERROR);
