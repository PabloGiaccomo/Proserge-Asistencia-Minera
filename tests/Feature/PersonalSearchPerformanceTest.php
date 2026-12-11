<?php

namespace Tests\Feature;

use App\Models\Personal;
use App\Modules\Personal\Services\PersonalService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Tests\TestCase;

class PersonalSearchPerformanceTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('proserge_app_test', DB::connection()->getDatabaseName());
        $this->withoutMiddleware();
    }

    public function test_live_search_renders_only_rows_and_does_not_reload_form_catalogs(): void
    {
        $worker = $this->worker('JOHN '.Str::random(12));
        $fullViews = 0;
        View::composer('personal.index', function () use (&$fullViews): void {
            $fullViews++;
        });
        DB::enableQueryLog();
        DB::flushQueryLog();
        try {
            $response = $this->getJson(route('personal.index', ['ids' => [$worker->id], 'q' => 'joh']));
            $queries = collect(DB::getQueryLog())->pluck('query');
        } finally {
            DB::disableQueryLog();
        }
        $response->assertOk()->assertJsonPath('pagination.total', 1);
        $this->assertStringContainsString($worker->id, $response->json('html'));
        $this->assertStringNotContainsString('<script', $response->json('html'));
        $this->assertSame(0, $fullViews, 'Searching must not render the full page and its modals/layout.');
        $this->assertCount(0, $queries->filter(fn ($sql) => preg_match('/from `(oficinas|talleres|personal_puestos)`/', $sql)));
        $this->assertLessThanOrEqual(2, $queries->filter(fn ($sql) => str_contains($sql, 'information_schema.columns'))->count());
    }

    public function test_search_inspects_personal_columns_once_and_keeps_substring_and_mine_matches(): void
    {
        $marker = 'Search'.Str::random(10);
        $nameMatch = $this->worker('XX'.$marker.'YY');
        $mineMatch = $this->worker('UNRELATED WORKER');
        $excluded = $this->worker('DIFFERENT WORKER');
        $mineId = (string) Str::uuid();
        DB::table('minas')->insert([
            'id' => $mineId, 'nombre' => $marker, 'unidad_minera' => $marker,
            'estado' => 'ACTIVO', 'ubicacion' => '', 'link_ubicacion' => '', 'color' => '#0d9488',
        ]);
        DB::table('personal_mina')->insert([
            'id' => (string) Str::uuid(), 'personal_id' => $mineMatch->id, 'mina_id' => $mineId,
            'estado' => 'HABILITADO', 'activo' => true,
        ]);
        DB::enableQueryLog();
        DB::flushQueryLog();
        try {
            $ids = app(PersonalService::class)->buildFilteredQuery([
                'ids' => [$nameMatch->id, $mineMatch->id, $excluded->id], 'q' => strtolower($marker),
            ])->pluck('personal.id')->all();
            $queries = collect(DB::getQueryLog())->pluck('query');
        } finally {
            DB::disableQueryLog();
        }
        $this->assertEqualsCanonicalizing([$nameMatch->id, $mineMatch->id], $ids);
        $this->assertLessThanOrEqual(1, $queries->filter(fn ($sql) => str_contains($sql, 'information_schema.columns'))->count());
        $personalSql = $queries->first(fn ($sql) => str_contains($sql, 'from `personal`'));
        $this->assertStringNotContainsString('join `minas`', $personalSql, 'Mine text must be resolved once, not joined per candidate in the count and page queries.');
    }

    public function test_operational_filters_bound_model_batches_and_keep_totals_pages_and_blacklist_exception(): void
    {
        $marker = 'BATCH'.Str::random(12);
        $ids = [];
        foreach (range(1, 215) as $index) {
            $worker = $this->worker($marker.' '.sprintf('%03d', $index));
            $ids[] = $worker->id;
        }
        $blacklisted = $this->worker($marker.' BLACKLIST');
        $blacklisted->forceFill(['estado' => 'CESADO', 'en_lista_negra' => true])->save();
        $ids[] = $blacklisted->id;

        DB::enableQueryLog();
        DB::flushQueryLog();
        try {
            $response = $this->getJson(route('personal.index', [
                'ids' => $ids, 'q' => $marker, 'estado' => 'INACTIVO', 'page' => 999, 'per_page' => 25,
            ]));
            $queries = collect(DB::getQueryLog())->pluck('query');
        } finally {
            DB::disableQueryLog();
        }
        $response->assertOk()->assertJsonPath('pagination.total', 216)
            ->assertJsonPath('pagination.currentPage', 9)->assertJsonPath('pagination.from', 201)
            ->assertJsonPath('pagination.to', 216);
        $this->assertSame(16, substr_count($response->json('html'), 'class="js-person-row '));
        $this->assertStringContainsString($blacklisted->id, $response->json('html'));
        $modelQueries = $queries->filter(fn ($sql) => str_contains($sql, 'select `personal`.* from `personal`'));
        $this->assertGreaterThanOrEqual(2, $modelQueries->count(), 'Do not hydrate every matching worker in one collection.');
        foreach ($modelQueries as $sql) {
            $this->assertStringContainsString('`personal`.`id` in', $sql);
        }
    }

    private function worker(string $name): Personal
    {
        return Personal::query()->create([
            'id' => (string) Str::uuid(), 'dni' => (string) random_int(10000000, 99999999),
            'nombre_completo' => $name, 'estado' => 'INACTIVO', 'puesto' => 'OPERARIO',
            'ocupacion' => '', 'contrato' => 'FIJO', 'es_supervisor' => false,
            'qr_code' => 'SEARCH-'.Str::uuid(),
        ]);
    }
}
