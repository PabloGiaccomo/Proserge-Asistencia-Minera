<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Routing\Route as RegisteredRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EndpointAuthenticationTest extends TestCase
{
    public function test_api_writes_require_a_bearer_token_except_login(): void
    {
        $writes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RegisteredRoute $route) => str_starts_with($route->uri(), 'api/v1/')
                && $route->uri() !== 'api/v1/auth/login'
                && array_intersect($route->methods(), ['POST', 'PUT', 'PATCH', 'DELETE']) !== []);

        $this->assertNotEmpty($writes);
        foreach ($writes as $route) {
            $this->assertContains('auth.token', $route->gatherMiddleware(), implode('|', $route->methods()).' '.$route->uri());
        }

        $this->postJson('/api/v1/man-power/grupos')->assertUnauthorized();
        $this->putJson('/api/v1/faltas/00000000-0000-4000-8000-000000000001')->assertUnauthorized();
        $this->getJson('/api/v1/health')->assertOk()->assertJsonPath('code', 'HEALTH_OK');
    }

    public function test_web_workbook_downloads_require_a_session(): void
    {
        $this->get(route('personal.export.workers'))->assertRedirectToRoute('login');
        $this->get(route('epps.kardex.download'))->assertRedirectToRoute('login');
    }

    #[DataProvider('catalogReadPaths')]
    public function test_api_catalog_reads_require_a_bearer_token(string $path): void
    {
        $route = Route::getRoutes()->match(Request::create($path));

        $this->assertContains('auth.token', $route->gatherMiddleware());
        $this->getJson($path)
            ->assertUnauthorized()
            ->assertJsonPath('code', 'AUTH_TOKEN_REQUIRED')
            ->assertJsonPath('data', null);
    }

    public static function catalogReadPaths(): array
    {
        return [
            'mine list' => ['/api/v1/catalogos/minas'],
            'mine detail' => ['/api/v1/catalogos/minas/00000000-0000-4000-8000-000000000001'],
            'office list' => ['/api/v1/catalogos/oficinas'],
            'stop list' => ['/api/v1/catalogos/paraderos'],
            'workshop list' => ['/api/v1/catalogos/talleres'],
        ];
    }

    public function test_private_storage_rejects_unsigned_reads_and_uploads(): void
    {
        $disk = Storage::fake('local');
        $existing = 'endpoint-authentication/read.txt';
        $upload = 'endpoint-authentication/upload.txt';
        $disk->put($existing, 'Documento sintético de QA');

        $this->get(route('storage.local', ['path' => $existing]))->assertForbidden();
        $this->call('PUT', route('storage.local.upload', ['path' => $upload]), content: 'Archivo sintético de QA')
            ->assertForbidden();

        $disk->assertMissing($upload);
    }
}
