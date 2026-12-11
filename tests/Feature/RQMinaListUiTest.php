<?php

namespace Tests\Feature;

use App\Support\Rbac\PermissionCatalog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Tests\TestCase;

class RQMinaListUiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_listado_rq_mina_renderiza_tarjetas_con_plan_y_transporte(): void
    {
        $roleId = $this->createRole([
            'rq_mina' => ['ver', 'editar', 'duplicar', 'enviar', 'eliminar', 'exportar'],
        ]);
        $userId = $this->createUser($roleId);
        $minaId = $this->createMina('BOROO UI');
        $this->assignMinaScope($userId, $minaId);
        $rqId = $this->createRqMina($minaId, $userId, 'BORRADOR');
        $this->addDetalle($rqId, 'Mecanico', 4, 1, 5);
        $this->addTransporte($rqId, 'Bus 40', 1);
        $this->addPlan($rqId, $userId, 2);

        $response = $this->withSession($this->sessionFor($userId))->get('/rq-mina?q=BOROO');

        $response->assertOk();
        $response->assertSee('rq-card', false);
        $response->assertSee('BOROO UI');
        $response->assertSee('Plan operativo');
        $response->assertSee('1 plan');
        $response->assertSee('Personal solicitado');
        $response->assertSee('5 persona(s)');
        $response->assertSee('Transporte');
        $response->assertSee('Bus 40');
        $response->assertSee('1 solicitud de transporte');
        $response->assertSee('2 unidades solicitadas');
        $response->assertSee('Acciones');
        $response->assertSee('Buscar: BOROO');
        $response->assertSee(route('rq-mina.show', ['id' => $rqId, 'lista' => ['q' => 'BOROO']]));
        $response->assertSee('Abrir parada');
        $response->assertSee(route('rq-mina.export', $rqId));
        $response->assertDontSee(route('rq-mina.enviar', $rqId));
        $response->assertDontSee('id="rqSendConfirm"', false);
        $response->assertDontSee('id="modalRQ"', false);

        $this->withSession($this->sessionFor($userId))
            ->get(route('rq-mina.show', ['id' => $rqId, 'lista' => ['q' => 'BOROO', 'per_page' => 20, 'otro' => 'descartar']]))
            ->assertOk()
            ->assertSee(route('rq-mina.index', ['q' => 'BOROO', 'per_page' => 20]))
            ->assertDontSee('lista%5Botro%5D');
    }

    public function test_listado_rq_mina_muestra_advertencias_y_respeta_acciones_por_permiso(): void
    {
        $roleId = $this->createRole([
            'rq_mina' => ['ver'],
        ]);
        $userId = $this->createUser($roleId);
        $minaId = $this->createMina('CERRO UI');
        $this->assignMinaScope($userId, $minaId);
        $rqId = $this->createRqMina($minaId, $userId, 'ENVIADO');
        $this->addDetalle($rqId, 'Supervisor', 1, 0, 1);

        $response = $this->withSession($this->sessionFor($userId))->get('/rq-mina');

        $response->assertOk();
        $response->assertSee('Sin plan operativo');
        $response->assertSee('Sin solicitudes de transporte');
        $response->assertSee('Pedido registrado en RR.HH.');
        $response->assertSee('Abrir parada');
        $response->assertDontSee(route('rq-mina.plan', $rqId));
        $response->assertDontSee(route('rq-mina.edit', $rqId));
        $response->assertDontSee(route('rq-mina.create', ['copy_from' => $rqId]));
        $response->assertDontSee('>Eliminar</button>', false);
        $response->assertDontSee('>Enviar</button>', false);
        $response->assertDontSee('/rq-mina/'.$rqId.'/exportar-excel');
        $this->get('/rq-mina/'.$rqId.'/exportar-excel')->assertForbidden();
    }

    public function test_exporta_una_parada_por_hojas_con_fechas_y_textos_literales(): void
    {
        $userId = $this->createUser($this->createRole(['rq_mina' => ['ver', 'exportar']]));
        $minaId = $this->createMina('MINA EXPORTACION');
        $this->assignMinaScope($userId, $minaId);
        $rqId = $this->createRqMina($minaId, $userId, 'ENVIADO');
        $this->addDetalle($rqId, '=CARGO()', 4, 1, 5);
        $this->addTransporte($rqId, 'BUS HISTORICO', 1);
        $this->addPlan($rqId, $userId, 2);
        $groupId = DB::table('rq_mina_actividad_grupos')->where('rq_mina_id', $rqId)->value('id');
        $activityId = DB::table('rq_mina_actividades')->where('grupo_id', $groupId)->value('id');
        DB::table('rq_mina_actividad_transportes')->where('grupo_id', $groupId)->update(['actividad_id' => $activityId]);
        DB::table('rq_mina_actividad_turnos')->insert([
            'id' => (string) Str::uuid(), 'actividad_id' => $activityId, 'fecha' => '2026-07-24', 'turno_a' => '04', 'turno_b' => '5', 'real' => '3', 'orden' => 1,
        ]);
        DB::table('rq_mina_planes')->where('rq_mina_id', $rqId)->update(['estado' => 'ARCHIVADO']);
        DB::table('rq_mina_actividad_grupos')->insert([
            'id' => (string) Str::uuid(), 'rq_mina_id' => $rqId, 'area_operativa' => 'ANTIGUA', 'nombre' => 'Grupo anterior', 'orden' => 2,
        ]);
        $otherRq = $this->createRqMina($this->createMina('FUERA DE ALCANCE'), $userId, 'ENVIADO');
        $this->withSession($this->sessionFor($userId));
        $this->get('/rq-mina/'.$otherRq.'/exportar-excel')->assertNotFound();
        $response = $this->get('/rq-mina/'.$rqId.'/exportar-excel?page=99')->assertOk()
            ->assertDownload('parada_mina_exportacion_seccion_ui_c2_'.substr($rqId, 0, 8).'.xlsx');
        $this->get('/rq-mina')->assertOk()->assertSee('Exportar Excel');

        $tmp = tmpfile();
        try {
            fwrite($tmp, $response->streamedContent());
            fflush($tmp);
            $book = IOFactory::createReader('Xlsx')->load(stream_get_meta_data($tmp)['uri']);
            $this->assertSame(['Resumen', 'Personal solicitado', 'Planes', 'Grupos', 'Actividades', 'Turnos', 'Transporte', 'Transporte anterior'], $book->getSheetNames());
            $summary = $book->getSheetByName('Resumen');
            $this->assertSame('MINA EXPORTACION - SECCION UI C2', $summary->getCell('B5')->getValue());
            $this->assertSame(5, $summary->getCell('B18')->getValue());
            $personnel = $book->getSheetByName('Personal solicitado');
            $this->assertSame('=CARGO()', $personnel->getCell('A5')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $personnel->getCell('A5')->getDataType());
            $this->assertSame(4, $personnel->getCell('B5')->getValue());
            $this->assertSame(5, $personnel->getCell('D5')->getValue());
            $this->assertSame('A5', $personnel->getFreezePane());
            $this->assertSame('A4:E5', $personnel->getAutoFilter()->getRange());
            $this->assertStringContainsString('Archivado', $book->getSheetByName('Planes')->getCell('H5')->getValue());
            $this->assertStringContainsString('Grupo anterior', implode(' ', $book->getSheetByName('Grupos')->rangeToArray('A6:H6')[0]));
            $shifts = $book->getSheetByName('Turnos');
            $this->assertSame('2026-07-24', Date::excelToDateTimeObject($shifts->getCell('G5')->getValue())->format('Y-m-d'));
            $this->assertSame(4, $shifts->getCell('I5')->getValue());
            $this->assertSame(3, $shifts->getCell('L5')->getValue());
            $transport = $book->getSheetByName('Transporte');
            $this->assertSame(5, $transport->getHighestDataRow());
            $this->assertSame($shifts->getCell('E5')->getValue(), $transport->getCell('E5')->getValue());
            $this->assertSame(2, $transport->getCell('M5')->getValue());
            $this->assertSame('BUS HISTORICO', $book->getSheetByName('Transporte anterior')->getCell('A5')->getValue());
            $book->disconnectWorksheets();
        } finally {
            fclose($tmp);
        }
    }

    private function createRole(array $permissions): string
    {
        $id = (string) Str::uuid();

        DB::table('roles')->insert([
            'id' => $id,
            'nombre' => 'RQ_UI_' . Str::upper(Str::random(6)),
            'permisos' => json_encode(PermissionCatalog::matrixFromSelections($permissions)),
            'estado' => 'ACTIVO',
        ]);

        return $id;
    }

    private function createUser(string $roleId): string
    {
        $id = (string) Str::uuid();

        DB::table('usuarios')->insert([
            'id' => $id,
            'email' => 'rq-ui-' . Str::lower(Str::random(8)) . '@test.local',
            'password' => bcrypt('secret123'),
            'rol_id' => $roleId,
            'personal_id' => null,
            'estado' => 'ACTIVO',
        ]);

        return $id;
    }

    private function createMina(string $name): string
    {
        $id = (string) Str::uuid();

        DB::table('minas')->insert([
            'id' => $id,
            'nombre' => $name,
            'unidad_minera' => 'UM UI',
            'estado' => 'ACTIVO',
        ]);

        return $id;
    }

    private function assignMinaScope(string $userId, string $minaId): void
    {
        DB::table('usuario_mina_scope')->insert([
            'id' => (string) Str::uuid(),
            'usuario_id' => $userId,
            'mina_id' => $minaId,
        ]);
    }

    private function createRqMina(string $minaId, string $userId, string $estado): string
    {
        $id = (string) Str::uuid();

        DB::table('rq_mina')->insert([
            'id' => $id,
            'mina_id' => $minaId,
            'destino_tipo' => 'MINA',
            'destino_id' => $minaId,
            'destino_nombre' => DB::table('minas')->where('id', $minaId)->value('nombre'),
            'area' => 'SECCION UI C2',
            'fecha_inicio' => '2026-07-23',
            'fecha_fin' => '2026-08-23',
            'observaciones' => 'Registro UI',
            'estado' => $estado,
            'created_by_usuario_id' => $userId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    private function addDetalle(string $rqId, string $puesto, int $cantidad, int $backup, int $total): void
    {
        DB::table('rq_mina_detalle')->insert([
            'id' => (string) Str::uuid(),
            'rq_mina_id' => $rqId,
            'puesto' => $puesto,
            'cantidad' => $cantidad,
            'cantidad_backup' => $backup,
            'cantidad_total' => $total,
            'cantidad_atendida' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function addTransporte(string $rqId, string $transporte, int $cantidad): void
    {
        DB::table('rq_mina_transporte_detalle')->insert([
            'id' => (string) Str::uuid(),
            'rq_mina_id' => $rqId,
            'transporte' => $transporte,
            'cantidad' => $cantidad,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function addPlan(string $rqId, string $userId, int $transportUnits): void
    {
        $planId = (string) Str::uuid();
        $groupId = (string) Str::uuid();
        $activityId = (string) Str::uuid();

        DB::table('rq_mina_planes')->insert([
            'id' => $planId,
            'rq_mina_id' => $rqId,
            'codigo' => 'PLAN-001',
            'nombre' => 'Plan UI',
            'version' => 1,
            'fecha_inicio' => '2026-07-23',
            'fecha_fin' => '2026-08-23',
            'semana_referencia' => 'Semana UI',
            'estado' => 'VIGENTE',
            'created_by_usuario_id' => $userId,
            'updated_by_usuario_id' => $userId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('rq_mina_actividad_grupos')->insert([
            'id' => $groupId,
            'rq_mina_id' => $rqId,
            'rq_mina_plan_id' => $planId,
            'area_operativa' => 'C2',
            'modulo' => 'UI',
            'nombre' => 'Grupo UI',
            'orden' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('rq_mina_actividades')->insert([
            'id' => $activityId,
            'grupo_id' => $groupId,
            'sait' => 'SAIT UI',
            'sector' => 'Sector UI',
            'area' => 'Area UI',
            'ait_trabajo' => 'Trabajo UI',
            'orden' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('rq_mina_actividad_transportes')->insert([
            'id' => (string) Str::uuid(),
            'grupo_id' => $groupId,
            'rq_mina_plan_id' => $planId,
            'unidad_carga' => 'Bus',
            'tipo_transporte' => 'PERSONAL',
            'cantidad_unidades_requeridas' => $transportUnits,
            'orden' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function sessionFor(string $userId): array
    {
        $permissions = DB::table('roles')
            ->join('usuarios', 'usuarios.rol_id', '=', 'roles.id')
            ->where('usuarios.id', $userId)
            ->value('roles.permisos');

        return [
            'auth_token' => 'test-token-' . $userId,
            'user_id' => $userId,
            'user' => [
                'id' => $userId,
                'email' => 'rq-ui@test.local',
                'permissions' => json_decode((string) $permissions, true) ?: PermissionCatalog::emptyMatrix(),
            ],
        ];
    }
}
