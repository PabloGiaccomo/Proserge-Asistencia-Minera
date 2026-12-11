<?php

namespace Tests\Feature;

use App\Models\EvaluacionDesempeno;
use App\Models\Mina;
use App\Models\Personal;
use App\Models\PersonalMina;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\UsuarioMinaScope;
use App\Modules\Evaluaciones\Services\EvaluacionDesempenoService;
use App\Support\Rbac\PermissionCatalog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PerfilResumenTest extends TestCase
{
    use DatabaseTransactions;

    public function test_daily_list_preserves_individual_read_authorization_for_legacy_and_destination_cases(): void
    {
        foreach ([[false, false], [true, false], [false, true], [true, true]] as [$others, $privileged]) {
            $person = $this->person();
            $permissions = ['ver_desempeno'];
            if ($others) {
                $permissions[] = 'ver_todas_evaluaciones';
            }
            if ($privileged) {
                $permissions[] = 'administrar';
            }
            $actor = $this->login($person, $permissions);
            $visible = $this->mine('Permitida');
            $hidden = $this->mine('Oculta');
            UsuarioMinaScope::query()->create(['id' => (string) Str::uuid(), 'mina_id' => $visible->id, 'usuario_id' => $actor->id]);
            $cases = [
                ['HISTORICA', null, 'MINA', $hidden->id, $actor->id],
                ['HISTORICA', $visible->id, 'MINA', $visible->id, $actor->id],
                ['ASISTENCIA', $hidden->id, null, null, $actor->id],
                ['ASISTENCIA', $visible->id, 'MINA', null, $actor->id],
                ['DIRECTA', $hidden->id, 'MINA', $hidden->id, $actor->id],
                ['ASISTENCIA', $hidden->id, 'MINA', $hidden->id, $actor->id],
                ['ASISTENCIA', $visible->id, 'MINA', $visible->id, null],
                ['ASISTENCIA', null, 'OFICINA', null, $actor->id],
                ['directa', $hidden->id, 'MINA', $hidden->id, $actor->id],
                ['historica', null, 'MINA', $hidden->id, $actor->id],
                ['DIRECTA ', $hidden->id, 'MINA', $hidden->id, $actor->id],
                ['HISTORICA ', null, null, null, $actor->id],
                ['historica', null, null, null, $actor->id],
                ['ASISTENCIA', null, 'MINA ', $hidden->id, $actor->id],
            ];
            $ids = [];
            $service = app(EvaluacionDesempenoService::class);
            foreach ($cases as [$origin, $mineId, $type, $destination, $author]) {
                $row = EvaluacionDesempeno::query()->create([
                    'id' => (string) Str::uuid(), 'fecha' => '2026-06-08', 'hora' => '10:00',
                    'mina_id' => $mineId, 'destino_tipo' => $type, 'destino_id' => $destination,
                    'origen' => $origin, 'evaluado_por_usuario_id' => $author,
                    'supervisor_id' => $person->id, 'trabajador_id' => $person->id,
                    'desempeno_trabajo' => 3, 'orden_limpieza' => 3, 'compromiso' => 3,
                    'respuesta_emocional' => 3, 'seguridad_trabajo' => 3, 'total' => 17,
                ]);
                $ids[] = $row->id;
            }
            $visibleIndexes = match ([$others, $privileged]) {
                [false, false] => [1, 2, 4, 7, 11, 12, 13],
                [true, false] => [0, 1, 2, 4, 6, 7, 11, 12, 13],
                [false, true] => [1, 2, 3, 4, 5, 7, 8, 9, 10, 11, 12, 13],
                [true, true] => [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13],
            };
            foreach ($ids as $index => $id) {
                $this->assertSame(in_array($index, $visibleIndexes, true), $service->find($actor, $id) !== null);
            }
            $expected = array_map(fn ($index) => $ids[$index], $visibleIndexes);
            $this->assertEqualsCanonicalizing($expected, $service->list($actor, ['trabajador_id' => $person->id])->modelKeys());
            $this->get('/perfil')->assertOk()->assertViewHas('evaluacionesResumen', [
                'total' => count($expected), 'promedio' => '17.00', 'ultima' => '08/06/2026',
            ]);
        }
    }

    public static function historyVolumes(): array
    {
        return [[1, 1], [10, 10], [100, 97]];
    }

    #[DataProvider('historyVolumes')]
    public function test_profile_summary_does_not_hydrate_daily_history_and_preserves_revision_and_score_rules(int $volume, int $expectedTotal): void
    {
        $person = $this->person();
        $actor = $this->login($person, ['ver_desempeno', 'ver_todas_evaluaciones']);
        $mine = $this->mine('Permitida');
        UsuarioMinaScope::query()->create(['id' => (string) Str::uuid(), 'mina_id' => $mine->id, 'usuario_id' => $actor->id]);
        foreach (range(1, $volume) as $index) {
            $id = (string) Str::uuid();
            EvaluacionDesempeno::query()->create([
                'id' => $id, 'fecha' => $index === 100 ? '2026-06-10' : '2026-06-08', 'hora' => '10:00',
                'mina_id' => $mine->id, 'destino_tipo' => 'MINA', 'destino_id' => $mine->id,
                'supervisor_id' => $person->id, 'trabajador_id' => $person->id,
                'desempeno_trabajo' => 3, 'orden_limpieza' => 3, 'compromiso' => 3,
                'respuesta_emocional' => 3, 'seguridad_trabajo' => 3, 'total' => $index === 99 ? 99 : 17,
            ]);
            if ($index === 100) {
                DB::table('evaluacion_desempeno')->where('id', $id)->update(['estado_revision' => 'ANULADA']);
            } elseif ($index === 98) {
                DB::table('evaluacion_desempeno')->where('id', $id)->update(['estado_revision' => 'valida']);
            } elseif ($index === 97) {
                DB::table('evaluacion_desempeno')->where('id', $id)->update(['estado_revision' => 'VALIDA ']);
            }
        }
        $hydrated = 0;
        EvaluacionDesempeno::retrieved(function () use (&$hydrated): void {
            $hydrated++;
        });
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->get('/perfil')->assertOk()->assertViewHas('evaluacionesResumen', [
            'total' => $expectedTotal, 'promedio' => '17.00', 'ultima' => '08/06/2026',
        ]);
        $evaluationQueries = collect(DB::getQueryLog())->filter(fn ($query) => str_contains($query['query'], '`evaluacion_desempeno`'));
        DB::disableQueryLog();
        $this->assertSame(0, $hydrated, 'El resumen no debe hidratar el historial diario.');
        $this->assertCount(1, $evaluationQueries);
    }

    public function test_profile_separates_account_scope_from_worker_qualification(): void
    {
        $person = $this->person();
        $actor = $this->login($person, []);
        $scope = $this->mine('Acceso de prueba');
        UsuarioMinaScope::query()->create(['id' => (string) Str::uuid(), 'mina_id' => $scope->id, 'usuario_id' => $actor->id]);
        foreach (['En trámite' => 'EN_PROCESO', 'Observación final' => 'NO_HABILITADO', 'Vigente' => 'HABILITADO', 'Asignación cerrada' => 'HABILITADO'] as $name => $status) {
            $mine = $this->mine($name);
            PersonalMina::query()->create([
                'id' => (string) Str::uuid(), 'personal_id' => $person->id, 'mina_id' => $mine->id,
                'estado' => $status, 'estado_habilitacion' => $status, 'activo' => $name !== 'Asignación cerrada',
            ]);
        }

        $this->get('/perfil')->assertOk()->assertSeeInOrder(['Alcance por mina', 'Acceso de prueba', 'Habilitación del trabajador'])
            ->assertSee('En proceso')->assertSee('No habilitado')->assertSee('Habilitado')->assertSee('Asignación inactiva')
            ->assertSee('Evaluaciones no disponibles')->assertDontSee('Minas Habilitadas');
    }

    public function test_profile_aggregates_only_authorized_daily_evaluations_for_linked_worker(): void
    {
        $person = $this->person();
        $actor = $this->login($person, ['ver_desempeno', 'ver_todas_evaluaciones']);
        $visible = $this->mine('Permitida');
        $hidden = $this->mine('Fuera de alcance');
        UsuarioMinaScope::query()->create(['id' => (string) Str::uuid(), 'mina_id' => $visible->id, 'usuario_id' => $actor->id]);
        $this->get('/perfil')->assertOk()->assertSee('Sin evaluaciones disponibles para tu trabajador.');
        foreach ([[$person, $visible, 17], [$person, $hidden, 5], [$this->person(), $visible, 3]] as [$target, $mina, $score]) {
            EvaluacionDesempeno::query()->create([
                'id' => (string) Str::uuid(), 'fecha' => '2026-06-08', 'hora' => '10:00', 'mina_id' => $mina->id,
                'destino_tipo' => 'MINA', 'destino_id' => $mina->id, 'supervisor_id' => $person->id, 'trabajador_id' => $target->id,
                'desempeno_trabajo' => 3, 'orden_limpieza' => 3, 'compromiso' => 3,
                'respuesta_emocional' => 3, 'seguridad_trabajo' => 3, 'total' => $score,
            ]);
        }
        $this->get('/perfil')->assertOk()->assertViewHas('evaluacionesResumen', [
            'total' => 1, 'promedio' => '17.00', 'ultima' => '08/06/2026',
        ])->assertDontSee('Fuera de alcance');
    }

    private function login(Personal $person, array $evaluations): Usuario
    {
        $role = Rol::query()->create([
            'id' => (string) Str::uuid(), 'nombre' => 'PERFIL_PRUEBA_'.Str::random(8), 'estado' => 'ACTIVO',
            'permisos' => PermissionCatalog::matrixFromSelections(['perfil' => ['ver'], 'evaluaciones' => $evaluations]),
        ]);
        $actor = Usuario::query()->create([
            'id' => (string) Str::uuid(), 'email' => Str::uuid().'@test.local', 'password' => 'synthetic-password',
            'estado' => 'ACTIVO', 'rol_id' => $role->id, 'personal_id' => $person->id,
        ]);
        $this->withSession(['auth_token' => 'synthetic', 'user_id' => $actor->id, 'user' => ['id' => $actor->id]]);

        return $actor;
    }

    private function person(): Personal
    {
        return Personal::query()->create([
            'id' => (string) Str::uuid(), 'dni' => (string) random_int(10000000, 99999999), 'estado' => 'CESADO',
            'nombre_completo' => 'Trabajador de prueba', 'puesto' => 'Operario', 'qr_code' => (string) Str::uuid(),
        ]);
    }

    private function mine(string $name): Mina
    {
        return Mina::query()->create([
            'id' => (string) Str::uuid(), 'nombre' => $name, 'unidad_minera' => 'Unidad de prueba', 'estado' => 'ACTIVO',
        ]);
    }
}
