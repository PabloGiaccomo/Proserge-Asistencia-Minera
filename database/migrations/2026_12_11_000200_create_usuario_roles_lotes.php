<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuario_roles_lotes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('actor_id')->index();
            $table->string('origen', 64);
            $table->string('motivo', 240);
            $table->json('seleccion');
            $table->json('asignaciones');
            $table->json('resultado');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuario_roles_lotes');
    }
};
