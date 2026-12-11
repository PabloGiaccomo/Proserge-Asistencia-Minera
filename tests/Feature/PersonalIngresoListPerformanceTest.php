<?php

namespace Tests\Feature;

use App\Models\Personal;
use App\Models\PersonalIngreso;
use App\Modules\Personal\Services\PersonalIngresoService;
use App\Modules\Personal\Support\PersonalIngresoPurpose;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PersonalIngresoListPerformanceTest extends TestCase
{
    use DatabaseTransactions;

    public static function volumes(): array
    {
        return [[1], [10], [100]];
    }

    #[DataProvider('volumes')]
    public function test_listing_does_not_load_worker_histories_or_repeat_schema_lookup(int $volume): void
    {
        $this->assertSame('proserge_app_test', DB::connection()->getDatabaseName());
        $marker = 'LIST'.Str::upper(Str::random(12));
        $ids = [];
        foreach (range(1, $volume) as $index) {
            $number = (string) random_int(10000000, 99999999);
            $person = $this->person($number, $marker.' '.$index);
            $ingreso = $this->ingreso($number);
            $ids[$ingreso->id] = $person->id;
        }

        DB::enableQueryLog();
        DB::flushQueryLog();
        try {
            $rows = app(PersonalIngresoService::class)->list(['search' => $marker]);
            $queries = collect(DB::getQueryLog())->pluck('query');
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
        $this->assertCount($volume, $rows);
        foreach ($rows as $row) {
            $this->assertSame($ids[$row->id], $row->personal_existente_id);
            $this->assertSame($ids[$row->id], $row->personalExistente->id);
            $this->assertDatabaseHas('personal_ingresos', ['id' => $row->id, 'personal_existente_id' => $ids[$row->id]]);
        }
        $histories = $queries->filter(fn (string $sql): bool => preg_match('/from `(personal_fichas|personal_contratos|personal_contrato_datos)`/', $sql) === 1);
        $metadata = $queries->filter(fn (string $sql): bool => str_contains($sql, 'information_schema.columns'));
        $this->assertCount(0, $histories, 'El listado no necesita fichas, contratos ni datos contractuales completos.');
        $this->assertLessThanOrEqual(1, $metadata->count(), 'La misma columna se inspecciona como maximo una vez por listado.');
    }

    public function test_listing_keeps_document_normalization_existing_update_link_and_individual_history(): void
    {
        $marker = 'DOC'.Str::upper(Str::random(12));
        $dni = $this->person('00123456', $marker.' DNI');
        $ce = $this->person('ZX-123456', $marker.' CE');
        $first = $this->ingreso('123456.0');
        $second = $this->ingreso('zx-123456', ['tipo_documento' => 'CE', 'datos_json' => ['tipo_documento' => 'Carné de extranjería', 'numero_documento' => ' zx-123456 ']]);
        $update = $this->ingreso('123456.0', ['proposito' => PersonalIngresoPurpose::ACTUALIZACION, 'personal_existente_id' => $ce->id]);
        $service = app(PersonalIngresoService::class);
        $rows = $service->list(['search' => $marker])->keyBy('id');
        $this->assertSame($dni->id, $rows[$first->id]->personal_existente_id);
        $this->assertSame($ce->id, $rows[$second->id]->personal_existente_id);
        $this->assertSame($ce->id, $rows[$update->id]->personal_existente_id);
        $this->assertCount(3, $rows);
        // The individual review still receives the full lookup projection when linking a worker.
        $individual = $service->findOrFail($this->ingreso('123456.0')->id);
        foreach (['fichaColaborador', 'contratosLaborales', 'contratoDatos'] as $relation) {
            $this->assertTrue($individual->personalExistente->relationLoaded($relation));
        }
    }

    private function person(string $number, string $name): Personal
    {
        return Personal::query()->create([
            'id' => (string) Str::uuid(), 'dni' => $number, 'numero_documento' => $number,
            'estado' => 'CESADO', 'nombre_completo' => $name, 'puesto' => 'Operario', 'qr_code' => (string) Str::uuid(),
        ]);
    }

    private function ingreso(string $number, array $overrides = []): PersonalIngreso
    {
        return PersonalIngreso::query()->create(array_replace([
            'id' => (string) Str::uuid(), 'tipo_documento' => 'DNI', 'numero_documento' => $number,
            'estado' => PersonalIngreso::ESTADO_RECIBIDA, 'submitted_at' => now(),
            'datos_json' => ['tipo_documento' => 'DNI', 'numero_documento' => $number],
        ], $overrides));
    }
}
