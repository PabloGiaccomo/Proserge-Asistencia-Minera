<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('epp_entregas')) {
            return;
        }
        Schema::table('epp_entregas', function (Blueprint $table): void {
            if (! Schema::hasColumn('epp_entregas', 'mina_destino_id')) {
                $table->char('mina_destino_id', 36)->nullable();
            }
            if (! Schema::hasColumn('epp_entregas', 'mina_destino_nombre_snapshot')) {
                $table->string('mina_destino_nombre_snapshot')->nullable();
            }
        });
        Schema::table('epp_entregas', function (Blueprint $table): void {
            if (! Schema::hasIndex('epp_entregas', 'idx_epp_destino_fecha')) {
                $table->index(['mina_destino_id', 'fecha_entrega'], 'idx_epp_destino_fecha');
            }
            if (! Schema::hasIndex('epp_entregas', 'idx_epp_personal_destino_fecha')) {
                $table->index(['personal_id', 'mina_destino_id', 'fecha_entrega'], 'idx_epp_personal_destino_fecha');
            }
        });
    }

    public function down(): void
    {
        // Destination and its historical snapshot must survive application rollback.
    }
};
