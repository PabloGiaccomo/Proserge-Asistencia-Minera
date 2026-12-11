<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spatie_permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('guard_name', 32);
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });

        Schema::create('spatie_roles', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name', 120);
            $table->string('guard_name', 32);
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });

        Schema::create('spatie_model_has_permissions', function (Blueprint $table): void {
            $table->foreignId('permission_id')->constrained('spatie_permissions')->cascadeOnDelete();
            $table->string('model_type');
            $table->uuid('model_id');
            $table->primary(['permission_id', 'model_id', 'model_type'], 'spatie_model_permissions_primary');
            $table->index(['model_id', 'model_type'], 'spatie_model_permissions_lookup');
        });

        Schema::create('spatie_model_has_roles', function (Blueprint $table): void {
            $table->foreignUuid('role_id')->constrained('spatie_roles')->cascadeOnDelete();
            $table->string('model_type');
            $table->uuid('model_id');
            $table->primary(['role_id', 'model_id', 'model_type'], 'spatie_model_roles_primary');
            $table->index(['model_id', 'model_type'], 'spatie_model_roles_lookup');
        });

        Schema::create('spatie_role_has_permissions', function (Blueprint $table): void {
            $table->foreignId('permission_id')->constrained('spatie_permissions')->cascadeOnDelete();
            $table->foreignUuid('role_id')->constrained('spatie_roles')->cascadeOnDelete();
            $table->primary(['permission_id', 'role_id'], 'spatie_role_permissions_primary');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spatie_role_has_permissions');
        Schema::dropIfExists('spatie_model_has_roles');
        Schema::dropIfExists('spatie_model_has_permissions');
        Schema::dropIfExists('spatie_roles');
        Schema::dropIfExists('spatie_permissions');
    }
};
