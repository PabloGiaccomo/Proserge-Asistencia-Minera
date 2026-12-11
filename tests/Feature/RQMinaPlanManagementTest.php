<?php

namespace Tests\Feature;

use App\Models\RQMina;
use App\Models\Rol;
use App\Models\RQMinaActividadTransporte;
use App\Models\RQMinaPlan;
use App\Models\Usuario;
use App\Modules\RQMina\Services\RQMinaPlanService;
use App\Modules\RQMina\Services\RQMinaService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

class RQMinaPlanManagementTest extends TestCase
{
    use DatabaseTransactions;

    private string $adminRoleId;

    private string $plannerRoleId;

    private string $readOnlyRoleId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('proserge_app_test', DB::connection()->getDatabaseName());

        $admin = Rol::firstOrCreate(['nombre' => 'ADMIN'], ['id' => (string) Str::uuid()]);
        $admin->update(['estado' => 'ACTIVO', 'permisos' => []]);
        $this->adminRoleId = (string) $admin->id;
        $this->plannerRoleId = (string) Str::uuid();
        $this->readOnlyRoleId = (string) Str::uuid();

        DB::table('roles')->insert([
            [
                'id' => $this->plannerRoleId,
                'nombre' => 'PLANNER_RQ_PLAN_'.Str::random(8),
                'permisos' => json_encode(['rq_mina.read', 'rq_mina.write']),
                'estado' => 'ACTIVO',
            ],
            [
                'id' => $this->readOnlyRoleId,
                'nombre' => 'LECTOR_RQ_'.Str::random(8),
                'permisos' => json_encode(['rq_mina.read']),
                'estado' => 'ACTIVO',
            ],
        ]);
    }

    public function test_codigos_son_correlativos_por_parada_y_respetan_rango(): void
    {
        $minaId = $this->createMina();
        $usuarioId = $this->createUsuario($this->plannerRoleId);
        $rqA = $this->createRQMina($minaId, $usuarioId, '2026-04-01', '2026-04-30');
        $rqB = $this->createRQMina($minaId, $usuarioId, '2026-05-01', '2026-05-31');
        $service = app(RQMinaPlanService::class);

        $defaultA = $service->ensureDefaultPlan($rqA);
        $defaultB = $service->ensureDefaultPlan($rqB);
        $planA2 = $service->createPlan($rqA, [
            'nombre' => 'Plan dos A',
            'fecha_inicio' => '2026-04-10',
            'fecha_fin' => '2026-04-15',
            'estado' => RQMinaPlan::ESTADO_VIGENTE,
        ]);
        $planA3 = $service->createPlan($rqA, [
            'nombre' => 'Plan tres A',
            'fecha_inicio' => '2026-04-16',
            'fecha_fin' => '2026-04-20',
        ]);
        $planB2 = $service->createPlan($rqB, [
            'nombre' => 'Plan dos B',
            'fecha_inicio' => '2026-05-10',
            'fecha_fin' => '2026-05-15',
        ]);

        $this->assertSame('PLAN-001', $defaultA->codigo);
        $this->assertSame('PLAN-001', $defaultB->codigo);
        $this->assertSame('PLAN-002', $planA2->codigo);
        $this->assertSame('PLAN-003', $planA3->codigo);
        $this->assertSame('PLAN-002', $planB2->codigo);
        $this->assertSame('VIGENTE', $planA2->estado);
        $this->assertStringContainsString('Semana', $planA2->semana_referencia);

        $this->expectException(InvalidArgumentException::class);
        $service->createPlan($rqA, [
            'nombre' => 'Fuera de rango',
            'fecha_inicio' => '2026-03-31',
            'fecha_fin' => '2026-04-02',
        ]);
    }

    public function test_edita_plan_y_bloquea_archivado(): void
    {
        $minaId = $this->createMina();
        $usuarioId = $this->createUsuario($this->plannerRoleId);
        $rq = $this->createRQMina($minaId, $usuarioId, '2026-04-01', '2026-04-30');
        $service = app(RQMinaPlanService::class);
        $plan = $service->createPlan($rq, [
            'nombre' => 'Plan editable',
            'fecha_inicio' => '2026-04-05',
            'fecha_fin' => '2026-04-15',
        ]);

        $updated = $service->updatePlan($rq, $plan, [
            'nombre' => 'Plan actualizado',
            'fecha_inicio' => '2026-04-06',
            'fecha_fin' => '2026-04-16',
            'semana_referencia' => 'Semana operativa 15',
            'estado' => RQMinaPlan::ESTADO_VIGENTE,
            'observaciones' => 'Ajuste aprobado',
        ]);

        $this->assertSame('Plan actualizado', $updated->nombre);
        $this->assertSame('2026-04-06', $updated->fecha_inicio->toDateString());
        $this->assertSame('2026-04-16', $updated->fecha_fin->toDateString());
        $this->assertSame('Semana operativa 15', $updated->semana_referencia);
        $this->assertSame(RQMinaPlan::ESTADO_VIGENTE, $updated->estado);
        $this->assertSame('Ajuste aprobado', $updated->observaciones);

        $service->ensureDefaultPlan($rq);
        $archived = $service->archivePlan($rq, $updated);

        $this->expectException(InvalidArgumentException::class);
        $service->updatePlan($rq, $archived, [
            'nombre' => 'No debe editar',
            'fecha_inicio' => '2026-04-06',
            'fecha_fin' => '2026-04-16',
            'estado' => RQMinaPlan::ESTADO_BORRADOR,
        ]);
    }

    public function test_no_reduce_rango_si_existen_turnos_o_transportes_fuera(): void
    {
        $minaId = $this->createMina();
        $usuarioId = $this->createUsuario($this->plannerRoleId);
        $rq = $this->createRQMina($minaId, $usuarioId, '2026-04-01', '2026-04-30');
        $service = app(RQMinaPlanService::class);
        $plan = $service->ensureDefaultPlan($rq);
        $this->createPlanStructure((string) $rq->id, (string) $plan->id, '2026-04-05', '2026-04-20');

        try {
            $service->updatePlan($rq, $plan, [
                'nombre' => $plan->nombre,
                'fecha_inicio' => '2026-04-06',
                'fecha_fin' => '2026-04-19',
                'estado' => RQMinaPlan::ESTADO_BORRADOR,
            ]);
            $this->fail('El plan no debio permitir reducir fechas con registros fuera.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('turnos fuera', $exception->getMessage());
            $this->assertStringContainsString('transportes fuera', $exception->getMessage());
        }
    }

    public function test_seleccion_query_muestra_legacy_solo_en_plan_inicial(): void
    {
        $minaId = $this->createMina();
        $usuarioId = $this->createUsuario($this->plannerRoleId);
        $this->assignMinaScope($usuarioId, $minaId);
        $rq = $this->createRQMina($minaId, $usuarioId, '2026-04-01', '2026-04-30');
        $service = app(RQMinaPlanService::class);
        $planUno = $service->ensureDefaultPlan($rq);
        $planDos = $service->createPlan($rq, [
            'nombre' => 'Plan dos visible',
            'fecha_inicio' => '2026-04-10',
            'fecha_fin' => '2026-04-20',
        ]);

        DB::table('rq_mina_actividad_grupos')->insert([
            [
                'id' => (string) Str::uuid(),
                'rq_mina_id' => (string) $rq->id,
                'rq_mina_plan_id' => null,
                'nombre' => 'Grupo legacy inicial',
                'orden' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => (string) Str::uuid(),
                'rq_mina_id' => (string) $rq->id,
                'rq_mina_plan_id' => (string) $planDos->id,
                'nombre' => 'Grupo exclusivo plan dos',
                'orden' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $session = $this->sessionFor($usuarioId);

        $this->withSession($session)
            ->get('/rq-mina/' . $rq->id . '/plan?plan_id=' . $planUno->id)
            ->assertOk()
            ->assertSee('Grupo legacy inicial')
            ->assertDontSee('Grupo exclusivo plan dos');

        $this->withSession($session)
            ->get('/rq-mina/' . $rq->id . '/plan?plan_id=' . $planDos->id)
            ->assertOk()
            ->assertViewHas('item', fn (array $item): bool => $item['semana_plan'] === 'Semanas 15-17 / 2026')
            ->assertSee('Grupo exclusivo plan dos')
            ->assertDontSee('Grupo legacy inicial');
    }

    public function test_guardar_plan_dos_no_elimina_plan_uno_y_payload_legacy_opera_plan_inicial(): void
    {
        $minaId = $this->createMina();
        $usuarioId = $this->createUsuario($this->plannerRoleId);
        $this->assignMinaScope($usuarioId, $minaId);
        $usuario = Usuario::query()->with('rol')->findOrFail($usuarioId);
        $rq = $this->createRQMina($minaId, $usuarioId, '2026-04-01', '2026-04-30');
        $planService = app(RQMinaPlanService::class);
        $rqService = app(RQMinaService::class);
        $planUno = $planService->ensureDefaultPlan($rq, $usuario);
        $planDos = $planService->createPlan($rq, [
            'nombre' => 'Plan dos',
            'fecha_inicio' => '2026-04-10',
            'fecha_fin' => '2026-04-20',
        ], $usuario);
        $grupoPlanUno = (string) Str::uuid();
        // La sustitucion legacy de esta prueba usa un grupo sin atencion ni ejecucion.
        DB::table('rq_mina_actividad_grupos')->insert([
            'id' => $grupoPlanUno, 'rq_mina_id' => $rq->id, 'rq_mina_plan_id' => $planUno->id,
            'nombre' => 'Grupo inicial pendiente', 'orden' => 1,
        ]);

        $updatedRq = $rqService->updatePlanOperativo($usuario, $rq, [
            ['nombre' => 'Grupo nuevo plan dos', 'actividades' => [['sait' => 'SAIT-PLAN2']]],
        ], null, (string) $planDos->id);

        $this->assertNotNull($updatedRq);
        $this->assertDatabaseHas('rq_mina_actividad_grupos', [
            'id' => $grupoPlanUno,
            'rq_mina_plan_id' => (string) $planUno->id,
        ]);
        $this->assertDatabaseHas('rq_mina_actividad_grupos', [
            'rq_mina_plan_id' => (string) $planDos->id,
            'nombre' => 'Grupo nuevo plan dos',
        ]);

        $rqService->updatePlanOperativo($usuario, $rq->fresh(), [
            ['nombre' => 'Grupo legacy reemplaza inicial', 'actividades' => [['sait' => 'SAIT-LEGACY']]],
        ]);

        $this->assertDatabaseHas('rq_mina_actividad_grupos', [
            'rq_mina_plan_id' => (string) $planUno->id,
            'nombre' => 'Grupo legacy reemplaza inicial',
        ]);
        $this->assertDatabaseHas('rq_mina_actividad_grupos', [
            'rq_mina_plan_id' => (string) $planDos->id,
            'nombre' => 'Grupo nuevo plan dos',
        ]);
    }

    public function test_guardar_plan_conserva_la_atencion_logistica_registrada(): void
    {
        $minaId = $this->createMina();
        $usuarioId = $this->createUsuario($this->plannerRoleId);
        $this->assignMinaScope($usuarioId, $minaId);
        $usuario = Usuario::query()->with('rol')->findOrFail($usuarioId);
        $rq = $this->createRQMina($minaId, $usuarioId, '2026-04-01', '2026-04-30');
        $planService = app(RQMinaPlanService::class);
        $rqService = app(RQMinaService::class);
        $plan = $planService->ensureDefaultPlan($rq, $usuario);
        $estructura = $this->createPlanStructure((string) $rq->id, (string) $plan->id, '2026-04-05', '2026-04-07');

        // RQ Mina reenvia el plan sin los datos que administra Logistica.
        $actualizado = $rqService->updatePlanOperativo($usuario, $rq->fresh(), [
            [
                'nombre' => 'Grupo operativo',
                'area_operativa' => 'C1',
                'modulo' => 'MOLIENDA',
                'actividades' => [['sait' => 'SAIT-100']],
                'transportes' => [[
                    'alcance' => 'SAIT-100',
                    'unidad_carga' => 'Grua 80T',
                    'unidades_transporte' => 'Van 15, minibus 35',
                    'tipo_transporte' => 'CARGA',
                    'turno' => 'B',
                    'cantidad_unidades_requeridas' => 2,
                    'capacidad_requerida' => 12,
                    'fecha_inicio' => '2026-04-05',
                    'fecha_fin' => '2026-04-07',
                ]],
            ],
        ], null, (string) $plan->id);

        $this->assertNotNull($actualizado);

        $grupoNuevo = DB::table('rq_mina_actividad_grupos')->where('rq_mina_plan_id', (string) $plan->id)->first();
        $transporte = DB::table('rq_mina_actividad_transportes')->where('grupo_id', $grupoNuevo->id)->first();

        // Datos de Logistica conservados
        $this->assertSame(RQMinaActividadTransporte::ESTADO_ASIGNADO, $transporte->estado_logistico);
        $this->assertSame('ABC-123', $transporte->placas_asignadas);
        $this->assertSame('ALQUILADO', $transporte->origen);
        $this->assertSame('Cambio validado', $transporte->comentario_cambio);
        $this->assertSame('Incidencia fuente', $transporte->incidencia_operativa);
        $this->assertSame(RQMinaActividadTransporte::RECEPCION_RECIBIDO, $transporte->recepcion_estado);
        $this->assertSame('Retorno conforme', $transporte->recepcion_observacion);
        $this->assertSame('2026-04-30', (string) $transporte->recepcion_fecha);

        // Estructura nueva enviada por RQ Mina
        $this->assertSame('CARGA', $transporte->tipo_transporte);
        $this->assertSame('B', $transporte->turno);
        $this->assertSame(2, (int) $transporte->cantidad_unidades_requeridas);
        $this->assertSame(12, (int) $transporte->capacidad_requerida);

        if (Schema::hasColumn('rq_mina_actividad_transportes', 'documentos')) {
            $documents = RQMinaActividadTransporte::findOrFail($transporte->id)->documentos;
            $this->assertIsArray($documents);
            $this->assertSame('logistica/transportes/'.$estructura['transporte_id'].'/archivo.pdf', $documents[0]['path']);
            $this->assertSame('Documento de ensayo', $documents[0]['nombre']);
        }
    }

    public function test_guardar_plan_preserva_documentos_tras_repetir_guardado_sin_ids(): void
    {
        $this->assertTrue(Schema::hasColumn('rq_mina_actividad_transportes', 'documentos'));
        $mine = $this->createMina();
        $userId = $this->createUsuario($this->plannerRoleId);
        $this->assignMinaScope($userId, $mine);
        $user = Usuario::findOrFail($userId);
        $rq = $this->createRQMina($mine, $userId, '2026-04-01', '2026-04-30');
        $plan = app(RQMinaPlanService::class)->ensureDefaultPlan($rq, $user);
        $source = $this->createPlanStructure((string) $rq->id, (string) $plan->id, '2026-04-05', '2026-04-07');
        $expected = RQMinaActividadTransporte::findOrFail($source['transporte_id'])->documentos;
        $this->createTransportEvent((string) $rq->id, $source['transporte_id'], $userId);
        $payload = [['nombre' => 'Grupo operativo', 'actividades' => [['sait' => 'SAIT-100']],
            'transportes' => [['alcance' => 'SAIT-100', 'unidad_carga' => 'Grua 80T']]]];

        for ($attempt = 0; $attempt < 2; $attempt++) {
            app(RQMinaService::class)->updatePlanOperativo($user, $rq->fresh(), $payload, null, (string) $plan->id);
            $transport = RQMinaActividadTransporte::where('rq_mina_plan_id', $plan->id)->firstOrFail();
            $this->assertSame($expected, $transport->documentos);
            $this->assertSame($source['transporte_id'], $transport->id);
            $this->assertDatabaseHas('rq_mina_actividad_transporte_eventos', ['transporte_id' => $source['transporte_id']]);
        }
    }

    public function test_guardar_plan_recupera_documentos_historicos_codificados_dos_veces(): void
    {
        $this->assertTrue(Schema::hasColumn('rq_mina_actividad_transportes', 'documentos'));
        $mine = $this->createMina();
        $userId = $this->createUsuario($this->plannerRoleId);
        $this->assignMinaScope($userId, $mine);
        $user = Usuario::findOrFail($userId);
        $rq = $this->createRQMina($mine, $userId, '2026-04-01', '2026-04-30');
        $plan = app(RQMinaPlanService::class)->ensureDefaultPlan($rq, $user);
        $source = $this->createPlanStructure((string) $rq->id, (string) $plan->id, '2026-04-05', '2026-04-07');
        $expected = RQMinaActividadTransporte::findOrFail($source['transporte_id'])->documentos;
        DB::table('rq_mina_actividad_transportes')->where('id', $source['transporte_id'])
            ->update(['documentos' => json_encode(json_encode($expected))]);

        app(RQMinaService::class)->updatePlanOperativo($user, $rq->fresh(), [
            ['nombre' => 'Grupo operativo', 'actividades' => [['sait' => 'SAIT-100']],
                'transportes' => [['alcance' => 'SAIT-100', 'unidad_carga' => 'Grua 80T']]],
        ], null, (string) $plan->id);

        $transport = RQMinaActividadTransporte::where('rq_mina_plan_id', $plan->id)->firstOrFail();
        $this->assertSame($expected, $transport->documentos);
    }

    public function test_guardar_plan_con_ids_reutiliza_las_filas_y_conserva_el_historial(): void
    {
        $minaId = $this->createMina();
        $usuarioId = $this->createUsuario($this->plannerRoleId);
        $this->assignMinaScope($usuarioId, $minaId);
        $usuario = Usuario::query()->with('rol')->findOrFail($usuarioId);
        $rq = $this->createRQMina($minaId, $usuarioId, '2026-04-01', '2026-04-30');
        $planService = app(RQMinaPlanService::class);
        $rqService = app(RQMinaService::class);
        $plan = $planService->ensureDefaultPlan($rq, $usuario);
        $estructura = $this->createPlanStructure((string) $rq->id, (string) $plan->id, '2026-04-05', '2026-04-07');
        $this->createTransportEvent((string) $rq->id, $estructura['transporte_id'], $usuarioId);

        // El editor ya devuelve el id de cada fila: guardar no debe recrear el
        // requerimiento, para no perder el historial ni la carpeta de documentos.
        $rqService->updatePlanOperativo($usuario, $rq->fresh(), [
            [
                'id' => $estructura['grupo_id'],
                'nombre' => 'Grupo operativo',
                'area_operativa' => 'C1',
                'modulo' => 'MOLIENDA',
                'actividades' => [[
                    'id' => $estructura['actividad_id'],
                    'client_key' => $estructura['actividad_id'],
                    'sait' => 'SAIT-100',
                ]],
                'transportes' => [[
                    'id' => $estructura['transporte_id'],
                    'actividad_key' => $estructura['actividad_id'],
                    'alcance' => 'SAIT-100',
                    'unidad_carga' => 'Grua 80T',
                    'unidades_transporte' => 'Van 15',
                ]],
            ],
        ], null, (string) $plan->id);

        $this->assertSame($estructura['grupo_id'], (string) DB::table('rq_mina_actividad_grupos')
            ->where('rq_mina_plan_id', (string) $plan->id)->value('id'));
        $this->assertSame($estructura['actividad_id'], (string) DB::table('rq_mina_actividades')
            ->where('grupo_id', $estructura['grupo_id'])->value('id'));
        $this->assertSame([$estructura['transporte_id']], DB::table('rq_mina_actividad_transportes')
            ->where('grupo_id', $estructura['grupo_id'])->pluck('id')->all());

        $transporte = RQMinaActividadTransporte::query()->findOrFail($estructura['transporte_id']);
        $this->assertSame('ABC-123', $transporte->placas_asignadas);
        $this->assertSame(RQMinaActividadTransporte::ESTADO_ASIGNADO, $transporte->estado_logistico);

        if (Schema::hasTable('rq_mina_actividad_transporte_eventos')) {
            $this->assertSame(1, DB::table('rq_mina_actividad_transporte_eventos')
                ->where('transporte_id', $estructura['transporte_id'])->count());
        }
    }

    public function test_duplicar_copia_estructura_desplaza_fechas_y_limpia_ejecucion(): void
    {
        $minaId = $this->createMina();
        $usuarioId = $this->createUsuario($this->plannerRoleId);
        $rq = $this->createRQMina($minaId, $usuarioId, '2026-04-01', '2026-05-31');
        $service = app(RQMinaPlanService::class);
        $source = $service->ensureDefaultPlan($rq);
        $sourceIds = $this->createPlanStructure((string) $rq->id, (string) $source->id, '2026-04-05', '2026-04-07');
        $this->createTransportEvent((string) $rq->id, $sourceIds['transporte_id'], $usuarioId);

        $duplicate = $service->duplicatePlan($rq, $source, [
            'nombre' => 'Plan duplicado',
            'fecha_inicio' => '2026-04-12',
            'fecha_fin' => '2026-04-18',
            'observaciones' => 'Copia limpia',
        ]);

        $newGroup = DB::table('rq_mina_actividad_grupos')->where('rq_mina_plan_id', $duplicate->id)->first();
        $newActivity = DB::table('rq_mina_actividades')->where('grupo_id', $newGroup->id)->first();
        $newTurno = DB::table('rq_mina_actividad_turnos')->where('actividad_id', $newActivity->id)->first();
        $newTransport = DB::table('rq_mina_actividad_transportes')->where('grupo_id', $newGroup->id)->first();

        $this->assertSame('PLAN-002', $duplicate->codigo);
        $this->assertSame('2026-04-16', (string) $newTurno->fecha);
        $this->assertSame('4', (string) $newTurno->turno_a);
        $this->assertNull($newTurno->real_turno_a);
        $this->assertNull($newTurno->real_turno_b);
        $this->assertNull($newTurno->real);
        $this->assertSame('2026-04-16', (string) $newTransport->fecha_inicio);
        $this->assertSame('2026-04-18', (string) $newTransport->fecha_fin);
        $this->assertSame(3, (int) $newTransport->dias_uso);
        $this->assertNull($newTransport->placas_asignadas);
        $this->assertSame(RQMinaActividadTransporte::ESTADO_REQUERIDO, $newTransport->estado_logistico);
        $this->assertNull($newTransport->comentario_cambio);
        $this->assertNull($newTransport->incidencia_operativa);
        $this->assertNull($newTransport->recepcion_fecha);
        $this->assertSame(RQMinaActividadTransporte::RECEPCION_PENDIENTE, $newTransport->recepcion_estado);
        $this->assertNull($newTransport->recepcion_observacion);

        if (Schema::hasTable('rq_mina_actividad_transporte_eventos')) {
            $this->assertDatabaseMissing('rq_mina_actividad_transporte_eventos', [
                'transporte_id' => $newTransport->id,
            ]);
        }
    }

    public function test_duplicacion_insuficiente_hace_rollback(): void
    {
        $minaId = $this->createMina();
        $usuarioId = $this->createUsuario($this->plannerRoleId);
        $rq = $this->createRQMina($minaId, $usuarioId, '2026-04-01', '2026-05-31');
        $service = app(RQMinaPlanService::class);
        $source = $service->ensureDefaultPlan($rq);
        $this->createPlanStructure((string) $rq->id, (string) $source->id, '2026-04-05', '2026-04-07');
        $before = DB::table('rq_mina_planes')->where('rq_mina_id', $rq->id)->count();

        try {
            $service->duplicatePlan($rq, $source, [
                'nombre' => 'Plan incompleto',
                'fecha_inicio' => '2026-04-12',
                'fecha_fin' => '2026-04-13',
            ]);
            $this->fail('La duplicacion debio rechazarse por rango insuficiente.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('no contiene toda la estructura', $exception->getMessage());
        }

        $this->assertSame($before, DB::table('rq_mina_planes')->where('rq_mina_id', $rq->id)->count());
        $this->assertDatabaseMissing('rq_mina_planes', [
            'rq_mina_id' => (string) $rq->id,
            'nombre' => 'Plan incompleto',
        ]);
    }

    public function test_reglas_de_archivo_y_permisos_web(): void
    {
        $minaId = $this->createMina();
        $usuarioId = $this->createUsuario($this->plannerRoleId);
        $this->assignMinaScope($usuarioId, $minaId);
        $rq = $this->createRQMina($minaId, $usuarioId, '2026-04-01', '2026-04-30');
        $service = app(RQMinaPlanService::class);
        $default = $service->ensureDefaultPlan($rq);

        try {
            $service->archivePlan($rq, $default);
            $this->fail('No debio archivarse el unico plan activo.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('al menos un plan', $exception->getMessage());
        }

        DB::table('rq_mina_actividad_grupos')->insert([
            'id' => (string) Str::uuid(),
            'rq_mina_id' => (string) $rq->id,
            'rq_mina_plan_id' => null,
            'nombre' => 'Grupo legacy',
            'orden' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $planDos = $service->createPlan($rq, [
            'nombre' => 'Plan dos',
            'fecha_inicio' => '2026-04-10',
            'fecha_fin' => '2026-04-15',
        ]);

        try {
            $service->archivePlan($rq, $default);
            $this->fail('PLAN-001 no debio archivarse con grupos legacy.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('grupos historicos', $exception->getMessage());
        }

        $archived = $service->archivePlan($rq, $planDos);
        $this->withSession($this->sessionFor($usuarioId))
            ->get('/rq-mina/' . $rq->id . '/plan?plan_id=' . $archived->id)
            ->assertOk()
            ->assertSee('Este plan está archivado')
            ->assertDontSee('>Guardar plan operativo</button>', false);

        $readOnlyUserId = $this->createUsuario($this->readOnlyRoleId);
        $this->assignMinaScope($readOnlyUserId, $minaId);
        $this->withSession($this->sessionFor($readOnlyUserId))
            ->postJson('/rq-mina/' . $rq->id . '/planes', [
                'nombre' => 'Sin permiso',
                'fecha_inicio' => '2026-04-20',
                'fecha_fin' => '2026-04-21',
            ])
            ->assertStatus(403);

        $noScopeUserId = $this->createUsuario($this->plannerRoleId);
        $this->withSession($this->sessionFor($noScopeUserId))
            ->postJson('/rq-mina/' . $rq->id . '/planes', [
                'nombre' => 'Sin scope',
                'fecha_inicio' => '2026-04-20',
                'fecha_fin' => '2026-04-21',
            ])
            ->assertStatus(404);
    }

    public function test_guardar_plan_con_cargos_inicia_rrhh_una_sola_vez(): void
    {
        $minaId = $this->createMina();
        $usuarioId = $this->createUsuario($this->adminRoleId);
        $rq = $this->createRQMina($minaId, $usuarioId, '2026-04-01', '2026-04-30');
        $plan = app(RQMinaPlanService::class)->ensureDefaultPlan($rq);
        $url = route('rq-mina.plan.update', $rq->id);
        $payload = [
            'plan_id' => $plan->id,
            'plan_editor_submission' => '1',
            'plan_editor_complete' => '1',
            'detalle' => [['puesto' => 'Operador de prueba', 'cantidad' => 3]],
        ];

        $this->withSession($this->sessionFor($usuarioId))->put($url, $payload)
            ->assertRedirect(route('rq-mina.plan', ['id' => $rq->id, 'plan_id' => $plan->id]))
            ->assertSessionHas('success', 'Plan guardado. El pedido de personal está registrado en RQ Proserge.');
        $this->assertSame('ENVIADO', $rq->fresh()->estado);
        $this->assertDatabaseHas('rq_proserge', ['rq_mina_id' => $rq->id, 'estado' => 'PENDIENTE']);

        $this->put($url, $payload)->assertRedirect();
        $this->assertSame(1, $rq->rqProserge()->count());
    }

    public function test_envio_compacto_recupera_un_conflicto_y_guarda_los_turnos_en_su_fecha(): void
    {
        $minaId = $this->createMina();
        $usuarioId = $this->createUsuario($this->adminRoleId);
        $rq = $this->createRQMina($minaId, $usuarioId, '2026-11-07', '2026-11-16');
        $plan = app(RQMinaPlanService::class)->ensureDefaultPlan($rq);
        $programa = [[
            'nombre' => 'Frente de prueba',
            'actividades' => [[
                'sait' => 'SAIT de prueba',
                'turnos' => [
                    ['fecha' => '2026-11-09', 'dia_label' => 'Lun', 'turno_a' => '8'],
                    ['fecha' => '2026-11-16', 'dia_label' => 'Lun', 'turno_a' => '0', 'turno_b' => '5'],
                ],
            ]],
            'transportes' => [],
        ]];
        $payload = [
            'rq_mina_id' => $rq->id,
            'plan_id' => $plan->id,
            'plan_editor_submission' => '1',
            'plan_editor_complete' => 'json',
            'plan_operativo_json' => json_encode($programa, JSON_THROW_ON_ERROR),
            'plan_revision' => 'revision-anterior',
        ];
        $url = route('rq-mina.plan.update', $rq->id);
        $this->withSession($this->sessionFor($usuarioId))->put($url, $payload)->assertRedirect()
            ->assertSessionHasInput('plan_operativo', $programa)
            ->assertSessionHasInput('plan_editor_complete', '1')
            ->assertSessionHasInput('plan_revision', 'revision-anterior');
        $this->assertSame(0, $plan->grupos()->count());

        $payload['plan_revision'] = app(RQMinaService::class)->revisionPlan($rq->fresh(), $plan->id);
        $this->put($url, $payload)->assertRedirect()->assertSessionHas('success');
        $turnos = $plan->grupos()->sole()->actividades()->sole()->turnos()->get();
        $this->assertSame([
            ['2026-11-09', '8', null], ['2026-11-16', '0', '5'],
        ], $turnos->map(fn ($turno) => [$turno->fecha->toDateString(), $turno->turno_a, $turno->turno_b])->all());
    }

    public function test_envio_compacto_invalido_conserva_el_programa_guardado(): void
    {
        $minaId = $this->createMina();
        $usuarioId = $this->createUsuario($this->adminRoleId);
        $rq = $this->createRQMina($minaId, $usuarioId, '2026-04-01', '2026-04-30');
        $plan = app(RQMinaPlanService::class)->ensureDefaultPlan($rq);
        $this->createPlanStructure($rq->id, $plan->id, '2026-04-10', '2026-04-12');
        $this->withSession($this->sessionFor($usuarioId));

        foreach (['', '[{', '{}', '[1]', '[{}]', '[{"actividades":"incompleto","transportes":[]}]',
            '[{"actividades":[{"turnos":[null]}],"transportes":[]}]',
        ] as $programa) {
            $this->put(route('rq-mina.plan.update', $rq->id), [
                'plan_id' => $plan->id,
                'plan_editor_submission' => '1',
                'plan_editor_complete' => 'json',
                'plan_operativo_json' => $programa,
            ])->assertRedirect()->assertSessionHas('error', 'No se pudo leer el programa del plan. Vuelve a guardar.');
            $this->assertSame('Grupo operativo', $plan->grupos()->sole()->nombre);
        }
    }

    public function test_guarda_ot_en_su_columna_y_rechaza_una_ot_sin_referencia(): void
    {
        $usuarioId = $this->createUsuario($this->adminRoleId);
        $rq = $this->createRQMina($this->createMina(), $usuarioId, '2026-04-01', '2026-04-30');
        $plan = app(RQMinaPlanService::class)->ensureDefaultPlan($rq);
        $estructura = $this->createPlanStructure($rq->id, $plan->id, '2026-04-10', '2026-04-12');
        $url = route('rq-mina.plan.update', $rq->id);
        $actividad = ['id' => $estructura['actividad_id'], 'sait' => 'SAIT-100', 'tipo_trabajo' => 'OT', 'turnos' => []];
        $payload = [
            'plan_id' => $plan->id,
            'plan_editor_submission' => '1',
            'plan_editor_complete' => 'json',
        ];
        $save = function (array $row) use ($url, $payload, $estructura) {
            return $this->put($url, $payload + ['plan_operativo_json' => json_encode([[
                'id' => $estructura['grupo_id'],
                'nombre' => 'Grupo operativo',
                'actividades' => [$row],
                'transportes' => [[
                    'id' => $estructura['transporte_id'],
                    'actividad_key' => $estructura['actividad_id'],
                    'alcance' => 'SAIT-100',
                    'unidad_carga' => 'Grua 80T',
                ]],
            ]], JSON_THROW_ON_ERROR)]);
        };

        $this->withSession($this->sessionFor($usuarioId));
        $save($actividad)->assertRedirect()->assertSessionHas('error', 'Ingresa la referencia de OT obligatorio en la actividad.');
        $this->assertDatabaseHas('rq_mina_actividades', ['id' => $actividad['id'], 'ait_trabajo' => 'AIT-01']);

        $save($actividad + ['ot_obligatorio' => 'OT-002'])->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('rq_mina_actividades', ['id' => $actividad['id'], 'ait_trabajo' => null, 'ot_obligatorio' => 'OT-002']);
        $this->get(route('rq-mina.show', $rq->id))->assertOk()->assertSee('OT obligatorio')->assertSee('OT-002');

        $save(array_replace($actividad, ['tipo_trabajo' => 'AIT', 'ait_trabajo' => 'AIT-003']))
            ->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('rq_mina_actividades', ['id' => $actividad['id'], 'ait_trabajo' => 'AIT-003', 'ot_obligatorio' => null]);
    }

    public function test_no_opera_plan_de_otra_parada_por_ruta_web(): void
    {
        $minaId = $this->createMina();
        $usuarioId = $this->createUsuario($this->plannerRoleId);
        $this->assignMinaScope($usuarioId, $minaId);
        $rqA = $this->createRQMina($minaId, $usuarioId, '2026-04-01', '2026-04-30');
        $rqB = $this->createRQMina($minaId, $usuarioId, '2026-05-01', '2026-05-31');
        $service = app(RQMinaPlanService::class);
        $planB = $service->ensureDefaultPlan($rqB);

        $this->withSession($this->sessionFor($usuarioId))
            ->putJson('/rq-mina/' . $rqA->id . '/planes/' . $planB->id, [
                'nombre' => 'Cruce indebido',
                'fecha_inicio' => '2026-04-10',
                'fecha_fin' => '2026-04-15',
                'estado' => RQMinaPlan::ESTADO_BORRADOR,
            ])
            ->assertStatus(404);
    }

    private function createMina(): string
    {
        $id = (string) Str::uuid();

        DB::table('minas')->insert([
            'id' => $id,
            'nombre' => 'Mina ' . Str::upper(Str::random(4)),
            'unidad_minera' => 'UM ' . Str::upper(Str::random(3)),
            'estado' => 'ACTIVO',
        ]);

        return $id;
    }

    private function createUsuario(string $rolId): string
    {
        $id = (string) Str::uuid();

        DB::table('usuarios')->insert([
            'id' => $id,
            'email' => Str::lower(Str::random(8)) . '@test.local',
            'password' => bcrypt('secret123'),
            'rol_id' => $rolId,
            'personal_id' => null,
        ]);

        return $id;
    }

    private function assignMinaScope(string $usuarioId, string $minaId): void
    {
        DB::table('usuario_mina_scope')->insert([
            'id' => (string) Str::uuid(),
            'usuario_id' => $usuarioId,
            'mina_id' => $minaId,
        ]);
    }

    private function createRQMina(string $minaId, string $usuarioId, string $fechaInicio, string $fechaFin): RQMina
    {
        $id = (string) Str::uuid();

        DB::table('rq_mina')->insert([
            'id' => $id,
            'mina_id' => $minaId,
            'area' => 'Area base',
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin,
            'observaciones' => null,
            'estado' => 'BORRADOR',
            'created_by_usuario_id' => $usuarioId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('rq_mina_detalle')->insert([
            'id' => (string) Str::uuid(),
            'rq_mina_id' => $id,
            'puesto' => 'Tecnico',
            'cantidad' => 1,
            'cantidad_atendida' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return RQMina::query()->findOrFail($id);
    }

    private function createPlanStructure(string $rqMinaId, string $planId, string $fechaInicio, string $fechaFin): array
    {
        $grupoId = (string) Str::uuid();
        $actividadId = (string) Str::uuid();
        $turnoId = (string) Str::uuid();
        $transporteId = (string) Str::uuid();

        DB::table('rq_mina_actividad_grupos')->insert([
            'id' => $grupoId,
            'rq_mina_id' => $rqMinaId,
            'rq_mina_plan_id' => $planId,
            'area_operativa' => 'C1',
            'modulo' => 'MOLIENDA',
            'nombre' => 'Grupo operativo',
            'observaciones' => 'Base',
            'orden' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('rq_mina_actividades')->insert([
            'id' => $actividadId,
            'grupo_id' => $grupoId,
            'sait' => 'SAIT-100',
            'sector' => 'Sector A',
            'area' => 'Area C1',
            'ait_trabajo' => 'AIT-01',
            'detalle_trabajos_relevantes' => 'Cambio de liner',
            'supervisor_campo_dia' => 'Supervisor Dia',
            'supervisor_campo_noche' => 'Supervisor Noche',
            'supervisor_seguridad_dia' => 'SSOMA Dia',
            'supervisor_seguridad_noche' => 'SSOMA Noche',
            'orden' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('rq_mina_actividad_turnos')->insert([
            'id' => $turnoId,
            'actividad_id' => $actividadId,
            'fecha' => $fechaInicio,
            'dia_label' => 'Dia base',
            'turno_a' => '4',
            'real_turno_a' => '3',
            'turno_b' => '2',
            'real_turno_b' => '1',
            'real' => '1',
            'orden' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $transport = [
            'id' => $transporteId,
            'grupo_id' => $grupoId,
            'actividad_id' => $actividadId,
            'alcance' => 'SAIT-100',
            'unidad_carga' => 'Grua 80T',
            'origen' => 'ALQUILADO',
            'unidades_transporte' => 'Van 15',
            'placas_asignadas' => 'ABC-123',
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin,
            'dias_uso' => 3,
            'estado_logistico' => RQMinaActividadTransporte::ESTADO_ASIGNADO,
            'indicaciones' => 'Desde turno A',
            'comentario_cambio' => 'Cambio validado',
            'incidencia_operativa' => 'Incidencia fuente',
            'recepcion_fecha' => '2026-04-30',
            'recepcion_estado' => RQMinaActividadTransporte::RECEPCION_RECIBIDO,
            'recepcion_observacion' => 'Retorno conforme',
            'orden' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('rq_mina_actividad_transportes', 'documentos')) {
            $transport['documentos'] = json_encode([[
                'tipo' => 'adicional',
                'nombre' => 'Documento de ensayo',
                'path' => 'logistica/transportes/'.$transporteId.'/archivo.pdf',
                'original_name' => 'archivo.pdf',
            ]]);
        }

        DB::table('rq_mina_actividad_transportes')->insert($transport);

        return [
            'grupo_id' => $grupoId,
            'actividad_id' => $actividadId,
            'turno_id' => $turnoId,
            'transporte_id' => $transporteId,
        ];
    }

    private function createTransportEvent(string $rqMinaId, string $transporteId, string $usuarioId): void
    {
        if (!Schema::hasTable('rq_mina_actividad_transporte_eventos')) {
            return;
        }

        DB::table('rq_mina_actividad_transporte_eventos')->insert([
            'id' => (string) Str::uuid(),
            'rq_mina_id' => $rqMinaId,
            'transporte_id' => $transporteId,
            'tipo' => 'CAMBIO_REQUERIMIENTO',
            'estado_anterior' => 'REQUERIDO',
            'estado_nuevo' => 'ASIGNADO',
            'descripcion' => 'Evento fuente',
            'transporte_snapshot' => json_encode(['placa' => 'ABC-123']),
            'fecha_evento' => now(),
            'usuario_id' => $usuarioId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function sessionFor(string $usuarioId): array
    {
        $usuario = Usuario::query()->with('rol')->findOrFail($usuarioId);
        $permissions = $usuario->rol?->permisos ?? [];
        if (is_string($permissions)) {
            $permissions = json_decode($permissions, true) ?: [];
        }

        return [
            'auth_token' => 'test-token-' . $usuarioId,
            'user_id' => $usuarioId,
            'user' => [
                'id' => $usuarioId,
                'email' => $usuario->email,
                'rol' => $usuario->rol?->nombre ?? 'Usuario',
                'permissions' => is_array($permissions) ? $permissions : [],
            ],
        ];
    }
}
