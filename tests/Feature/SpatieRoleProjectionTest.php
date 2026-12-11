<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\Usuario;
use App\Modules\Seguridad\Models\SpatieUsuario;
use App\Modules\Seguridad\Services\RoleManagementService;
use App\Support\Rbac\PermissionCatalog;
use App\Support\Rbac\PermissionMatrix;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class SpatieRoleProjectionTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('proserge_app_test', DB::connection()->getDatabaseName());
    }

    public function test_comparison_is_read_only_and_import_preserves_effective_permissions(): void
    {
        $primary = $this->role(['personal' => ['ver']]);
        $additional = $this->role(['epps' => ['ver_evidencia']]);
        $inactive = $this->role(['usuarios' => ['asignar']], 'INACTIVO');
        $user = Usuario::create([
            'id' => (string) Str::uuid(),
            'email' => Str::uuid().'@audit.test',
            'password' => 'synthetic-audit-password',
            'rol_id' => $primary->id,
            'estado' => 'ACTIVO',
        ]);
        foreach ([$additional, $inactive] as $role) {
            $user->rolesAdicionales()->attach($role->id, ['id' => (string) Str::uuid(), 'tipo' => 'CARGO']);
        }
        $effective = PermissionMatrix::effectivePermissions($user);

        $this->artisan('roles:spatie-sync')->assertExitCode(1);
        $this->assertDatabaseMissing('spatie_roles', ['id' => $primary->id]);

        $this->artisan('roles:spatie-sync', ['--apply' => true])->assertExitCode(0);
        $this->artisan('roles:spatie-sync')->assertExitCode(0);
        $this->artisan('roles:spatie-sync', ['--apply' => true])->assertExitCode(0);

        $this->assertDatabaseHas('spatie_roles', ['id' => $primary->id, 'name' => $primary->nombre]);
        $projected = SpatieUsuario::findOrFail($user->id);
        $this->assertEqualsCanonicalizing([$primary->id, $additional->id], $projected->roles->pluck('id')->all());
        $expectedGrants = collect($effective)->flatMap(fn (array $actions, string $module) => collect($actions)
            ->filter()->keys()->map(fn (string $action) => $module.'.'.$action))->sort()->values()->all();
        $this->assertSame($expectedGrants, $projected->getAllPermissions()->pluck('name')->sort()->values()->all());
        $this->assertSame($primary->id, $user->fresh()->rol_id);
        $this->assertSame('CARGO', $user->rolesAdicionales()->findOrFail($inactive->id)->pivot->tipo);

        $expected = Permission::findByName('personal.ver', SpatieUsuario::GUARD);
        $wrongGuard = Permission::findOrCreate('personal.ver', 'web');
        DB::table('spatie_role_has_permissions')->where('role_id', $primary->id)
            ->where('permission_id', $expected->id)->update(['permission_id' => $wrongGuard->id]);

        $this->artisan('roles:spatie-sync')->assertExitCode(1);
        $this->artisan('roles:spatie-sync', ['--apply' => true])->assertExitCode(0);
        $this->assertTrue($projected->fresh()->hasPermissionTo('personal.ver'));

        $additional->update(['estado' => 'INACTIVO']);

        $this->artisan('roles:spatie-sync')->assertExitCode(1);
        $this->artisan('roles:spatie-sync', ['--apply' => true])->assertExitCode(0);
        $this->assertFalse($projected->fresh()->hasPermissionTo('epps.ver_evidencia'));
        $this->assertTrue($projected->fresh()->hasPermissionTo('personal.ver'));
    }

    public function test_another_connection_blocks_a_concurrent_import(): void
    {
        $connection = DB::connection();
        config(['database.connections.spatie_test_peer' => $connection->getConfig()]);
        $peer = DB::connection('spatie_test_peer');
        $lock = 'proserge:spatie:'.sha1($connection->getDatabaseName());
        $this->assertSame(1, (int) $peer->scalar('SELECT GET_LOCK(?, 0)', [$lock]));

        try {
            $this->artisan('roles:spatie-sync', ['--apply' => true])
                ->expectsOutput('Hay otra sincronización de roles en curso.')
                ->assertExitCode(1);
        } finally {
            $peer->scalar('SELECT RELEASE_LOCK(?)', [$lock]);
            DB::purge('spatie_test_peer');
        }
    }

    public function test_editing_a_role_updates_spatie_in_the_same_operation(): void
    {
        $role = $this->role(['personal' => ['ver']]);
        $user = Usuario::create([
            'id' => (string) Str::uuid(), 'email' => Str::uuid().'@audit.test',
            'password' => 'synthetic-audit-password', 'rol_id' => $role->id, 'estado' => 'ACTIVO',
        ]);
        $this->artisan('roles:spatie-sync', ['--apply' => true])->assertExitCode(0);
        $this->assertTrue(SpatieUsuario::findOrFail($user->id)->hasPermissionTo('personal.ver'));

        app(RoleManagementService::class)->toggle($role);

        $this->assertFalse(SpatieUsuario::findOrFail($user->id)->hasPermissionTo('personal.ver'));
        $this->artisan('roles:spatie-sync')->assertExitCode(0);
    }

    public function test_assigning_roles_in_bulk_previews_and_adds_each_role_once(): void
    {
        config(['permission.proserge_authorization' => true]);
        $actor = $this->account($this->role(['usuarios' => ['ver', 'asignar']]));
        $primary = $this->role(['inicio' => ['ver']]);
        $first = $this->account($primary);
        $second = $this->account($primary);
        $reader = $this->role(['usuarios' => ['ver']]);
        $exporter = $this->role(['personal' => ['exportar_excel']]);
        $first->rolesAdicionales()->attach($reader->id, ['id' => (string) Str::uuid(), 'tipo' => 'area']);
        $session = ['auth_token' => 'synthetic-web-session', 'user_id' => $actor->id];
        $payload = ['usuarios' => [$first->id, $second->id], 'roles' => [$reader->id, $exporter->id], 'tipo' => 'cargo', 'motivo' => 'Asignación sintética de QA'];

        $excludedRoles = [$this->role(['roles' => ['editar']])];
        foreach (['ADMIN_COPIA_2', 'GERENTE'] as $name) {
            $excludedRoles[] = Rol::firstOrCreate(['nombre' => $name], ['id' => (string) Str::uuid(), 'estado' => 'ACTIVO', 'permisos' => []]);
        }
        foreach ($excludedRoles as $excluded) {
            $this->withSession($session)->from('/usuarios/asignar-roles')
                ->post('/usuarios/asignar-roles/vista-previa', [...$payload, 'roles' => [$excluded->id]])
                ->assertSessionHasErrors('roles');
        }

        $preview = $this->withSession($session)->post('/usuarios/asignar-roles/vista-previa', $payload)->assertOk();
        $preview->assertSee('3 asignaciones por agregar');
        $token = $preview->viewData('preview')['token'];
        $this->assertCount(0, $second->rolesAdicionales()->get());

        $this->post('/usuarios/asignar-roles/confirmar', ['revision' => $token])->assertOk()->assertSee('3 asignaciones agregadas');
        $this->post('/usuarios/asignar-roles/confirmar', ['revision' => $token])->assertOk()->assertSee('3 asignaciones agregadas');
        $this->assertDatabaseCount('usuario_roles_lotes', 1);
        $this->assertSame($primary->id, $second->fresh()->rol_id);
        $this->assertSame('area', $first->rolesAdicionales()->whereKey($reader->id)->firstOrFail()->pivot->tipo);
        $this->assertTrue(SpatieUsuario::findOrFail($second->id)->hasPermissionTo('usuarios.ver'));
        $this->artisan('roles:spatie-sync')->assertExitCode(0);

        $this->withSession(['auth_token' => 'session-without-assign', 'user_id' => $second->id])
            ->post('/usuarios/asignar-roles/confirmar', ['revision' => $token])->assertForbidden();
    }

    public function test_existing_web_session_and_bearer_receive_revocations_with_spatie_enabled(): void
    {
        $role = $this->role(['usuarios' => ['ver']]);
        $account = $this->account($role);
        $this->artisan('roles:spatie-sync', ['--apply' => true])->assertExitCode(0);
        $this->artisan('roles:spatie-sync')->assertExitCode(0);
        config(['permission.proserge_authorization' => true]);

        $token = $this->postJson('/api/v1/auth/login', ['email' => $account->email, 'password' => 'synthetic-audit-password'])
            ->assertOk()->assertJsonPath('data.usuario.permisos_efectivos.usuarios.ver', true)->json('data.access_token');
        $this->withToken($token)->getJson('/api/v1/seguridad/usuarios')->assertOk();
        $this->withSession(['auth_token' => 'synthetic-web-session', 'user_id' => $account->id])->get(route('usuarios.index'))->assertOk();

        app(RoleManagementService::class)->toggle($role);

        $this->withToken($token)->getJson('/api/v1/seguridad/usuarios')->assertForbidden();
        $this->get(route('usuarios.index'))->assertForbidden();
        $this->artisan('roles:spatie-sync')->assertExitCode(0);
    }

    public function test_role_changes_invalidate_a_pending_bulk_preview(): void
    {
        $actor = $this->account($this->role(['usuarios' => ['ver', 'asignar']]));
        $target = $this->account($this->role(['inicio' => ['ver']]));
        $role = $this->role(['usuarios' => ['ver']]);
        $this->withSession(['auth_token' => 'synthetic-web-session', 'user_id' => $actor->id]);
        $preview = $this->post('/usuarios/asignar-roles/vista-previa', [
            'usuarios' => [$target->id], 'roles' => [$role->id], 'tipo' => 'cargo', 'motivo' => 'QA del lote',
        ])->assertOk();

        $role->update(['permisos' => PermissionCatalog::matrixFromSelections(['usuarios' => ['ver', 'eliminar']])]);

        $this->post('/usuarios/asignar-roles/confirmar', ['revision' => $preview->viewData('preview')['token']])
            ->assertRedirect('/usuarios/asignar-roles')->assertSessionHasErrors('revision');
        $this->assertDatabaseMissing('usuario_roles', ['usuario_id' => $target->id, 'rol_id' => $role->id]);
    }

    private function account(Rol $role): Usuario
    {
        return Usuario::create([
            'id' => (string) Str::uuid(), 'email' => Str::uuid().'@audit.test',
            'password' => 'synthetic-audit-password', 'rol_id' => $role->id, 'estado' => 'ACTIVO',
        ]);
    }

    private function role(array $permissions, string $state = 'ACTIVO'): Rol
    {
        return Rol::create([
            'id' => (string) Str::uuid(),
            'nombre' => 'QA-'.Str::random(12),
            'estado' => $state,
            'permisos' => PermissionCatalog::matrixFromSelections($permissions),
        ]);
    }
}
