<?php

use App\Models\Usuario;
use App\Support\Rbac\PermissionCatalog;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\ViewErrorBag;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['database.default' => 'browser_database_disabled']);
$page = ($argv[1] ?? '1') === '2' ? 2 : 1;
$request = Request::create('http://127.0.0.1:8477/usuarios?search=operador&estado=ACTIVO&page='.$page);
$request->setLaravelSession($app['session.store']);
$app->instance('request', $request);
$app['url']->setRequest($request);
session()->put('user', ['id' => 'synthetic-actor', 'name' => 'Operador de prueba',
    'permissions' => PermissionCatalog::matrixFromSelections(['usuarios' => ['ver']])]);
view()->share('errors', new ViewErrorBag);
$users = collect(range(($page - 1) * 25 + 1, $page === 1 ? 25 : 40))->map(function ($index): Usuario {
    $user = new Usuario(['id' => sprintf('70000000-0000-4000-8000-%012d', $index),
        'email' => 'operador-'.$index.'@example.test', 'estado' => 'ACTIVO']);
    $user->setRelation('personal', null);
    $user->setRelation('rol', null);
    $user->setRelation('rolesAdicionales', collect());

    return $user;
});
$usuarios = new LengthAwarePaginator($users, 40, 25, $page, ['path' => 'http://127.0.0.1:8477/usuarios']);
$usuarios->appends(['search' => 'operador', 'estado' => 'ACTIVO']);
echo view('seguridad.usuarios.index', [
    'usuarios' => $usuarios, 'filters' => ['search' => 'operador', 'estado' => 'ACTIVO'],
    'hasEstadoColumn' => true, 'isSuperAdmin' => false, 'currentUserId' => 'synthetic-actor',
    'notificationsEnabled' => false,
])->render();
