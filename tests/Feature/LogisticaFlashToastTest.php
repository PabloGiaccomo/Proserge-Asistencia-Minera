<?php

namespace Tests\Feature;

use App\Modules\Epps\Services\EppService;
use App\Modules\Logistica\Services\LogisticaDashboardService;
use App\Support\Rbac\PermissionCatalog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class LogisticaFlashToastTest extends TestCase
{
    use DatabaseTransactions;

    public function test_success_is_one_toast_in_embedded_and_standalone_epp_views(): void
    {
        $this->assertSame('proserge_app_test', DB::connection()->getDatabaseName());
        $message = 'Movimiento registrado con firma del trabajador. La evidencia esta disponible en el Kardex.';
        session(['success' => $message, 'user.permissions' => PermissionCatalog::fullAccessMatrix()]);
        view()->share('errors', new ViewErrorBag);
        $eppData = app(EppService::class)->pageData(['q' => 'NONEXISTENT-TOAST-TEST']);
        $logisticsData = app(LogisticaDashboardService::class)->pageData(['tab' => 'entregas']);
        $logisticsData['eppModule'] = $eppData;

        foreach ([view('logistica.index', $logisticsData), view('epps.index', $eppData)] as $view) {
            $html = $view->render();
            $this->assertSame(1, substr_count($html, $message));
            $this->assertSame(1, substr_count($html, 'data-flash-toast>'));
            $this->assertStringNotContainsString('class="lgt-alert lgt-alert-success"', $html);
            $this->assertStringNotContainsString('class="epp-alert epp-alert-success"', $html);
            $this->assertStringContainsString('aria-label="Cerrar aviso"', $html);
        }
    }
}
