<?php

namespace Tests\Feature;

use App\Models\GrupoTrabajo;
use App\Models\ParadaHerramientaGrupo;
use App\Models\RQMinaPlan;
use App\Models\Usuario;
use App\Modules\ParadaHerramientas\Services\ParadaHerramientaService;
use App\Modules\Transporte\Services\TransportePlanningService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ResourceListingPerformanceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_listing_counts_groups_without_queries_or_hydration_per_list(): void
    {
        [$actor, $mine] = $this->context();
        $first = $this->parada($mine, $actor->id, 'Primera', 2, 4);
        $service = app(ParadaHerramientaService::class);
        $service->listParadas($actor); // Warm role metadata independently of row count.
        [$small, $smallQueries] = $this->measure(fn () => $service->listParadas($actor));
        $this->assertSame(2, $small->keyBy('rq_mina_id')[$first]['grupos_count']);

        for ($index = 0; $index < 11; $index++) {
            $this->parada($mine, $actor->id, 'Adicional '.$index, 3, 4);
        }

        $hydrated = 0;
        GrupoTrabajo::retrieved(function () use (&$hydrated): void {
            $hydrated++;
        });
        ParadaHerramientaGrupo::retrieved(function () use (&$hydrated): void {
            $hydrated++;
        });
        [$large, $largeQueries] = $this->measure(fn () => $service->listParadas($actor));
        if (getenv('PROFILE_RESOURCE_QUERIES')) {
            $samples = [];
            for ($iteration = 0; $iteration < 30; $iteration++) {
                $started = hrtime(true);
                $service->listParadas($actor);
                $samples[] = (hrtime(true) - $started) / 1e6;
            }
            sort($samples);
            fwrite(STDERR, json_encode(['queries_1' => $smallQueries, 'queries_12' => $largeQueries, 'group_models_per_call' => $hydrated / 31, 'warm_samples' => 30, 'median_ms' => ($samples[14] + $samples[15]) / 2, 'p95_ms' => $samples[28], 'min_ms' => $samples[0], 'max_ms' => $samples[29]]).PHP_EOL);
        }
        $this->assertCount(12, $large);
        $this->assertSame($smallQueries, $largeQueries, 'Listing queries must remain constant when lists grow from 1 to 12.');
        $this->assertSame(0, $hydrated, 'Counts must not hydrate tool or work groups.');
    }

    public function test_listing_preserves_empty_list_fallback_filters_and_mine_scope(): void
    {
        [$actor, $mine] = $this->context();
        $withList = $this->parada($mine, $actor->id, 'Con lista', 3, 5);
        $emptyList = $this->parada($mine, $actor->id, 'Lista vacia', 0, 5);
        $withoutList = $this->parada($mine, $actor->id, 'Sin lista', null, 4);
        $withoutGroups = $this->parada($mine, $actor->id, 'Sin grupos', null, 0);
        [, $otherMine] = $this->context();
        $hidden = $this->parada($otherMine, $actor->id, 'Fuera de alcance', 8, 1);
        $service = app(ParadaHerramientaService::class);

        $rows = $service->listParadas($actor)->keyBy('rq_mina_id');
        $this->assertCount(4, $rows);
        $this->assertSame(3, $rows[$withList]['grupos_count']);
        $this->assertSame(0, $rows[$emptyList]['grupos_count']);
        $this->assertSame(4, $rows[$withoutList]['grupos_count']);
        $this->assertSame(0, $rows[$withoutGroups]['grupos_count']);
        $this->assertFalse($rows->has($hidden));
        $this->assertFalse($rows[$withList]['puede_actualizar_pedido']);
        $this->assertSame([$withList], $service->listParadas($actor, ['q' => 'Con lista'])->pluck('rq_mina_id')->all());
        $this->assertEqualsCanonicalizing([$withList, $emptyList], $service->listParadas($actor, ['estado_lista' => 'BORRADOR'])->pluck('rq_mina_id')->all());
        $this->assertEqualsCanonicalizing([$withoutList, $withoutGroups], $service->listParadas($actor, ['estado_lista' => 'PENDIENTE'])->pluck('rq_mina_id')->all());
    }

    public function test_transport_context_hydrates_only_plans_of_selected_parada(): void
    {
        [$actor, $mine] = $this->context();
        $selected = $this->parada($mine, $actor->id, 'Seleccionada', null, 1);
        $other = $this->parada($mine, $actor->id, 'Otra parada', null, 1);
        $selectedPlan = (string) Str::uuid();
        foreach ([$selected, $other] as $parada) {
            for ($index = 0; $index < ($parada === $selected ? 1 : 12); $index++) {
                DB::table('rq_mina_planes')->insert(['id' => $parada === $selected ? $selectedPlan : (string) Str::uuid(), 'rq_mina_id' => $parada, 'codigo' => 'PLAN-'.$index, 'nombre' => 'Plan '.$index, 'version' => $index + 1, 'estado' => 'VIGENTE', 'fecha_inicio' => today()->addDays(12), 'fecha_fin' => today()->addDays(14)]);
            }
        }
        $hydrated = [];
        RQMinaPlan::retrieved(function (RQMinaPlan $plan) use (&$hydrated): void {
            $hydrated[] = $plan->rq_mina_id;
        });
        $data = app(TransportePlanningService::class)->buildContext($actor, ['rq_mina_id' => $selected, 'fecha' => today()->addDays(12)->toDateString()]);

        $this->assertEqualsCanonicalizing([$selected, $other], array_column($data['paradas'], 'id'));
        $this->assertSame($selected, $data['selected']['rq_mina_id']);
        $this->assertSame([$selectedPlan], array_column($data['plans'], 'id'));
        $this->assertFalse($data['can_create']);
        $this->assertSame([$selected], $hydrated, 'The parada selector must not hydrate plans that only the selected context uses.');
    }

    private function context(): array
    {
        $this->assertSame('proserge_app_test', DB::connection()->getDatabaseName());
        $role = (string) Str::uuid();
        $mine = (string) Str::uuid();
        $user = (string) Str::uuid();
        DB::table('roles')->insert(['id' => $role, 'nombre' => 'LECTOR '.Str::uuid(), 'estado' => 'ACTIVO', 'permisos' => json_encode(['herramientas' => ['ver' => true]])]);
        DB::table('minas')->insert(['id' => $mine, 'nombre' => 'Mina rendimiento '.Str::uuid(), 'unidad_minera' => 'PRUEBA', 'estado' => 'ACTIVO']);
        DB::table('usuarios')->insert(['id' => $user, 'email' => Str::uuid().'@test.local', 'password' => bcrypt('secret123'), 'rol_id' => $role, 'estado' => 'ACTIVO']);
        DB::table('usuario_mina_scope')->insert(['id' => (string) Str::uuid(), 'usuario_id' => $user, 'mina_id' => $mine]);

        return [Usuario::query()->with(['rol', 'rolesAdicionales'])->findOrFail($user), $mine];
    }

    private function parada(string $mine, string $actor, string $area, ?int $toolGroups, int $workGroups): string
    {
        $id = (string) Str::uuid();
        DB::table('rq_mina')->insert(['id' => $id, 'mina_id' => $mine, 'destino_tipo' => 'MINA', 'destino_id' => $mine, 'destino_nombre' => 'Mina prueba', 'area' => $area, 'fecha_inicio' => today()->addDays(12), 'fecha_fin' => today()->addDays(14), 'estado' => 'ENVIADO', 'created_by_usuario_id' => $actor]);
        for ($index = 0; $index < $workGroups; $index++) {
            DB::table('grupo_trabajo')->insert(['id' => (string) Str::uuid(), 'rq_mina_id' => $id, 'fecha' => today()->addDays(12), 'servicio' => 'Grupo '.$index, 'area' => $area, 'turno' => 'DIA', 'horario_salida' => '07:00:00']);
        }
        if ($toolGroups !== null) {
            $list = (string) Str::uuid();
            DB::table('parada_herramienta_listas')->insert(['id' => $list, 'rq_mina_id' => $id, 'anio_iso' => 2026, 'semana_iso' => 48, 'fecha_limite_envio' => today()->addDays(5), 'estado' => 'BORRADOR']);
            for ($index = 0; $index < $toolGroups; $index++) {
                DB::table('parada_herramienta_grupos')->insert(['id' => (string) Str::uuid(), 'lista_id' => $list, 'nombre' => 'Grupo '.$index, 'orden' => $index]);
            }
        }

        return $id;
    }

    private function measure(callable $operation): array
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $rows = $operation();

            return [$rows, count(DB::getQueryLog())];
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    }
}
