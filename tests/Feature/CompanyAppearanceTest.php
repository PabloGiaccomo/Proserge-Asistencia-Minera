<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\Usuario;
use App\Support\Rbac\PermissionCatalog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Tests\TestCase;

class CompanyAppearanceTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('proserge_app_test', DB::connection()->getDatabaseName());
    }

    public function test_appearance_requires_permission_and_updates_the_public_brand(): void
    {
        $data = ['nombre' => 'Cordillera QA', 'subtitulo' => 'Operaciones', 'acento_claro' => '#4e38a1', 'acento_oscuro' => '#a897ff', 'barra' => '#25224a'];
        $this->withSession($this->sessionFor(['apariencia' => ['ver']]))->get('/configuracion/apariencia')->assertOk();
        $this->put('/configuracion/apariencia', $data)->assertForbidden();
        $session = $this->sessionFor(['apariencia' => ['ver', 'actualizar']]);
        $this->withSession($session)->put('/configuracion/apariencia', [...$data, 'barra' => 'red'])->assertSessionHasErrors('barra');
        $logo = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jGdQAAAAASUVORK5CYII=', true);
        $upload = UploadedFile::fake()->createWithContent('logo.png', $logo);
        $this->put('/configuracion/apariencia', [...$data, 'logo' => $upload])->assertRedirect('/configuracion/apariencia');
        $this->assertDatabaseHas('company_appearance_events', ['actor_id' => $session['user_id']]);
        $this->assertDatabaseHas('company_appearance', ['id' => 1, 'nombre' => 'Cordillera QA', 'acento_claro' => '#4E38A1']);
        $this->flushSession();
        $this->get('/login')->assertOk()->assertSee('Cordillera QA')->assertSee('#4E38A1');
        $this->get(route('appearance.logo', hash('sha256', $logo)))->assertOk()->assertHeader('Content-Type', 'image/png')->assertContent($logo);
        $this->get(route('appearance.logo', str_repeat('a', 64)))->assertNotFound();
    }

    private function sessionFor(array $permissions): array
    {
        $role = Rol::create([
            'id' => (string) Str::uuid(), 'nombre' => 'QA-'.Str::random(12), 'estado' => 'ACTIVO',
            'permisos' => PermissionCatalog::matrixFromSelections($permissions),
        ]);
        $account = Usuario::create([
            'id' => (string) Str::uuid(), 'email' => Str::uuid().'@audit.test', 'password' => 'synthetic-user-password',
            'rol_id' => $role->id, 'estado' => 'ACTIVO',
        ]);

        return ['auth_token' => 'synthetic-web-session', 'user_id' => $account->id];
    }

    public function test_smtp_keeps_the_secret_and_activates_only_the_tested_configuration(): void
    {
        config(['mail.approved_smtp_hosts' => ['smtp.qa.test'], 'mail.smtp_test_recipient' => 'captura@qa.test']);
        $session = $this->sessionFor(['smtp' => ['ver', 'actualizar', 'probar']]);
        $this->withSession($session);
        $data = ['host' => 'smtp.qa.test', 'port' => 587, 'scheme' => 'smtp', 'username' => 'qa',
            'password' => 'synthetic-smtp-password', 'from_address' => 'sistema@qa.test', 'from_name' => 'Sistema QA'];

        $this->put('/configuracion/smtp', [...$data, 'host' => 'otro.qa.test'])->assertSessionHasErrors('host');
        $this->put('/configuracion/smtp', $data)->assertRedirect('/configuracion/smtp');
        $row = DB::table('system_smtp')->where('id', 1)->first();
        $this->assertStringNotContainsString($data['password'], $row->draft);
        $this->assertNull($row->active);
        $this->get('/configuracion/smtp')->assertOk()->assertDontSee($data['password']);
        $this->put('/configuracion/smtp', [...$data, 'password' => ''])->assertRedirect('/configuracion/smtp');
        $draft = DB::table('system_smtp')->where('id', 1)->value('draft');
        $this->assertSame($data['password'], json_decode(Crypt::decryptString($draft), true)['password']);

        $mailer = \Mockery::mock(\Illuminate\Mail\Mailer::class);
        $mailer->shouldReceive('alwaysFrom')->twice()->with('sistema@qa.test', 'Sistema QA');
        $mailer->shouldReceive('raw')->twice()->andReturn(null, \Mockery::mock(\Illuminate\Mail\SentMessage::class));
        $manager = \Mockery::mock(\Illuminate\Mail\MailManager::class);
        $manager->shouldReceive('build')->twice()->with(\Mockery::on(fn ($config) => $config['host'] === 'smtp.qa.test' && $config['require_tls']))->andReturn($mailer);
        $this->app->instance('mail.manager', $manager);
        $this->post('/configuracion/smtp/probar')->assertSessionHasErrors('smtp');
        $this->assertNull(DB::table('system_smtp')->where('id', 1)->value('active'));
        $this->post('/configuracion/smtp/probar')->assertRedirect('/configuracion/smtp');
        $this->assertSame($draft, DB::table('system_smtp')->where('id', 1)->value('active'));
        $this->assertDatabaseHas('system_smtp_events', ['actor_id' => $session['user_id'], 'accion' => 'ACTIVADO']);
    }
}
