<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EppMineDestinationSchemaTest extends TestCase
{
    public function test_additive_migration_preserves_existing_deliveries_and_is_repeatable(): void
    {
        $this->assertSame('proserge_app_test', DB::connection()->getDatabaseName());
        $before = DB::table('epp_entregas')->count();
        $migration = require database_path('migrations/2026_11_23_000100_add_mine_destination_to_epp_entregas.php');
        $migration->up();
        $migration->up();
        $this->assertTrue(Schema::hasColumns('epp_entregas', ['mina_destino_id', 'mina_destino_nombre_snapshot']));
        $this->assertTrue(Schema::hasIndex('epp_entregas', 'idx_epp_destino_fecha'));
        $this->assertTrue(Schema::hasIndex('epp_entregas', 'idx_epp_personal_destino_fecha'));
        $this->assertSame($before, DB::table('epp_entregas')->count());
        $migration->down();
        $this->assertTrue(Schema::hasColumn('epp_entregas', 'mina_destino_id'));
    }
}
