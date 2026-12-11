<?php

namespace Tests\Feature;

use App\Models\Personal;
use App\Models\PersonalBloqueo;
use App\Models\Rol;
use App\Models\Usuario;
use App\Modules\Bienestar\Controllers\BienestarPageController;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class BienestarSummaryPerformanceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_daily_counters_share_one_query_and_remain_independent_of_search(): void
    {
        $this->assertSame('proserge_app_test', DB::connection()->getDatabaseName());
        session(['user' => ['permissions' => ['bienestar' => ['ver' => true]]]]);
        $person = Personal::query()->create([
            'id' => (string) Str::uuid(), 'dni' => (string) random_int(10000000, 99999999), 'estado' => 'CESADO',
            'nombre_completo' => 'Fixture bienestar', 'puesto' => 'Operario', 'qr_code' => (string) Str::uuid(),
        ]);
        $types = ['descanso_medico', 'vacaciones', 'gestacion', 'restriccion_temporal', 'inhabilitado'];
        $actor = Usuario::query()->create([
            'id' => (string) Str::uuid(), 'email' => Str::uuid().'@test.local',
            'password' => 'synthetic-password', 'estado' => 'ACTIVO',
            'rol_id' => Rol::query()->create(['id' => (string) Str::uuid(), 'nombre' => 'BIENESTAR_'.Str::random(8), 'estado' => 'ACTIVO', 'permisos' => []])->id,
        ]);
        foreach ($types as $type) {
            PersonalBloqueo::query()->create([
                'id' => (string) Str::uuid(), 'personal_id' => $person->id, 'tipo' => $type,
                'fecha_inicio' => today()->toDateString(), 'fecha_fin' => today()->toDateString(),
                'motivo' => 'Fixture', 'estado' => 'ACTIVO', 'visible_para_planner' => true,
                'bloqueado_por_id' => $actor->id,
            ]);
        }
        $today = today()->toDateString();
        $base = PersonalBloqueo::query()->visiblesEnRango($today, $today);
        $expected = [
            'total_activos_hoy' => (clone $base)->count(),
            'descanso_medico_hoy' => (clone $base)->where('tipo', 'descanso_medico')->count(),
            'vacaciones_hoy' => (clone $base)->where('tipo', 'vacaciones')->count(),
            'gestacion_hoy' => (clone $base)->where('tipo', 'gestacion')->count(),
            'restriccion_hoy' => (clone $base)->where('tipo', 'restriccion_temporal')->count(),
            'trabajadores_no_disponibles_periodo' => 0, 'bloqueos_en_periodo' => 0,
        ];
        DB::enableQueryLog();
        DB::flushQueryLog();
        $data = app(BienestarPageController::class)->index(Request::create('/bienestar', 'GET', ['search' => (string) Str::uuid()]))->getData();
        $queries = collect(DB::getQueryLog())->filter(fn ($query) => str_contains($query['query'], 'aggregate') && str_contains($query['query'], '`personal_bloqueo`'));
        DB::disableQueryLog();
        $this->assertSame($expected, $data['resumen']);
        $this->assertCount(1, $queries, 'Los cinco indicadores diarios deben calcularse en una sola consulta.');
    }
}
