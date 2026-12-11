<?php

declare(strict_types=1);

use App\Support\Rbac\PermissionCatalog;
use Illuminate\Support\Facades\DB;

$pdo = DB::connection()->getPdo();
$pdo->exec('CREATE TABLE roles (id TEXT PRIMARY KEY, nombre TEXT, descripcion TEXT, estado TEXT, permisos TEXT);
    CREATE TABLE usuarios (id TEXT PRIMARY KEY, email TEXT, password TEXT, rol_id TEXT, personal_id TEXT, estado TEXT);
    CREATE TABLE usuario_roles (id TEXT, usuario_id TEXT, rol_id TEXT, tipo TEXT, created_at TEXT, updated_at TEXT);
    CREATE TABLE personal (id TEXT PRIMARY KEY, nombre_completo TEXT, puesto TEXT, estado TEXT);
    CREATE TABLE minas (id TEXT PRIMARY KEY, nombre TEXT, estado TEXT);
    CREATE TABLE personal_mina (id TEXT PRIMARY KEY, personal_id TEXT, mina_id TEXT, estado TEXT, estado_habilitacion TEXT, activo INTEGER);
    CREATE TABLE usuario_mina_scope (id TEXT PRIMARY KEY, usuario_id TEXT, mina_id TEXT);
    CREATE TABLE evaluacion_desempeno (id TEXT PRIMARY KEY, trabajador_id TEXT, evaluado_por_usuario_id TEXT, fecha TEXT, total INTEGER, mina_id TEXT, destino_tipo TEXT, destino_id TEXT, origen TEXT, estado_revision TEXT);
    CREATE TABLE notification_recipients (id TEXT PRIMARY KEY, usuario_id TEXT, status TEXT, notification_event_id TEXT, event_id TEXT, created_at TEXT);
    CREATE TABLE notification_events (id TEXT PRIMARY KEY);
    CREATE TABLE notification_types (id TEXT PRIMARY KEY);');

$password = password_hash('PracticaPerfil02!', PASSWORD_BCRYPT, ['cost' => 4]);
$roles = $pdo->prepare('INSERT INTO roles VALUES (?, ?, ?, ?, ?)');
$people = $pdo->prepare('INSERT INTO personal VALUES (?, ?, ?, ?)');
$accounts = $pdo->prepare('INSERT INTO usuarios VALUES (?, ?, ?, ?, ?, ?)');
$base = ['inicio' => ['ver'], 'perfil' => ['ver'], 'notificaciones' => ['ver']];
$withEvaluation = $base + ['evaluaciones' => ['ver_desempeno', 'ver_todas_evaluaciones']];
foreach ([
    ['consulta', 'CONSULTA DE DEMOSTRACIÓN', 'Andrea Demostración', $withEvaluation],
    ['vacio', 'CONSULTA SIN REGISTROS', 'Daniel Demostración', $withEvaluation],
    ['general', 'GERENTE', null, $base],
    ['sin-perfil', 'CUENTA SIN PERMISO DE PERFIL', null, ['inicio' => ['ver']]],
    ['sin-puntaje', 'CONSULTA DE PUNTAJE', 'Sofía Demostración', $withEvaluation],
] as [$id, $role, $name, $permissions]) {
    $roles->execute([$id, $role, 'Rol ficticio', 'ACTIVO', json_encode(PermissionCatalog::matrixFromSelections($permissions))]);
    if ($name) {
        $people->execute([$id, $name, 'Operario de demostración', 'CESADO']);
    }
    $accounts->execute(['demo-'.$id, $id.'@example.test', $password, $id, $name ? $id : null, 'ACTIVO']);
}

$mines = [
    ['menu', 'Mina Ejemplo Norte', 'ACTIVO', null],
    ['good', 'Mina Ejemplo Este', 'ACTIVO', 'HABILITADO'],
    ['progress', 'Mina Ejemplo Sierra', 'ACTIVO', 'EN_PROCESO'],
    ['no', 'Mina Ejemplo Valle', 'ACTIVO', 'NO_HABILITADO'],
    ['inactive', 'Mina Ejemplo Costa', 'INACTIVO', 'HABILITADO'],
    ['observed', 'Mina Ejemplo Prado', 'ACTIVO', 'OBSERVADO'],
    ['failed', 'Mina Ejemplo Río', 'ACTIVO', 'FINALIZADO_POR_DESAPROBACION'],
    ['review', 'Mina Ejemplo Sur', 'ACTIVO', 'DEMO_ESTADO_LEGADO'],
];
foreach ($mines as [$id, $label, $state, $status]) {
    $pdo->prepare('INSERT INTO minas VALUES (?, ?, ?)')->execute([$id, $label, $state]);
    if ($status) {
        $pdo->prepare('INSERT INTO personal_mina VALUES (?, ?, ?, ?, ?, 1)')->execute([$id, 'consulta', $id, $status, $status]);
    }
}
$pdo->exec("INSERT INTO usuario_mina_scope VALUES ('s1', 'demo-consulta', 'menu'), ('s2', 'demo-sin-puntaje', 'menu');
    INSERT INTO evaluacion_desempeno VALUES
    ('e1', 'consulta', 'demo-consulta', '2026-11-17', 16, 'menu', 'MINA', 'menu', 'ASISTENCIA', 'VALIDA'),
    ('e2', 'consulta', 'demo-consulta', '2026-11-21', 18, 'menu', 'MINA', 'menu', 'ASISTENCIA', 'VALIDA'),
    ('e3', 'consulta', 'demo-consulta', '2026-11-24', 20, 'no', 'MINA', 'no', 'ASISTENCIA', 'VALIDA'),
    ('e4', 'consulta', 'demo-consulta', '2026-11-25', 20, 'menu', 'MINA', 'menu', 'ASISTENCIA', 'ANULADA'),
    ('e5', 'sin-puntaje', 'demo-consulta', '2026-11-19', 99, 'menu', 'MINA', 'menu', 'ASISTENCIA', 'VALIDA');");
