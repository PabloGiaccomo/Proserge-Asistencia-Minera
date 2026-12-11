<?php

namespace Tests\Feature;

use App\Models\Falta;
use App\Models\Usuario;
use App\Modules\Faltas\Services\FaltasService;
use App\Support\Rbac\PermissionCatalog;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FaltasPaginationPerformanceTest extends TestCase
{
    use DatabaseTransactions;

    public static function pages(): array
    {
        return ['primera' => [1], 'intermedia' => [2], 'fuera_de_rango' => [999]];
    }

    #[DataProvider('pages')]
    public function test_tabla_pagina_en_sql_y_dashboard_conserva_totales_y_orden_del_periodo(int $requestedPage): void
    {
        [$actor, $filters] = $this->escenario();
        $filters += ['page' => $requestedPage, 'per_page' => 10];
        $this->assertPageMatchesExistingDashboard($actor, $filters, 'faltas.index');
    }

    public function test_dashboard_independiente_no_exige_permiso_de_listado_y_conserva_scope(): void
    {
        [$actor, $filters] = $this->escenario(dashboardOnly: true);
        $filters += ['page' => 2, 'per_page' => 10, 'estado' => 'ACTIVA'];
        $this->assertPageMatchesExistingDashboard($actor, $filters, 'inicio.dashboard.faltas');
    }

    public function test_filtros_sin_resultados_conservan_pagina_uno_y_dashboard_vacio(): void
    {
        [$actor, $filters] = $this->escenario();
        $filters['buscar'] = 'Sin coincidencias '.$actor->id;
        $filters += ['page' => 999, 'per_page' => 25];
        $this->assertPageMatchesExistingDashboard($actor, $filters, 'faltas.index');
    }

    public function test_paginas_consecutivas_con_fechas_iguales_no_repiten_ni_omiten_filas(): void
    {
        [$actor, $filters] = $this->escenario();
        DB::table('faltas')->where('descripcion', 'Pagina '.$filters['buscar'])
            ->where('fecha', '>=', $filters['fecha_desde'])->update(['fecha' => '2034-03-31']);
        $service = app(FaltasService::class);
        $expected = $service->list($actor, $filters)->pluck('id')->sortDesc()->take(20)->values()->all();
        $actual = [];
        foreach ([1, 2] as $page) {
            $result = $service->pageDataForUser($actor, $filters + ['page' => $page, 'per_page' => 10]);
            array_push($actual, ...$result['data']->pluck('id')->all());
        }

        self::assertSame($expected, $actual, 'Los empates por fecha deben ordenarse por id descendente.');
        self::assertCount(20, array_unique($actual));
        $this->assertPageMatchesExistingDashboard($actor, $filters + ['page' => 2, 'per_page' => 10], 'faltas.index');
    }

    public function test_mil_faltas_con_textos_largos_reducen_memoria_sin_hidratar_el_periodo(): void
    {
        [$actor, $filters] = $this->escenario();
        $service = app(FaltasService::class);
        $visibleId = $service->list($actor, $filters)->first()->id;
        $source = (array) DB::table('faltas')->where('id', $visibleId)->first();
        $source['observaciones'] = str_repeat('Detalle operativo ', 512);
        $batch = [];
        for ($i = 0; $i < 945; $i++) {
            $batch[] = array_replace($source, ['id' => (string) Str::uuid()]);
            if (count($batch) === 105) {
                DB::table('faltas')->insert($batch);
                $batch = [];
            }
        }
        unset($batch, $source);
        $service->pageDataForUser($actor, $filters);
        gc_collect_cycles();
        memory_reset_peak_usage();
        $initial = memory_get_usage();
        $old = $service->dashboard($service->list($actor, $filters));
        $oldPeak = memory_get_peak_usage() - $initial;
        gc_collect_cycles();
        memory_reset_peak_usage();
        $initial = memory_get_usage();
        $page = $service->pageDataForUser($actor, $filters);
        $newPeak = memory_get_peak_usage() - $initial;

        self::assertSame(1000, $old['summary']['total']);
        self::assertSame($old, $page['dashboard']);
        self::assertCount(10, $page['data']);
        self::assertLessThan($oldPeak / 2, $newPeak, 'Memoria adicional antes='.$oldPeak.' despues='.$newPeak);
        if (getenv('FALTAS_PERF_METRICS') === '1') {
            fwrite(STDERR, 'Faltas memoria adicional: antes='.$oldPeak.' despues='.$newPeak.PHP_EOL);
        }
    }

    private function assertPageMatchesExistingDashboard(Usuario $actor, array $filters, string $route): void
    {
        $service = app(FaltasService::class);
        $items = $route === 'faltas.index' ? $service->list($actor, $filters) : $service->listForDashboard($actor, $filters);
        $dashboard = $service->dashboard($items);
        $total = $items->count();
        $perPage = $filters['per_page'];
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($filters['page'], $lastPage);
        $expectedRows = $items->slice(($page - 1) * $perPage, $perPage)->values()->toArray();
        $expectedPagination = [
            'page' => $page, 'per_page' => $perPage, 'total' => $total, 'last_page' => $lastPage,
            'from' => $total === 0 ? 0 : (($page - 1) * $perPage) + 1,
            'to' => min($page * $perPage, $total),
        ];
        $hydrated = 0;
        Falta::retrieved(function () use (&$hydrated): void {
            $hydrated++;
        });
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $this->withSession(['auth_token' => 'synthetic', 'user_id' => $actor->id, 'user' => ['id' => $actor->id]])
                ->get(route($route, $filters))
                ->assertOk()
                ->assertViewHas('dashboard', fn (array $actual): bool => $actual === $dashboard)
                ->assertViewHas('pagination', $expectedPagination)
                ->assertViewHas('data', fn ($data): bool => $data->toArray() === $expectedRows);
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        self::assertLessThanOrEqual($perPage, $hydrated, 'Solo deben hidratarse las filas de la pagina: '.$hydrated);
        if ($total > 0) {
            self::assertTrue(collect($queries)->contains(fn (array $query): bool => str_contains($query['query'], '`faltas`')
                && str_contains(strtolower($query['query']), 'limit '.$perPage)), 'La pagina debe limitarse en SQL.');
        }
    }

    private function escenario(bool $dashboardOnly = false): array
    {
        self::assertSame('proserge_app_test', DB::connection()->getDatabaseName());
        $token = (string) Str::uuid();
        $role = (string) Str::uuid();
        DB::table('roles')->insert([
            'id' => $role, 'nombre' => 'PAGINA_'.Str::random(8), 'estado' => 'ACTIVO',
            'permisos' => json_encode(PermissionCatalog::matrixFromSelections([
                'faltas' => $dashboardOnly ? ['dashboards'] : ['ver', 'dashboards'],
            ])),
        ]);
        $workers = [];
        for ($i = 0; $i < 11; $i++) {
            $workers[] = $person = (string) Str::uuid();
            DB::table('personal')->insert([
                'id' => $person, 'dni' => (string) random_int(10000000, 99999999), 'qr_code' => 'TEST-'.$person,
                'nombre_completo' => $i === 0 ? '' : 'Trabajador pagina '.$i, 'puesto' => 'Tecnico',
            ]);
        }
        $user = (string) Str::uuid();
        DB::table('usuarios')->insert([
            'id' => $user, 'email' => $user.'@test.local', 'password' => 'unused', 'rol_id' => $role,
            'personal_id' => $workers[0], 'estado' => 'ACTIVO',
        ]);
        $mine = (string) Str::uuid();
        $otherMine = (string) Str::uuid();
        $hiddenMine = (string) Str::uuid();
        foreach ([$mine, $otherMine, $hiddenMine] as $mineId) {
            DB::table('minas')->insert(['id' => $mineId, 'nombre' => 'Destino repetido', 'unidad_minera' => 'Prueba', 'estado' => 'ACTIVO']);
        }
        foreach ([$mine, $otherMine] as $scope) {
            DB::table('usuario_mina_scope')->insert(['id' => (string) Str::uuid(), 'usuario_id' => $user, 'mina_id' => $scope]);
        }
        $taller = (string) Str::uuid();
        $oficina = (string) Str::uuid();
        DB::table('talleres')->insert(['id' => $taller, 'nombre' => 'Destino repetido', 'estado' => 'ACTIVO']);
        DB::table('oficinas')->insert(['id' => $oficina, 'nombre' => 'destino repetido', 'estado' => 'ACTIVO']);
        $destinations = [['MINA', $mine], ['MINA', $otherMine], ['TALLER', $taller], ['OFICINA', $oficina], ['TALLER', null]];
        $states = ['ACTIVA', 'activa', 'CORREGIDA', 'corregida', 'ANULADA', 'anulada', '', '0', 'ACTIVA '];
        $rows = [];
        for ($i = 0; $i < 55; $i++) {
            [$type, $destination] = $destinations[$i % count($destinations)];
            $rows[] = [
                'id' => (string) Str::uuid(), 'trabajador_id' => $workers[$i % count($workers)],
                'registrada_por_id' => $workers[0], 'fecha' => CarbonImmutable::parse('2034-03-31')->subDays($i)->toDateString(),
                'motivo' => 'INASISTENCIA_ASISTENCIA', 'descripcion' => 'Pagina '.$token,
                'estado' => $states[$i % count($states)], 'destino_tipo' => $type, 'destino_id' => $destination,
            ];
        }
        $rows[] = array_replace($rows[0], ['id' => (string) Str::uuid(), 'destino_id' => $hiddenMine, 'fecha' => '2034-03-31']);
        $rows[] = array_replace($rows[0], ['id' => (string) Str::uuid(), 'fecha' => '2033-01-01']);
        DB::table('faltas')->insert($rows);

        return [Usuario::query()->findOrFail($user), ['fecha_desde' => '2034-02-01', 'fecha_hasta' => '2034-03-31', 'buscar' => $token]];
    }
}
