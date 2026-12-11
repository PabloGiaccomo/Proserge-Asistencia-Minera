<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('rq_mina_actividades', 'ot_obligatorio')) {
            return;
        }

        Schema::table('rq_mina_actividades', function (Blueprint $table): void {
            $table->text('ot_obligatorio')->nullable()->after('ait_trabajo');
        });
    }

    public function down(): void
    {
        Schema::table('rq_mina_actividades', function (Blueprint $table): void {
            $table->dropColumn('ot_obligatorio');
        });
    }
};
