<?php

// Servidor de captura local. Los datos se reconstruyen en memoria en cada petición.
declare(strict_types=1);

$root = dirname(__DIR__, 4);
$work = $root.'/outputs/manuales-usuario/02-perfil/_trabajo';
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if (str_starts_with($uri, '/build/')) {
    $build = realpath($root.'/public/build');
    $file = realpath($root.'/public'.$uri);
    $types = ['css' => 'text/css', 'js' => 'application/javascript', 'woff2' => 'font/woff2', 'png' => 'image/png', 'svg' => 'image/svg+xml'];
    if ($file && str_starts_with($file, $build.DIRECTORY_SEPARATOR) && is_file($file)) {
        header('Content-Type: '.($types[pathinfo($file, PATHINFO_EXTENSION)] ?? 'application/octet-stream'));
        readfile($file);
    } else {
        http_response_code(404);
    }
    return;
}

if (!in_array($uri, ['/', '/login', '/logout', '/inicio', '/perfil', '/notificaciones/poll', '/proserge-app.css', '/favicon.ico', '/img/LogoProserge.png'], true)) {
    http_response_code(404);
    return;
}

foreach (['sessions', 'views', 'cache', 'private'] as $directory) {
    if (!is_dir($work.'/'.$directory)) {
        mkdir($work.'/'.$directory, 0777, true);
    }
}

$key = getenv('MANUAL_PROSERGE_KEY');
if (!$key || PHP_SAPI !== 'cli-server') {
    throw new RuntimeException('La demostración requiere el lanzador local de Playwright.');
}
foreach (['APP_ENV' => 'production', 'APP_KEY' => $key, 'APP_URL' => 'http://127.0.0.1:8195',
    'APP_CONFIG_CACHE' => $work.'/empty-config.php', 'APP_ROUTES_CACHE' => $work.'/empty-routes.php',
    'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'DB_URL' => '', 'SESSION_DRIVER' => 'file',
    'CACHE_STORE' => 'file', 'MAIL_MAILER' => 'array', 'QUEUE_CONNECTION' => 'sync',
] as $name => $value) {
    putenv($name.'='.$value);
    $_ENV[$name] = $_SERVER[$name] = $value;
}

require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->useEnvironmentPath($work)->loadEnvironmentFrom('demostracion-sin-dotenv');

// La consulta de evaluaciones usa BINARY de MySQL. SQLite aplica la misma
// comparación byte a byte con CAST AS BLOB para las expresiones de este flujo.
class PerfilDemoSqliteConnection extends Illuminate\Database\SQLiteConnection
{
    public function select($query, $bindings = [], $useReadPdo = true)
    {
        $query = preg_replace('/\bBINARY (UPPER\([a-z_]+\)|[a-z_]+|\?)/i', 'CAST($1 AS BLOB)', $query);

        return parent::select($query, $bindings, $useReadPdo);
    }
}

Illuminate\Database\Connection::resolverFor('sqlite', fn ($pdo, $database, $prefix, $config) => new PerfilDemoSqliteConnection($pdo, $database, $prefix, $config));
$app->afterBootstrapping(Illuminate\Foundation\Bootstrap\LoadConfiguration::class, function ($app) use ($work): void {
    $app['config']->set([
        'database.default' => 'sqlite',
        'database.connections' => ['sqlite' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']],
        'session.driver' => 'file', 'session.files' => $work.'/sessions', 'session.cookie' => 'manual_proserge_02',
        'session.secure' => false, 'session.domain' => null,
        'cache.default' => 'file', 'cache.stores.file.path' => $work.'/cache',
        'view.compiled' => $work.'/views', 'app.debug' => false, 'app.timezone' => 'America/Lima',
        'filesystems.disks.local.root' => $work.'/private',
        'logging.default' => 'single', 'logging.channels.single.path' => $work.'/demo.log',
    ]);
});

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();
require __DIR__.'/datos.php';
$request = Illuminate\Http\Request::capture();
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);
