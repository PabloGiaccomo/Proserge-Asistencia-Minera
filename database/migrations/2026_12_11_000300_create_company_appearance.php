<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_appearance', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('nombre', 80);
            $table->string('subtitulo', 100);
            $table->string('acento_claro', 7);
            $table->string('acento_oscuro', 7);
            $table->string('barra', 7);
            $table->char('logo_hash', 64)->nullable();
            $table->string('logo_mime', 32)->nullable();
            $table->longText('logo_data')->nullable();
        });
        DB::table('company_appearance')->insert([
            'id' => 1, 'nombre' => 'Proserge', 'subtitulo' => 'Asistencia Minera',
            'acento_claro' => '#19D3C5', 'acento_oscuro' => '#63E6DC', 'barra' => '#0A223D',
        ]);

        Schema::create('company_appearance_events', function (Blueprint $table): void {
            $table->id();
            $table->uuid('actor_id')->index();
            $table->json('antes');
            $table->json('despues');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_appearance_events');
        Schema::dropIfExists('company_appearance');
    }
};
