<?php

namespace Tests\Feature;

use App\Models\AsistenciaDetalle;
use App\Models\GrupoTrabajo;
use App\Models\RQMina;
use App\Modules\Asistencia\Services\AsistenciaService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ReflectionMethod;
use Tests\TestCase;

class AsistenciaPadronPerformanceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_crear_padron_usa_lecturas_acotadas_y_conserva_snapshots(): void
    {
        [$grupo, $distribuciones] = $this->escenario(8);
        [$encabezado, $queries] = $this->sincronizar($grupo);

        self::assertCount(8, $encabezado->detalle);
        foreach ($distribuciones as $index => $distribucion) {
            $marca = $encabezado->detalle->firstWhere('grupo_trabajo_detalle_id', $distribucion['id']);
            self::assertSame($distribucion['personal_id'], $marca->trabajador_id);
            self::assertSame($index === 0 ? 'Puesto operativo' : 'Tecnico', $marca->puesto_snapshot);
            self::assertSame('AUSENTE', $marca->estado);
            self::assertSame('00:00:00', $marca->hora_marcado);
            self::assertSame('SISTEMA', $marca->origen_registro);
        }
        $this->assertLecturasAcotadas($queries);
    }

    public function test_sincronizar_reutiliza_legacy_sin_resetear_marcas_y_respeta_retirados(): void
    {
        [$grupo, $distribuciones] = $this->escenario(8);
        [$encabezado] = $this->sincronizar($grupo);
        $legacy = $encabezado->detalle->firstWhere('grupo_trabajo_detalle_id', $distribuciones[0]['id']);
        $legacy->forceFill([
            'grupo_trabajo_detalle_id' => null,
            'estado' => 'PRESENTE', 'hora_marcado' => '06:15:00',
            'observaciones' => 'Marca validada', 'origen_registro' => 'MANUAL',
        ])->save();
        DB::table('grupo_trabajo_detalle')->whereIn('id', [$distribuciones[1]['id'], $distribuciones[2]['id']])
            ->update(['estado_distribucion' => 'RETIRADO']);
        AsistenciaDetalle::query()->where('grupo_trabajo_detalle_id', $distribuciones[2]['id'])
            ->update(['estado' => 'PRESENTE', 'hora_marcado' => '06:20:00', 'origen_registro' => 'MANUAL']);

        [$actualizado, $queries] = $this->sincronizar($grupo);

        self::assertCount(8, $actualizado->detalle);
        $this->assertDatabaseHas('asistencia_detalle', [
            'id' => $legacy->id, 'grupo_trabajo_detalle_id' => $distribuciones[0]['id'],
            'estado' => 'PRESENTE', 'hora_marcado' => '06:15:00',
            'observaciones' => 'Marca validada', 'origen_registro' => 'MANUAL',
            'puesto_snapshot' => 'Puesto operativo',
        ]);
        $this->assertDatabaseHas('asistencia_detalle', [
            'grupo_trabajo_detalle_id' => $distribuciones[1]['id'],
            'estado' => 'NO_CORRESPONDE', 'origen_registro' => 'SISTEMA',
        ]);
        $this->assertDatabaseHas('asistencia_detalle', [
            'grupo_trabajo_detalle_id' => $distribuciones[2]['id'],
            'estado' => 'PRESENTE', 'hora_marcado' => '06:20:00', 'origen_registro' => 'MANUAL',
        ]);
        $this->assertLecturasAcotadas($queries);
    }

    public function test_padron_cerrado_no_adopta_cambios_del_grupo(): void
    {
        [$grupo, $distribuciones] = $this->escenario(2);
        [$encabezado] = $this->sincronizar($grupo);
        $encabezado->forceFill(['estado' => 'CERRADO'])->save();
        DB::table('grupo_trabajo_detalle')->where('id', $distribuciones[0]['id'])
            ->update(['puesto_asignado_snapshot' => 'Puesto nuevo', 'estado_distribucion' => 'RETIRADO']);

        [$cerrado] = $this->sincronizar($grupo);

        self::assertSame('CERRADO', $cerrado->estado);
        $this->assertDatabaseHas('asistencia_detalle', [
            'grupo_trabajo_detalle_id' => $distribuciones[0]['id'],
            'puesto_snapshot' => 'Puesto operativo', 'estado' => 'AUSENTE',
        ]);
    }

    private function sincronizar(GrupoTrabajo $grupo): array
    {
        // Isolate the transactional padron shared by marking, closure and automatic absences.
        $method = new ReflectionMethod(AsistenciaService::class, 'getOrCreateEncabezado');
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $encabezado = $method->invoke(app(AsistenciaService::class), $grupo);

            return [$encabezado, DB::getQueryLog()];
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    }

    private function assertLecturasAcotadas(array $queries): void
    {
        $lecturas = collect($queries)->pluck('query')->filter(fn (string $sql): bool => str_starts_with($sql, 'select'));
        $asistencia = $lecturas->filter(fn (string $sql): bool => str_contains($sql, 'from `asistencia_detalle`'));
        $personal = $lecturas->filter(fn (string $sql): bool => str_contains($sql, 'from `personal`'));
        $columnas = $lecturas->filter(fn (string $sql): bool => str_contains($sql, 'information_schema.columns'));
        self::assertLessThanOrEqual(2, $asistencia->count(), 'Lecturas de asistencia: '.$asistencia->count());
        self::assertLessThanOrEqual(1, $personal->count(), 'Lecturas de personal: '.$personal->count());
        self::assertLessThanOrEqual(1, $columnas->count(), 'Lecturas del esquema: '.$columnas->count());
        self::assertTrue($asistencia->contains(fn (string $sql): bool => str_contains($sql, 'for update')));
    }

    private function escenario(int $cantidad): array
    {
        self::assertSame('proserge_app_test', DB::connection()->getDatabaseName());
        $minaId = (string) Str::uuid();
        DB::table('minas')->insert(['id' => $minaId, 'nombre' => 'Mina padron '.$minaId, 'unidad_minera' => 'Prueba', 'estado' => 'ACTIVO']);
        $grupoId = (string) Str::uuid();
        DB::table('grupo_trabajo')->insert([
            'id' => $grupoId, 'fecha' => '2034-01-14', 'servicio' => 'Padron', 'area' => 'Operaciones',
            'horario_salida' => '07:00:00', 'estado' => 'PROGRAMADO', 'destino_tipo' => 'MINA', 'destino_id' => $minaId,
        ]);
        $distribuciones = [];
        for ($i = 0; $i < $cantidad; $i++) {
            $personalId = (string) Str::uuid();
            DB::table('personal')->insert([
                'id' => $personalId, 'dni' => (string) random_int(10000000, 99999999),
                'qr_code' => 'TEST-'.$personalId, 'nombre_completo' => 'Trabajador padron', 'puesto' => 'Tecnico',
            ]);
            $distribuciones[] = $detalle = [
                'id' => (string) Str::uuid(), 'grupo_trabajo_id' => $grupoId, 'personal_id' => $personalId,
                'estado_distribucion' => 'ASIGNADO', 'estado_asistencia' => 'AUSENTE',
                'puesto_asignado_snapshot' => $i === 0 ? 'Puesto operativo' : null,
            ];
            DB::table('grupo_trabajo_detalle')->insert($detalle);
        }
        $grupo = GrupoTrabajo::query()->findOrFail($grupoId);
        // A mine without an RQ remains valid in historical groups.
        $grupo->setRelation('rqMina', new RQMina(['mina_id' => $minaId]));

        return [$grupo, $distribuciones];
    }
}
