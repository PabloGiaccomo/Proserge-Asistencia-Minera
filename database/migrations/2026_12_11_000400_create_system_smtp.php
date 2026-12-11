<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_smtp', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->text('draft')->nullable();
            $table->text('active')->nullable();
        });
        DB::table('system_smtp')->insert(['id' => 1]);

        Schema::create('system_smtp_events', function (Blueprint $table): void {
            $table->id();
            $table->uuid('actor_id')->index();
            $table->string('accion', 28);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_smtp_events');
        Schema::dropIfExists('system_smtp');
    }
};
