<?php

namespace Tests\Feature;

use App\Support\Rbac\PermissionCatalog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class UsuarioIndexPaginationTest extends TestCase
{
    use DatabaseTransactions {
        beginDatabaseTransaction as private beginIsolatedTransaction;
    }

    public function beginDatabaseTransaction(): void
    {
        if (config('database.connections.mysql.database') !== 'proserge_app_test') {
            throw new \RuntimeException('Isolated test database required.');
        }
        $this->beginIsolatedTransaction();
    }

    public function test_user_index_bounds_rows_and_preserves_filters_and_stable_order(): void
    {
        $role = (string) Str::uuid();
        $actor = (string) Str::uuid();
        $prefix = 'paging-'.Str::lower(Str::random(12));
        DB::table('roles')->insert([
            'id' => $role, 'nombre' => 'PAGING_'.$role, 'estado' => 'ACTIVO',
            'permisos' => json_encode(PermissionCatalog::matrixFromSelections(['usuarios' => ['ver']])),
        ]);
        DB::table('usuarios')->insert([
            'id' => $actor, 'email' => $actor.'@test.local', 'password' => bcrypt('test-only'),
            'rol_id' => $role, 'estado' => 'ACTIVO',
        ]);
        foreach (range(1, 42) as $index) {
            DB::table('usuarios')->insert([
                'id' => (string) Str::uuid(), 'email' => $prefix.'-'.$index.'@test.local',
                'password' => 'test-only', 'rol_id' => $role,
                'estado' => $index <= 40 ? 'ACTIVO' : 'INACTIVO',
                'created_at' => '2026-06-01 12:00:00',
            ]);
        }
        $this->withSession(['auth_token' => 'pagination-test', 'user_id' => $actor, 'user' => ['id' => $actor]]);
        $url = route('usuarios.index', ['search' => $prefix, 'estado' => 'ACTIVO']);
        $first = $this->get($url)->assertOk()->viewData('usuarios');
        $this->assertInstanceOf(LengthAwarePaginator::class, $first);
        $this->assertSame(40, $first->total());
        $this->assertCount(25, $first->items());
        $this->assertStringContainsString('search='.$prefix, $first->nextPageUrl());
        $this->assertStringContainsString('estado=ACTIVO', $first->nextPageUrl());
        $second = $this->get($first->nextPageUrl())->assertOk()->viewData('usuarios');
        $this->assertCount(15, $second->items());
        $this->assertSame([], array_values(array_intersect(
            collect($first->items())->pluck('id')->all(), collect($second->items())->pluck('id')->all(),
        )));
        $expected = DB::table('usuarios')->where('email', 'like', $prefix.'%')->where('estado', 'ACTIVO')
            ->orderByDesc('created_at')->orderByDesc('id')->pluck('id')->all();
        $this->assertSame($expected, [...collect($first->items())->pluck('id'), ...collect($second->items())->pluck('id')]);
        $this->get(route('usuarios.index', ['search' => $prefix.'-absent']))->assertOk()
            ->assertViewHas('usuarios', fn ($rows) => $rows->total() === 0);
        $this->get(route('usuarios.index', ['search' => $prefix.'-1@ PAGING_'.$role]))->assertOk()
            ->assertViewHas('usuarios', fn ($rows) => $rows->total() === 1 && $rows->first()->email === $prefix.'-1@test.local');
        $this->get(route('usuarios.index', ['search' => $prefix.'_%']))->assertOk()
            ->assertViewHas('usuarios', fn ($rows) => $rows->total() === 0);
        $this->get(route('usuarios.index', ['search' => $prefix, 'page' => '-1']))->assertSessionHasErrors('page');
    }
}
