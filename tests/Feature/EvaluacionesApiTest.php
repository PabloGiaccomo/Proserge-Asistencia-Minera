<?php

namespace Tests\Feature;

use App\Support\Rbac\PermissionCatalog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class EvaluacionesApiTest extends TestCase
{
    use DatabaseTransactions;

    private string $rolPlannerId;

    private string $rolVisitanteId;

    private string $rolGerenteId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rolPlannerId = (string) Str::uuid();
        $this->rolVisitanteId = (string) Str::uuid();
        $this->rolGerenteId = (string) Str::uuid();

        DB::table('roles')->insert([
            [
                'id' => $this->rolPlannerId,
                'nombre' => 'PLANNER',
                'permisos' => json_encode(PermissionCatalog::matrixFromSelections([
                    'evaluaciones' => [
                        'ver_desempeno',
                        'evaluar_desempeno',
                        'ver_supervisores',
                        'evaluar_supervisores',
                        'ver_residentes',
                        'evaluar_residentes',
                        'crear',
                        'editar',
                        'actualizar',
                    ],
                ])),
                'estado' => 'ACTIVO',
            ],
            [
                'id' => $this->rolGerenteId,
                'nombre' => 'GERENTE_EVALUACIONES_API',
                'permisos' => json_encode(PermissionCatalog::matrixFromSelections([
                    'evaluaciones' => ['ver_residentes', 'evaluar_residentes', 'habilitar_evaluacion_residentes'],
                ])),
                'estado' => 'ACTIVO',
            ],
            ['id' => $this->rolVisitanteId, 'nombre' => 'VISITANTE', 'permisos' => json_encode([]), 'estado' => 'ACTIVO'],
        ]);
    }

    public function test_no_duplica_evaluacion_en_mismo_grupo_y_trabajador(): void
    {
        [$minaId, $grupoId, $trabajadorId, $supervisorId] = $this->crearContexto();
        $usuarioId = $this->crearUsuario($this->rolPlannerId, $supervisorId);
        $this->asignarScope($usuarioId, $minaId);
        $token = $this->crearToken($usuarioId);

        $payload = $this->payloadDesempeno($grupoId, $trabajadorId);

        $this->withToken($token)->postJson('/api/v1/evaluaciones/desempeno', $payload)->assertStatus(201);
        $second = $this->withToken($token)->postJson('/api/v1/evaluaciones/desempeno', $payload);

        $second->assertStatus(422)->assertJsonPath('code', 'EVAL_DUPLICATED');
    }

    public function test_administrator_can_edit_and_annul_another_workers_daily_evaluation(): void
    {
        $this->assertSame('proserge_app_test', DB::connection()->getDatabaseName());
        [$minaId, $grupoId, $trabajadorId, $supervisorId] = $this->crearContexto();
        $evaluator = $this->crearUsuario($this->rolPlannerId, $supervisorId);
        $this->asignarScope($evaluator, $minaId);
        $payload = $this->payloadDesempeno($grupoId, $trabajadorId);
        $this->withToken($this->crearToken($evaluator))->postJson('/api/v1/evaluaciones/desempeno', $payload)->assertCreated();
        $id = DB::table('evaluacion_desempeno')->where('trabajador_id', $trabajadorId)->value('id');

        $this->withSession(['auth_token' => 'test', 'user_id' => $evaluator]);
        $this->delete(route('evaluaciones.desempeno.destroy', $id), ['motivo' => 'Sin permiso de eliminación'])->assertForbidden();
        $delegatedRole = (string) Str::uuid();
        DB::table('roles')->insert(['id' => $delegatedRole, 'nombre' => 'EVAL_DELEGADO_'.$delegatedRole, 'estado' => 'ACTIVO',
            'permisos' => json_encode(PermissionCatalog::matrixFromSelections(['evaluaciones' => ['ver_desempeno', 'actualizar', 'eliminar']]))]);
        $delegate = $this->crearUsuario($delegatedRole, $this->crearPersonal($minaId, false));
        $this->asignarScope($delegate, $minaId);
        $scores = array_fill_keys(['desempeno_trabajo', 'orden_limpieza', 'compromiso', 'respuesta_emocional', 'seguridad_trabajo'], 2);
        $this->withSession(['auth_token' => 'test', 'user_id' => $delegate]);
        $this->put(route('evaluaciones.desempeno.update', $id), $scores)->assertForbidden();
        $this->delete(route('evaluaciones.desempeno.destroy', $id), ['motivo' => 'Registro ajeno'])->assertForbidden();

        $adminRole = \App\Models\Rol::query()->firstOrCreate(['nombre' => 'ADMIN'], ['id' => (string) Str::uuid(), 'estado' => 'ACTIVO']);
        $adminRole->update(['estado' => 'ACTIVO']);
        $admin = $this->crearUsuario($adminRole->id, $this->crearPersonal($minaId, false));
        $this->withSession(['auth_token' => 'test', 'user_id' => $admin]);
        $document = DB::table('personal')->where('id', $trabajadorId)->value('dni');
        $history = route('evaluaciones.index', ['tipo' => 'desempeno', 'buscar_trabajador' => $document]);
        $this->get($history)->assertOk()->assertSee(route('evaluaciones.desempeno.edit', $id))->assertSee('Confirmar eliminación');
        $this->get(route('evaluaciones.desempeno.edit', $id))->assertOk()->assertSee('Seguridad en el trabajo');
        $this->put(route('evaluaciones.desempeno.update', $id), $scores)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('evaluacion_desempeno', ['id' => $id, 'total' => 10, 'evaluado_por_usuario_id' => $evaluator]);
        $this->assertDatabaseHas('promedio_desempeno', ['trabajador_id' => $trabajadorId, 'promedio_total' => 10]);
        $this->delete(route('evaluaciones.desempeno.destroy', $id))->assertSessionHasErrors('motivo');
        $this->delete(route('evaluaciones.desempeno.destroy', $id), ['motivo' => 'Registro duplicado'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('evaluacion_desempeno', ['id' => $id, 'estado_revision' => 'ANULADA']);
        $this->assertDatabaseMissing('promedio_desempeno', ['trabajador_id' => $trabajadorId]);
        $this->assertDatabaseHas('evaluacion_asistencia_revision_eventos', ['evaluacion_id' => $id, 'actor_usuario_id' => $admin, 'estado_nuevo' => 'ANULADA']);
        $this->get($history)->assertOk()->assertDontSee(route('evaluaciones.desempeno.edit', $id));
    }

    public function test_solo_evalua_personal_valido_del_grupo(): void
    {
        [$minaId, $grupoId, , $supervisorId] = $this->crearContexto();
        $otro = $this->crearPersonal($minaId, false);
        $usuarioId = $this->crearUsuario($this->rolPlannerId, $supervisorId);
        $this->asignarScope($usuarioId, $minaId);
        $token = $this->crearToken($usuarioId);

        $response = $this->withToken($token)->postJson('/api/v1/evaluaciones/desempeno', $this->payloadDesempeno($grupoId, $otro));
        $response->assertStatus(422)->assertJsonPath('code', 'EVAL_TRABAJADOR_NOT_IN_GROUP');
    }

    public function test_promedios_calculan_bien(): void
    {
        [$minaId, $grupoId, $trabajadorId, $supervisorId] = $this->crearContexto();
        $usuarioId = $this->crearUsuario($this->rolPlannerId, $supervisorId);
        $this->asignarScope($usuarioId, $minaId);
        $token = $this->crearToken($usuarioId);

        $this->withToken($token)->postJson('/api/v1/evaluaciones/desempeno', $this->payloadDesempeno($grupoId, $trabajadorId, 2))->assertStatus(201);

        $grupo2 = $this->duplicarGrupoConAsistencia($grupoId, $trabajadorId, $minaId);
        $this->withToken($token)->postJson('/api/v1/evaluaciones/desempeno', $this->payloadDesempeno($grupo2, $trabajadorId, 4))->assertStatus(201);

        $avg = $this->withToken($token)->getJson('/api/v1/evaluaciones/promedios?trabajador_id='.$trabajadorId);
        $avg->assertOk()->assertJsonPath('data.0.promedio_total', 15);
    }

    public function test_filtros_por_destino_funcionan(): void
    {
        [$minaId, $grupoId, $trabajadorId, $supervisorId] = $this->crearContexto();
        $usuarioId = $this->crearUsuario($this->rolPlannerId, $supervisorId);
        $this->asignarScope($usuarioId, $minaId);
        $token = $this->crearToken($usuarioId);

        $this->withToken($token)->postJson('/api/v1/evaluaciones/desempeno', $this->payloadDesempeno($grupoId, $trabajadorId))->assertStatus(201);

        $response = $this->withToken($token)->getJson('/api/v1/evaluaciones/desempeno?destino_tipo=MINA&destino_id='.$minaId);
        $response->assertOk()->assertJsonPath('data.0.destino_tipo', 'MINA');
    }

    public function test_supervisor_y_residente_respetan_reglas_acceso(): void
    {
        [$minaId, $grupoId, $trabajadorId, $supervisorId] = $this->crearContexto();
        $residentId = $this->crearPersonal($minaId, false);
        DB::table('personal')->where('id', $residentId)->update(['puesto' => 'RESIDENTE DE OPERACIONES']);
        $usuarioId = $this->crearUsuario($this->rolPlannerId, $residentId);
        $token = $this->crearToken($usuarioId);

        $sup = $this->withToken($token)->postJson('/api/v1/evaluaciones/supervisor', [
            'evaluador_id' => $residentId,
            'evaluado_id' => $supervisorId,
            'fecha' => '2026-09-01',
            'grupo_trabajo_id' => $grupoId,
            'mina_id' => $minaId,
            'destino_tipo' => 'MINA',
            'destino_id' => $minaId,
            'respuestas' => array_fill_keys(array_keys(\App\Modules\Evaluaciones\Support\SupervisorEvaluationTemplate::WEIGHTS), 4),
        ]);
        $sup->assertStatus(201);

        $this->asignarScope($usuarioId, $minaId);

        $supOk = $this->withToken($token)->postJson('/api/v1/evaluaciones/supervisor', [
            'evaluador_id' => $residentId,
            'evaluado_id' => $supervisorId,
            'fecha' => '2026-09-01',
            'grupo_trabajo_id' => $grupoId,
            'mina_id' => $minaId,
            'destino_tipo' => 'MINA',
            'destino_id' => $minaId,
            'respuestas' => array_fill_keys(array_keys(\App\Modules\Evaluaciones\Support\SupervisorEvaluationTemplate::WEIGHTS), 4),
        ]);
        $supOk->assertStatus(422)->assertJsonPath('code', 'EVAL_SUP_DUPLICATED');

        DB::table('personal')->where('id', $trabajadorId)->update(['puesto' => 'RESIDENTE DE OPERACIONES']);
        $managerPersonalId = $this->crearPersonal($minaId, false);
        DB::table('personal')->where('id', $managerPersonalId)->update(['puesto' => 'GERENTE GENERAL']);
        $managerId = $this->crearUsuario($this->rolGerenteId, $managerPersonalId);
        $managerToken = $this->crearToken($managerId);
        $resOk = $this->withToken($managerToken)->postJson('/api/v1/evaluaciones/residente', [
            'fecha' => '2026-09-01',
            'indicadores_kpi_items' => ['REPORTE_ASISTENCIA', 'ENTREGA_INFORMES'],
            'costos_servicio_items' => ['COSTOS_MENSUALES'],
            'eventos_seguridad_respuesta' => 'SI',
            'reportes_calidad_respuesta' => 'NO',
            'liderazgo_gestion_innovacion' => 3,
            'residente_id' => $trabajadorId,
            'comentarios' => 'Seguimiento mensual.',
        ]);
        $resOk->assertStatus(201)->assertJsonPath('data.total', 11);
    }

    public function test_usuario_sin_permiso_no_opera(): void
    {
        [$minaId, $grupoId, $trabajadorId] = $this->crearContexto();
        $usuarioId = $this->crearUsuario($this->rolVisitanteId);
        $this->asignarScope($usuarioId, $minaId);
        $token = $this->crearToken($usuarioId);

        $response = $this->withToken($token)->postJson('/api/v1/evaluaciones/desempeno', $this->payloadDesempeno($grupoId, $trabajadorId));
        $response->assertStatus(403)->assertJsonPath('code', 'EVAL_FORBIDDEN');
    }

    private function payloadDesempeno(string $grupoId, string $trabajadorId, int $base = 3): array
    {
        return [
            'grupo_trabajo_id' => $grupoId,
            'trabajador_id' => $trabajadorId,
            'desempeno_trabajo' => $base,
            'orden_limpieza' => $base,
            'compromiso' => $base,
            'respuesta_emocional' => $base,
            'seguridad_trabajo' => $base,
        ];
    }

    private function crearContexto(): array
    {
        $minaId = $this->crearMina();
        $creador = $this->crearUsuario($this->rolPlannerId);
        $supervisorId = $this->crearPersonal($minaId, true);
        $trabajadorId = $this->crearPersonal($minaId, false);

        $rqId = (string) Str::uuid();
        DB::table('rq_mina')->insert([
            'id' => $rqId,
            'mina_id' => $minaId,
            'area' => 'Area',
            'fecha_inicio' => '2026-09-01',
            'fecha_fin' => '2026-09-02',
            'estado' => 'ENVIADO',
            'created_by_usuario_id' => $creador,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $grupoId = (string) Str::uuid();
        DB::table('grupo_trabajo')->insert([
            'id' => $grupoId,
            'fecha' => '2026-09-01',
            'supervisor_id' => $supervisorId,
            'mina' => 'Mina X',
            'unidad' => 'MINA',
            'destino_tipo' => 'MINA',
            'destino_id' => $minaId,
            'rq_mina_id' => $rqId,
            'servicio' => 'Srv',
            'area' => 'Area',
            'horario_salida' => '06:30:00',
            'turno' => 'DIA',
            'estado' => 'BORRADOR',
            'created_by_id' => $creador,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('grupo_trabajo_detalle')->insert([
            ['id' => (string) Str::uuid(), 'grupo_trabajo_id' => $grupoId, 'personal_id' => $supervisorId, 'estado_asistencia' => 'AUSENTE', 'created_at' => now(), 'updated_at' => now()],
            ['id' => (string) Str::uuid(), 'grupo_trabajo_id' => $grupoId, 'personal_id' => $trabajadorId, 'estado_asistencia' => 'AUSENTE', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $asistenciaId = (string) Str::uuid();
        DB::table('asistencia_encabezado')->insert([
            'id' => $asistenciaId,
            'grupo_trabajo_id' => $grupoId,
            'fecha' => '2026-09-01',
            'hora_ingreso' => '06:30:00',
            'mina_id' => $minaId,
            'destino_tipo' => 'MINA',
            'destino_id' => $minaId,
            'supervisor_id' => $supervisorId,
            'estado' => 'CERRADO',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('asistencia_detalle')->insert([
            ['id' => (string) Str::uuid(), 'asistencia_id' => $asistenciaId, 'trabajador_id' => $supervisorId, 'hora_marcado' => '06:35:00', 'estado' => 'PRESENTE', 'created_at' => now(), 'updated_at' => now()],
            ['id' => (string) Str::uuid(), 'asistencia_id' => $asistenciaId, 'trabajador_id' => $trabajadorId, 'hora_marcado' => '06:40:00', 'estado' => 'PRESENTE', 'created_at' => now(), 'updated_at' => now()],
        ]);

        return [$minaId, $grupoId, $trabajadorId, $supervisorId];
    }

    private function duplicarGrupoConAsistencia(string $grupoId, string $trabajadorId, string $minaId): string
    {
        $base = DB::table('grupo_trabajo')->where('id', $grupoId)->first();
        $nuevo = (string) Str::uuid();

        DB::table('grupo_trabajo')->insert([
            'id' => $nuevo,
            'fecha' => '2026-09-02',
            'supervisor_id' => $base->supervisor_id,
            'mina' => $base->mina,
            'unidad' => $base->unidad,
            'destino_tipo' => $base->destino_tipo,
            'destino_id' => $base->destino_id,
            'rq_mina_id' => $base->rq_mina_id,
            'servicio' => $base->servicio,
            'area' => $base->area,
            'horario_salida' => $base->horario_salida,
            'turno' => $base->turno,
            'estado' => 'BORRADOR',
            'created_by_id' => $base->created_by_id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('grupo_trabajo_detalle')->insert([
            'id' => (string) Str::uuid(),
            'grupo_trabajo_id' => $nuevo,
            'personal_id' => $trabajadorId,
            'estado_asistencia' => 'AUSENTE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $asistenciaId = (string) Str::uuid();
        DB::table('asistencia_encabezado')->insert([
            'id' => $asistenciaId,
            'grupo_trabajo_id' => $nuevo,
            'fecha' => '2026-09-02',
            'hora_ingreso' => '06:30:00',
            'mina_id' => $minaId,
            'destino_tipo' => 'MINA',
            'destino_id' => $minaId,
            'supervisor_id' => $base->supervisor_id,
            'estado' => 'CERRADO',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('asistencia_detalle')->insert([
            'id' => (string) Str::uuid(),
            'asistencia_id' => $asistenciaId,
            'trabajador_id' => $trabajadorId,
            'hora_marcado' => '06:35:00',
            'estado' => 'PRESENTE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $nuevo;
    }

    private function crearMina(): string
    {
        $id = (string) Str::uuid();
        DB::table('minas')->insert(['id' => $id, 'nombre' => 'Mina '.Str::upper(Str::random(4)), 'unidad_minera' => 'UM '.Str::upper(Str::random(3)), 'estado' => 'ACTIVO']);

        return $id;
    }

    private function crearUsuario(string $rolId, ?string $personalId = null): string
    {
        $id = (string) Str::uuid();
        DB::table('usuarios')->insert(['id' => $id, 'email' => Str::lower(Str::random(8)).'@test.local', 'password' => bcrypt('secret123'), 'rol_id' => $rolId, 'personal_id' => $personalId]);

        return $id;
    }

    private function crearToken(string $usuarioId): string
    {
        $plain = Str::random(80);
        DB::table('auth_tokens')->insert(['id' => (string) Str::uuid(), 'usuario_id' => $usuarioId, 'token_hash' => hash('sha256', $plain), 'expires_at' => now()->addHour(), 'created_at' => now(), 'updated_at' => now()]);

        return $plain;
    }

    private function asignarScope(string $usuarioId, string $minaId): void
    {
        DB::table('usuario_mina_scope')->insert(['id' => (string) Str::uuid(), 'usuario_id' => $usuarioId, 'mina_id' => $minaId]);
    }

    private function crearPersonal(string $minaId, bool $esSupervisor): string
    {
        $id = (string) Str::uuid();
        DB::table('personal')->insert([
            'id' => $id,
            'dni' => (string) random_int(10000000, 99999999),
            'nombre_completo' => 'Personal '.Str::upper(Str::random(4)),
            'puesto' => $esSupervisor ? 'Supervisor' : 'Tecnico',
            'es_supervisor' => $esSupervisor ? 1 : 0,
            'qr_code' => 'QR-'.Str::upper(Str::random(8)),
            'estado' => 'ACTIVO',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('personal_mina')->insert([
            'id' => (string) Str::uuid(),
            'personal_id' => $id,
            'mina_id' => $minaId,
            'estado' => 'ACTIVO',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }
}
