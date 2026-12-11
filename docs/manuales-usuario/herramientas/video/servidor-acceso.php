<?php

declare(strict_types=1);

use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Http\Request;

$root = dirname(__DIR__, 4);
$work = getenv('PROSERGE_VIDEO_WORK');
if (! is_string($work) || ! is_dir($work) || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') {
    http_response_code(403);
    return;
}

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (! in_array($uri, ['/login', '/inicio', '/logout'], true)) {
    http_response_code(404);
    return;
}

require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->useEnvironmentPath($work)->loadEnvironmentFrom('video-sin-dotenv');

$database = $work.'/acceso.sqlite';
if (! is_file($database)) {
    $pdo = new PDO('sqlite:'.$database);
    $pdo->exec('CREATE TABLE roles (id TEXT PRIMARY KEY, nombre TEXT, estado TEXT, permisos TEXT);
        CREATE TABLE personal (id TEXT PRIMARY KEY, nombre_completo TEXT);
        CREATE TABLE usuarios (id TEXT PRIMARY KEY, email TEXT UNIQUE, password TEXT, estado TEXT, rol_id TEXT, personal_id TEXT);
        CREATE TABLE usuario_roles (id TEXT PRIMARY KEY, usuario_id TEXT, rol_id TEXT, tipo TEXT, created_at TEXT, updated_at TEXT);
        INSERT INTO personal VALUES ("persona-demo", "Cuenta de demostración");');
    $permissions = json_encode(['inicio' => ['ver' => true], 'perfil' => ['ver' => true], 'logistica' => ['ver' => true]], JSON_THROW_ON_ERROR);
    $pdo->prepare('INSERT INTO roles VALUES (?, ?, ?, ?)')->execute(['rol-demo', 'Capacitación', 'ACTIVO', $permissions]);
    $pdo->prepare('INSERT INTO usuarios VALUES (?, ?, ?, ?, ?, ?)')->execute([
        'usuario-demo', 'capacitacion@example.test', password_hash((string) getenv('PROSERGE_VIDEO_PASSWORD'), PASSWORD_BCRYPT),
        'ACTIVO', 'rol-demo', 'persona-demo',
    ]);
}

$app->afterBootstrapping(LoadConfiguration::class, static function ($app) use ($work, $database): void {
    $app['config']->set([
        'app.debug' => false,
        'database.default' => 'sqlite',
        'database.connections' => ['sqlite' => ['driver' => 'sqlite', 'database' => $database, 'prefix' => '']],
        'session.driver' => 'file',
        'session.files' => $work.'/sessions',
        'session.cookie' => 'proserge_video_demo',
        'cache.default' => 'file',
        'cache.stores.file' => ['driver' => 'file', 'path' => $work.'/cache'],
        'view.compiled' => $work.'/blade',
        'filesystems.disks.local.root' => $work.'/private',
        'logging.default' => 'null',
    ]);
});
$app->handleRequest(Request::capture());
