<?php

namespace Tests\Feature;

use App\Models\RQProserge;
use App\Modules\RQProserge\Services\RQProsergeCoverageService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RQProsergeCoveragePerformanceTest extends TestCase
{
    use DatabaseTransactions;

    public static function volumes(): array
    {
        return ['uno' => [1], 'diez' => [10], 'cien' => [100]];
    }

    #[DataProvider('volumes')]
    public function test_cobertura_con_detalles_precargados_consulta_asignaciones_una_vez(int $cantidad): void
    {
        $rq = $this->escenario($cantidad)->load('rqMina.detalle');
        [$coverage, $queries] = $this->calcular($rq);

        self::assertCount($cantidad, $coverage['detalles']);
        foreach ($coverage['detalles'] as $metrics) {
            self::assertSame($this->coberturaCompleta(), $metrics);
        }
        self::assertSame('COMPLETADO', $coverage['estado']);
        self::assertSame($cantidad * 4, $coverage['global']['total_objetivo']);
        self::assertSame($cantidad * 2, $coverage['global']['titular_efectivo']);
        self::assertSame($cantidad * 2, $coverage['global']['respaldo_efectivo']);
        self::assertSame($cantidad, $coverage['global']['retirados']);
        self::assertSame($cantidad, $coverage['global']['reemplazados']);
        self::assertTrue($coverage['global']['requiere_clasificacion']);
        self::assertSame(100.0, $coverage['global']['porcentaje_total']);
        self::assertCount(1, $queries, 'Las consultas de cobertura deben ser constantes: '.count($queries));
        self::assertStringContainsString('from `rq_proserge_detalle`', $queries[0]['query']);
    }

    public function test_precarga_conserva_asignaciones_ya_resueltas_y_carga_solo_las_faltantes(): void
    {
        $rq = $this->escenario(10)->load('rqMina.detalle');
        $primero = $rq->rqMina->detalle->first();
        $precargadas = new Collection;
        $primero->setRelation('asignaciones', $precargadas);

        [$coverage, $queries] = $this->calcular($rq);

        self::assertSame($precargadas, $primero->asignaciones);
        self::assertSame('PENDIENTE', $coverage['detalles'][$primero->id]['estado_cobertura']);
        self::assertSame(0, $coverage['detalles'][$primero->id]['titular_efectivo']);
        self::assertSame(18, $coverage['global']['titular_efectivo']);
        self::assertSame(18, $coverage['global']['respaldo_efectivo']);
        self::assertSame('PARCIAL', $coverage['estado']);
        self::assertCount(1, $queries, 'No recargar relaciones existentes ni consultar cada detalle restante.');
        self::assertNotContains($primero->id, $queries[0]['bindings']);
    }

    public function test_cobertura_totalmente_precargada_no_consulta_ni_reemplaza_relaciones(): void
    {
        $rq = $this->escenario(10)->load('rqMina.detalle.asignaciones');
        $primero = $rq->rqMina->detalle->first();
        $precargadas = $primero->asignaciones;

        [$coverage, $queries] = $this->calcular($rq);

        self::assertSame($precargadas, $primero->asignaciones);
        self::assertSame('COMPLETADO', $coverage['estado']);
        self::assertSame($this->coberturaCompleta(), $coverage['detalles'][$primero->id]);
        self::assertCount(0, $queries);
    }

    private function calcular(RQProserge $rq): array
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            return [app(RQProsergeCoverageService::class)->calculateForRq($rq), DB::getQueryLog()];
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    }

    private function coberturaCompleta(): array
    {
        // Two titular slots: one regular + one legacy; two backup slots: regular + additional.
        return [
            'titular_objetivo' => 2, 'respaldo_objetivo' => 2, 'total_objetivo' => 4,
            'titulares_regulares' => 1, 'suplentes_regulares' => 1,
            'adicionales_titulares' => 1, 'adicionales_suplentes' => 0,
            'adicionales_total' => 1, 'adicionales_como_respaldo' => 1,
            'sin_clasificar' => 1, 'retirados' => 1, 'reemplazados' => 1,
            'titular_efectivo' => 2, 'respaldo_efectivo' => 2,
            'brecha_titular' => 0, 'brecha_respaldo' => 0,
            'porcentaje_titular' => 100.0, 'porcentaje_respaldo' => 100.0, 'porcentaje_total' => 100.0,
            'cantidad_atendida' => 4, 'requiere_clasificacion' => true, 'estado_cobertura' => 'COMPLETADO',
        ];
    }

    private function escenario(int $cantidad): RQProserge
    {
        self::assertSame('proserge_app_test', DB::connection()->getDatabaseName());
        $role = (string) Str::uuid();
        DB::table('roles')->insert(['id' => $role, 'nombre' => 'COBERTURA_'.Str::random(8), 'estado' => 'ACTIVO', 'permisos' => '{}']);
        $usuario = (string) Str::uuid();
        DB::table('usuarios')->insert(['id' => $usuario, 'email' => $usuario.'@test.local', 'password' => 'unused', 'rol_id' => $role]);
        $mina = (string) Str::uuid();
        DB::table('minas')->insert(['id' => $mina, 'nombre' => 'Mina '.$mina, 'unidad_minera' => 'Prueba', 'estado' => 'ACTIVO']);
        $rqMina = (string) Str::uuid();
        DB::table('rq_mina')->insert([
            'id' => $rqMina, 'mina_id' => $mina, 'area' => 'Operaciones',
            'fecha_inicio' => '2034-01-14', 'fecha_fin' => '2034-01-15', 'created_by_usuario_id' => $usuario,
        ]);
        $rq = (string) Str::uuid();
        DB::table('rq_proserge')->insert([
            'id' => $rq, 'rq_mina_id' => $rqMina, 'mina_id' => $mina, 'responsable_rrhh_id' => $usuario, 'estado' => 'BORRADOR',
        ]);
        $workers = [];
        for ($i = 0; $i < 6; $i++) {
            $workers[] = $worker = (string) Str::uuid();
            DB::table('personal')->insert([
                'id' => $worker, 'dni' => (string) random_int(10000000, 99999999), 'qr_code' => 'TEST-'.$worker,
                'nombre_completo' => 'Trabajador cobertura', 'puesto' => 'Tecnico',
            ]);
        }
        $assignments = [];
        for ($i = 0; $i < $cantidad; $i++) {
            $detalle = (string) Str::uuid();
            DB::table('rq_mina_detalle')->insert([
                'id' => $detalle, 'rq_mina_id' => $rqMina, 'puesto' => 'Tecnico '.$i,
                'cantidad' => 2, 'cantidad_backup' => 2, 'cantidad_total' => 4, 'cantidad_atendida' => 0,
            ]);
            foreach ([
                ['TITULAR', 'REGULAR', 'ASIGNADO'], ['SUPLENTE', 'REGULAR', 'ASIGNADO'],
                ['TITULAR', 'ADICIONAL', 'ASIGNADO'], [null, null, 'ASIGNADO'],
                ['TITULAR', 'REGULAR', 'RETIRADO'], ['SUPLENTE', 'REGULAR', 'REEMPLAZADO'],
            ] as $index => [$posicion, $tipo, $estado]) {
                $assignments[] = [
                    'id' => (string) Str::uuid(), 'rq_proserge_id' => $rq, 'rq_mina_detalle_id' => $detalle,
                    'personal_id' => $workers[$index], 'puesto_asignado' => 'Tecnico',
                    'fecha_inicio' => '2034-01-14', 'fecha_fin' => '2034-01-15',
                    'posicion_asignacion' => $posicion, 'tipo_asignacion' => $tipo, 'estado' => $estado,
                ];
            }
        }
        DB::table('rq_proserge_detalle')->insert($assignments);

        return RQProserge::query()->findOrFail($rq);
    }
}
