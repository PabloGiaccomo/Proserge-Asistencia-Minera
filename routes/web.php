<?php

use App\Modules\Asistencia\Controllers\AsistenciaPageController;
use App\Modules\Auth\Controllers\LoginPageController;
use App\Modules\Bienestar\Controllers\BienestarPageController;
use App\Modules\Catalogos\Controllers\CatalogoHubController;
use App\Modules\Catalogos\Controllers\MinaPageController;
use App\Modules\Catalogos\Controllers\OficinaPageController;
use App\Modules\Catalogos\Controllers\ParaderoPageController;
use App\Modules\Catalogos\Controllers\TallerPageController;
use App\Modules\Dashboard\Controllers\HomeDashboardPageController;
use App\Modules\Dashboard\Controllers\ExistingDashboardPageController;
use App\Modules\Epps\Controllers\EppDeliverySignatureController;
use App\Modules\Epps\Controllers\EppCatalogReturnController;
use App\Modules\Epps\Controllers\EppEvidenceController;
use App\Modules\Epps\Controllers\EppInventoryPageController;
use App\Modules\Epps\Controllers\EppOperationPageController;
use App\Modules\Epps\Controllers\EppPageController;
use App\Modules\Evaluaciones\Controllers\EvaluacionDesempenoPageController;
use App\Modules\Evaluaciones\Controllers\EvaluacionesHistoricalImportPageController;
use App\Modules\Faltas\Controllers\FaltasPageController;
use App\Modules\Logistica\Controllers\LogisticaPageController;
use App\Modules\ManPower\Controllers\ManPowerPageController;
use App\Modules\MiAsistencia\Controllers\MiAsistenciaPageController;
use App\Modules\Notificaciones\Controllers\NotificacionPageController;
use App\Modules\ParadaHerramientas\Controllers\ParadaHerramientaPageController;
use App\Modules\Perfil\Controllers\PerfilPageController;
use App\Modules\Personal\Controllers\MiningExamCatalogPageController;
use App\Modules\Personal\Controllers\PersonalContratoController;
use App\Modules\Personal\Controllers\PersonalContratoSignedBatchController;
use App\Modules\Personal\Controllers\PersonalContratoDatoController;
use App\Modules\Personal\Controllers\PersonalContratoFormatoController;
use App\Modules\Personal\Controllers\PersonalDocumentoController;
use App\Modules\Personal\Controllers\PersonalFichaController;
use App\Modules\Personal\Controllers\PersonalImportController;
use App\Modules\Personal\Controllers\PersonalIngresoController;
use App\Modules\Personal\Controllers\PersonalIngresoUpdateController;
use App\Modules\Personal\Controllers\PersonalIngresoBatchReviewController;
use App\Modules\Personal\Controllers\PersonalMinaHabilitacionController;
use App\Modules\Personal\Controllers\PersonalMinaScheduledControlExportController;
use App\Modules\Personal\Controllers\PersonalPageController;
use App\Modules\Personal\Controllers\PersonalPuestoController;
use App\Modules\Personal\Controllers\PersonalRegularizationController;
use App\Modules\Personal\Controllers\PublicPersonalFichaController;
use App\Modules\Personal\Controllers\PublicPersonalIngresoController;
use App\Modules\RQMina\Controllers\ParadaDashboardController;
use App\Modules\RQMina\Controllers\RQMinaPageController;
use App\Modules\RQMina\Controllers\RQMinaPlanController;
use App\Modules\RQProserge\Controllers\RQProsergePageController;
use App\Modules\Seguridad\Controllers\PermisoPageController;
use App\Modules\Seguridad\Controllers\RolPageController;
use App\Modules\Seguridad\Controllers\UsuarioAltaLoteController;
use App\Modules\Seguridad\Controllers\UsuarioPageController;
use App\Modules\System\Controllers\AppearancePageController;
use App\Modules\System\Controllers\SmtpPageController;
use App\Modules\Transporte\Controllers\TransportePageController;
use Illuminate\Support\Facades\Route;

Route::get('/favicon.ico', function () {
    foreach ([public_path('favicon.ico'), public_path('img/LogoProserge.png'), base_path('img/LogoProserge.png')] as $path) {
        if (is_file($path) && filesize($path) > 0) {
            return response()->file($path, [
                'Cache-Control' => 'public, max-age=604800',
            ]);
        }
    }

    abort(404);
})->name('favicon');

Route::get('/img/LogoProserge.png', function () {
    foreach ([public_path('img/LogoProserge.png'), base_path('img/LogoProserge.png')] as $path) {
        if (is_file($path) && filesize($path) > 0) {
            return response()->file($path, [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'public, max-age=604800',
            ]);
        }
    }

    abort(404);
})->name('logo-proserge');

Route::get('/proserge-app.css', function () {
    foreach ([public_path('css/proserge-app.css'), base_path('public/css/proserge-app.css')] as $path) {
        if (is_file($path) && filesize($path) > 0) {
            return response()->file($path, [
                'Content-Type' => 'text/css; charset=UTF-8',
                'Cache-Control' => 'public, max-age=604800',
            ]);
        }
    }

    abort(404);
})->name('assets.proserge-css');

Route::get('/', function () {
    if (session('auth_token')) {
        return redirect()->route('inicio');
    }

    return redirect()->route('login');
})->name('home');

Route::get('/login', [LoginPageController::class, 'showLoginForm'])->name('login');
Route::get('/img/logo-empresa/{version}', [AppearancePageController::class, 'logo'])->where('version', '[a-f0-9]{64}')->name('appearance.logo');
Route::post('/login', [LoginPageController::class, 'login'])->name('login.post');
Route::post('/logout', [LoginPageController::class, 'logout'])->name('logout');

Route::get('/ficha-colaborador', [PublicPersonalIngresoController::class, 'show'])->name('personal.ingresos.public.show');
Route::post('/ficha-colaborador/clave', [PublicPersonalIngresoController::class, 'verifyKey'])->name('personal.ingresos.public.key');
Route::post('/ficha-colaborador', [PublicPersonalIngresoController::class, 'submit'])->name('personal.ingresos.public.submit');
Route::get('/ficha-colaborador/actualizar', [PersonalIngresoUpdateController::class, 'publicShow'])->name('personal.actualizacion.public.show');
Route::post('/ficha-colaborador/actualizar/canje', [PersonalIngresoUpdateController::class, 'exchange'])->middleware('throttle:12,1')->name('personal.actualizacion.public.exchange');
Route::post('/ficha-colaborador/actualizar/borrador', [PersonalIngresoUpdateController::class, 'draft'])->middleware('throttle:60,1')->name('personal.actualizacion.public.draft');
Route::post('/ficha-colaborador/actualizar/enviar', [PersonalIngresoUpdateController::class, 'submit'])->middleware('throttle:20,1')->name('personal.actualizacion.public.submit');
Route::get('/ficha-colaborador/{token}', [PublicPersonalFichaController::class, 'show'])->name('ficha-colaborador.show');
Route::post('/ficha-colaborador/{token}/archivo-borrador', [PublicPersonalFichaController::class, 'storeDraftArchivo'])->name('ficha-colaborador.archivo-borrador');
Route::post('/ficha-colaborador/{token}/datos-borrador', [PublicPersonalFichaController::class, 'storeDraftData'])->name('ficha-colaborador.datos-borrador');
Route::post('/ficha-colaborador/{token}', [PublicPersonalFichaController::class, 'submit'])->name('ficha-colaborador.submit');

Route::middleware('web.auth')->group(function (): void {
    Route::get('/configuracion/apariencia', [AppearancePageController::class, 'edit'])->middleware('web.permission:apariencia,ver')->name('appearance.edit');
    Route::put('/configuracion/apariencia', [AppearancePageController::class, 'update'])->middleware('web.permission:apariencia,actualizar')->name('appearance.update');
    Route::get('/configuracion/smtp', [SmtpPageController::class, 'edit'])->middleware('web.permission:smtp,ver')->name('smtp.edit');
    Route::put('/configuracion/smtp', [SmtpPageController::class, 'update'])->middleware('web.permission:smtp,actualizar')->name('smtp.update');
    Route::post('/configuracion/smtp/probar', [SmtpPageController::class, 'test'])->middleware('web.permission:smtp,probar')->name('smtp.test');
    // Inicio - Home principal
    Route::get('/inicio', [PersonalPageController::class, 'home'])->middleware('web.permission:inicio,ver')->name('inicio');

    foreach (['personal', 'mi_asistencia', 'rq_mina', 'rq_proserge', 'bienestar', 'catalogos'] as $dashboardModule) {
        Route::get('/inicio/dashboards/'.$dashboardModule, [HomeDashboardPageController::class, 'show'])
            ->defaults('module', $dashboardModule)
            ->middleware('web.permission:'.$dashboardModule.',dashboards')
            ->name('inicio.dashboard.'.$dashboardModule);
    }
    foreach (['asistencias', 'faltas', 'evaluaciones', 'man_power', 'logistica'] as $dashboardModule) {
        Route::get('/inicio/dashboards/'.$dashboardModule, [ExistingDashboardPageController::class, $dashboardModule])
            ->middleware('web.permission:'.$dashboardModule.','.($dashboardModule === 'logistica' ? 'ver_logistica_dashboard' : 'dashboards'))
            ->name('inicio.dashboard.'.$dashboardModule);
    }
    Route::get('/inicio/dashboards/rq_mina/{rqMina}', [ExistingDashboardPageController::class, 'parada'])
        ->whereUuid('rqMina')->middleware('web.permission:rq_mina,dashboards')->name('inicio.dashboard.rq_mina.parada');

    // Perfil
    Route::get('/perfil', [PerfilPageController::class, 'index'])->middleware('web.permission:perfil,ver')->name('perfil.index');

    // Notificaciones
    Route::get('/notificaciones', [NotificacionPageController::class, 'index'])->middleware('web.permission:notificaciones,ver')->name('notificaciones.index');
    Route::get('/notificaciones/count', [NotificacionPageController::class, 'count'])->middleware('web.permission:notificaciones,ver')->name('notificaciones.count');
    Route::get('/notificaciones/poll', [NotificacionPageController::class, 'poll'])->middleware('web.permission:notificaciones,ver')->name('notificaciones.poll');
    Route::post('/notificaciones/marcar-todas-leidas', [NotificacionPageController::class, 'markAllRead'])->middleware('web.permission:notificaciones,actualizar')->name('notificaciones.mark-all-read');
    Route::post('/notificaciones/{recipientId}/leer', [NotificacionPageController::class, 'markRead'])->middleware('web.permission:notificaciones,actualizar')->name('notificaciones.mark-read');
    Route::post('/notificaciones/{recipientId}/archivar', [NotificacionPageController::class, 'archive'])->middleware('web.permission:notificaciones,actualizar')->name('notificaciones.archive');
    Route::get('/notificaciones/{recipientId}/accion', [NotificacionPageController::class, 'openAction'])->middleware('web.permission:notificaciones,ver')->name('notificaciones.action');

    // Personal
    Route::get('/personal', [PersonalPageController::class, 'index'])->middleware('web.permission:personal,ver')->name('personal.index');
    Route::get('/personal/api/list', [PersonalPageController::class, 'apiList'])->middleware('web.permission:personal,ver')->name('personal.api.list');
    Route::get('/personal/exportar', [PersonalPageController::class, 'exportForm'])->middleware('web.permission:personal,exportar_excel|exportar')->name('personal.export.form');
    Route::post('/personal/exportar', [PersonalPageController::class, 'exportDownload'])->middleware('web.permission:personal,exportar_excel|exportar')->name('personal.export.download');
    Route::get('/personal/exportar/personal', [PersonalPageController::class, 'exportWorkers'])->middleware('web.permission:personal,exportar_excel|exportar')->name('personal.export.workers');
    Route::post('/personal/exportar/preview', [PersonalPageController::class, 'exportPreview'])->middleware('web.permission:personal,exportar_excel|exportar')->name('personal.export.preview');
    Route::get('/personal/formatos-contrato', [PersonalContratoFormatoController::class, 'templates'])->middleware('web.permission:personal,descargar_formato_contrato')->name('personal.contrato-formatos.templates');
    Route::get('/personal/formatos-contrato/personal', [PersonalContratoFormatoController::class, 'searchWorkers'])->middleware('web.permission:personal,descargar_formato_contrato')->name('personal.contrato-formatos.personal');
    Route::post('/personal/formatos-contrato/preview', [PersonalContratoFormatoController::class, 'preview'])->middleware('web.permission:personal,descargar_formato_contrato')->name('personal.contrato-formatos.preview');
    Route::post('/personal/formatos-contrato/descargar', [PersonalContratoFormatoController::class, 'download'])->middleware('web.permission:personal,descargar_formato_contrato')->name('personal.contrato-formatos.download');
    Route::get('/personal/puestos', [PersonalPuestoController::class, 'index'])->middleware('web.permission:personal_puestos,ver')->name('personal.puestos.index');
    Route::post('/personal/puestos', [PersonalPuestoController::class, 'store'])->middleware('web.permission:personal_puestos,crear')->name('personal.puestos.store');
    Route::put('/personal/puestos/{id}', [PersonalPuestoController::class, 'update'])->middleware('web.permission:personal_puestos,actualizar')->name('personal.puestos.update');
    Route::delete('/personal/puestos/{id}', [PersonalPuestoController::class, 'destroy'])->middleware('web.permission:personal_puestos,eliminar')->name('personal.puestos.destroy');
    Route::get('/personal/{id}/datos-contrato', [PersonalContratoDatoController::class, 'edit'])->middleware('web.permission:personal,editar_datos_contrato')->name('personal.contrato-datos.edit');
    Route::put('/personal/{id}/datos-contrato', [PersonalContratoDatoController::class, 'update'])->middleware('web.permission:personal,editar_datos_contrato')->name('personal.contrato-datos.update');
    Route::post('/personal/{id}/contrato-firmado', [PersonalContratoDatoController::class, 'signedContract'])->middleware('web.permission:personal,subir_contrato_firmado')->name('personal.contrato-datos.signed');
    Route::get('/personal/{id}/regularizar-antiguo', [PersonalPageController::class, 'regularizeAntiguo'])->middleware('web.permission:personal,actualizar')->name('personal.antiguo.regularize');
    Route::post('/personal/{id}/regularizar-antiguo', [PersonalPageController::class, 'updateRegularizacionAntiguo'])->middleware('web.permission:personal,actualizar')->name('personal.antiguo.regularize.update');
    Route::get('/personal/fichas/temporales', [PersonalIngresoController::class, 'index'])->middleware('web.permission:personal_ingresos,ver')->name('personal.fichas.temporales');
    Route::prefix('/personal/ingresos/lotes')->name('personal.ingresos.lotes.')
        ->middleware(['web.permission:personal_ingresos,ver', 'web.permission:personal_ingresos,aprobar'])
        ->controller(PersonalIngresoBatchReviewController::class)->group(function (): void {
            Route::post('/', 'preview')->name('preview');
            Route::get('/{lote}', 'show')->whereUuid('lote')->name('show');
            Route::get('/{lote}/filas/{fila}/revision', 'details')->whereUuid(['lote', 'fila'])->name('details');
            Route::post('/{lote}/confirmar', 'confirm')->whereUuid('lote')->name('confirm');
        });
    Route::get('/personal/ingresos/{id}', [PersonalIngresoController::class, 'show'])->middleware('web.permission:personal_ingresos,ver')->name('personal.ingresos.show');
    Route::get('/personal/ingresos/{id}/actualizacion', [PersonalIngresoUpdateController::class, 'review'])->middleware('web.permission:personal_ingresos,ver')->name('personal.ingresos.actualizacion.show');
    Route::post('/personal/ingresos/{id}/aceptar-actualizacion', [PersonalIngresoUpdateController::class, 'accept'])->middleware('web.permission:personal_ingresos,aprobar')->name('personal.ingresos.actualizacion.accept');
    Route::post('/personal/ingresos/{id}/observar-actualizacion', [PersonalIngresoUpdateController::class, 'observe'])->middleware('web.permission:personal_ingresos,aprobar')->name('personal.ingresos.actualizacion.observe');
    Route::post('/personal/ingresos/links/{linkId}/revocar', [PersonalIngresoUpdateController::class, 'revoke'])->middleware('web.permission:personal,editar|actualizar|editar_ficha')->name('personal.actualizacion.revoke');
    Route::get('/personal/ingresos/{id}/editar', [PersonalIngresoController::class, 'edit'])->middleware('web.permission:personal_ingresos,editar')->name('personal.ingresos.edit');
    Route::get('/personal/ingresos/{id}/archivos/{archivoId}', [PersonalIngresoController::class, 'downloadArchivo'])->middleware('web.permission:personal_ingresos,ver')->name('personal.ingresos.archivos.download');
    Route::put('/personal/ingresos/{id}', [PersonalIngresoController::class, 'update'])->middleware('web.permission:personal_ingresos,actualizar')->name('personal.ingresos.update');
    Route::post('/personal/ingresos/{id}/agregar', [PersonalIngresoController::class, 'accept'])->middleware('web.permission:personal_ingresos,aprobar')->name('personal.ingresos.accept');
    Route::post('/personal/ingresos/{id}/contrato-no-firmado', [PersonalIngresoController::class, 'contractNotSigned'])->middleware('web.permission:personal_ingresos,aprobar')->name('personal.ingresos.contract-not-signed');
    Route::delete('/personal/ingresos/{id}', [PersonalIngresoController::class, 'destroy'])->middleware('web.permission:personal_ingresos,eliminar')->name('personal.ingresos.destroy');
    Route::get('/personal/fichas/activar-link/buscar', [PersonalFichaController::class, 'searchActivateLinkWorkers'])->middleware('web.permission:personal,editar')->name('personal.fichas.activate-link.search');
    Route::post('/personal/fichas/activar-link', [PersonalFichaController::class, 'activateLinkForWorker'])->middleware('web.permission:personal,editar')->name('personal.fichas.activate-link');
    Route::post('/personal/fichas/correo-envio', [PersonalFichaController::class, 'updateEmailTemplate'])->middleware('web.permission:personal,editar')->name('personal.fichas.email-template.update');
    Route::post('/personal/fichas/enviar-correos-masivo', [PersonalFichaController::class, 'sendBulkTemporalEmails'])->middleware('web.permission:personal,enviar')->name('personal.fichas.send-bulk-email');
    Route::post('/personal/fichas/ampliar-links-activos', [PersonalFichaController::class, 'extendBulkActiveLinks'])->middleware('web.permission:personal,editar')->name('personal.fichas.extend-bulk-active');
    Route::post('/personal/fichas/{id}/extender', [PersonalFichaController::class, 'extendTemporal'])->middleware('web.permission:personal,editar')->name('personal.fichas.extend');
    Route::post('/personal/fichas/{id}/enviar-correo', [PersonalFichaController::class, 'sendTemporalEmail'])->middleware('web.permission:personal,enviar')->name('personal.fichas.send-email');
    Route::post('/personal/fichas/{id}/regularizar-link', [PersonalFichaController::class, 'regularizeLink'])->middleware('web.permission:personal,editar')->name('personal.fichas.regularize-link');
    Route::post('/personal/fichas/{id}/eliminar', [PersonalFichaController::class, 'destroyTemporal'])->middleware('web.permission:personal,eliminar')->name('personal.fichas.destroy');
    Route::get('/personal/fichas/{id}/revisar', [PersonalFichaController::class, 'review'])->middleware('web.permission:personal,ver_ficha')->name('personal.fichas.review');
    Route::get('/personal/fichas/archivos/{id}/descargar', [PersonalFichaController::class, 'downloadArchivo'])->middleware('web.permission:personal,descargar_documentos')->name('personal.fichas.archivos.download');
    Route::post('/personal/fichas/{id}/aprobar', [PersonalFichaController::class, 'approve'])->middleware('web.permission:personal,aprobar')->name('personal.fichas.approve');
    Route::post('/personal/fichas/{id}/observar', [PersonalFichaController::class, 'observe'])->middleware('web.permission:personal,aprobar')->name('personal.fichas.observe');
    Route::post('/personal/fichas/{id}/reenviar-observacion', [PersonalFichaController::class, 'resendObservationEmail'])->middleware('web.permission:personal,aprobar')->name('personal.fichas.resend-observation');
    Route::get('/personal/fichas/{id}/pdf', [PersonalFichaController::class, 'pdf'])->middleware('web.permission:personal,exportar')->name('personal.fichas.pdf');
    Route::post('/personal/fichas/exportar/excel', [PersonalFichaController::class, 'exportExcel'])->middleware('web.permission:personal,exportar')->name('personal.fichas.export.excel');
    Route::post('/personal/fichas/exportar/pdf/iniciar', [PersonalFichaController::class, 'startPdfExport'])->middleware('web.permission:personal,exportar')->name('personal.fichas.export.pdf.start');
    Route::post('/personal/fichas/exportar/pdf/{jobId}/procesar', [PersonalFichaController::class, 'processPdfExport'])->middleware('web.permission:personal,exportar')->name('personal.fichas.export.pdf.process');
    Route::get('/personal/fichas/exportar/pdf/{jobId}/descargar', [PersonalFichaController::class, 'downloadPdfExport'])->middleware('web.permission:personal,exportar')->name('personal.fichas.export.pdf.download');
    Route::post('/personal/documentos/descargar', [PersonalDocumentoController::class, 'downloadBulk'])->middleware('web.permission:personal,descargar_documentos')->name('personal.documentos.download-bulk');
    Route::prefix('/personal/contratos/firmados')->name('personal.contratos.firmados.')
        ->middleware('web.permission:personal,subir_contrato_firmado')
        ->controller(PersonalContratoSignedBatchController::class)->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::post('/lotes', 'start')->name('start');
            Route::post('/buscar', 'search')->name('search');
            Route::get('/listos', 'ready')->name('ready');
            Route::post('/activar', 'activate')->name('activate');
            Route::get('/lotes/{lote}', 'show')->whereUuid('lote')->name('show');
            Route::post('/lotes/{lote}/archivos', 'stage')->whereUuid('lote')->name('stage');
            Route::patch('/lotes/{lote}/archivos/{archivo}', 'assign')->whereUuid(['lote', 'archivo'])->name('assign');
            Route::delete('/lotes/{lote}/archivos/{archivo}', 'discard')->whereUuid(['lote', 'archivo'])->name('discard');
            Route::get('/lotes/{lote}/archivos/{archivo}/pdf', 'pdf')->whereUuid(['lote', 'archivo'])
                ->middleware('web.permission:personal,descargar_documentos')->name('pdf');
            Route::post('/lotes/{lote}/confirmar', 'confirm')->whereUuid('lote')->name('confirm');
        });
    Route::get('/personal/contratos/vencimientos', [PersonalContratoController::class, 'expiring'])->middleware('web.permission:vencimientos,ver')->name('personal.contratos.expiring');
    Route::get('/personal/contratos/vencimientos/exportar', [PersonalContratoController::class, 'exportExpiring'])->middleware('web.permission:vencimientos,exportar')->name('personal.contratos.expiring.export');
    Route::post('/personal/contratos/decisiones/registrar', [PersonalContratoController::class, 'bulkDecision'])->middleware('web.permission:vencimientos,registrar')->name('personal.contratos.bulk-decision');
    Route::post('/personal/contratos/{contractId}/decision', [PersonalContratoController::class, 'decision'])->middleware('web.permission:vencimientos,registrar')->name('personal.contratos.decision');
    Route::post('/personal/contratos/{contractId}/preparar-renovacion', [PersonalContratoController::class, 'prepareFromDecision'])->middleware('web.permission:vencimientos,renovar')->name('personal.contratos.prepare-from-decision');
    Route::post('/personal/contratos/{contractId}/cerrar-no-renovado', [PersonalContratoController::class, 'closeNotRenewed'])->middleware('web.permission:vencimientos,cerrar')->name('personal.contratos.close-not-renewed');
    Route::get('/personal/habilitacion-minera', [PersonalMinaHabilitacionController::class, 'index'])->middleware('web.permission:habilitacion_minera,ver')->name('personal.habilitacion-minera.index');
    Route::get('/personal/habilitacion-minera/control-asistencia', [PersonalMinaHabilitacionController::class, 'scheduledControl'])->middleware('web.permission:habilitacion_minera,ver_programados')->name('personal.habilitacion-minera.scheduled');
    Route::get('/personal/habilitacion-minera/control-asistencia/exportar', PersonalMinaScheduledControlExportController::class)->middleware(['web.permission:habilitacion_minera,ver_programados', 'web.permission:habilitacion_minera,exportar'])->name('personal.habilitacion-minera.scheduled.export');
    Route::post('/personal/habilitacion-minera/clinicas-emo', [PersonalMinaHabilitacionController::class, 'storeClinic'])->middleware('web.permission:habilitacion_minera,configurar')->name('personal.habilitacion-minera.clinics.store');
    Route::post('/personal/habilitacion-minera/clinicas-emo/{clinicId}', [PersonalMinaHabilitacionController::class, 'updateClinic'])->middleware('web.permission:habilitacion_minera,configurar')->name('personal.habilitacion-minera.clinics.update');
    Route::post('/personal/habilitacion-minera/clinicas-emo/{clinicId}/desactivar', [PersonalMinaHabilitacionController::class, 'deactivateClinic'])->middleware('web.permission:habilitacion_minera,configurar')->name('personal.habilitacion-minera.clinics.deactivate');
    Route::post('/personal/habilitacion-minera/examenes/{examId}/categoria-operativa', [PersonalMinaHabilitacionController::class, 'updateExamCategory'])->middleware('web.permission:habilitacion_minera,configurar')->name('personal.habilitacion-minera.exams.category');
    Route::post('/personal/habilitacion-minera/examenes-trabajador/{workerExamId}/programar-emo', [PersonalMinaHabilitacionController::class, 'scheduleEmo'])->middleware('web.permission:habilitacion_minera,programar')->name('personal.habilitacion-minera.emo.schedule');
    Route::post('/personal/habilitacion-minera/emo-citas/{appointmentId}/completar', [PersonalMinaHabilitacionController::class, 'completeEmo'])->middleware('web.permission:habilitacion_minera,registrar')->name('personal.habilitacion-minera.emo.complete');
    Route::post('/personal/habilitacion-minera/emo-citas/{appointmentId}/anular', [PersonalMinaHabilitacionController::class, 'cancelEmo'])->middleware('web.permission:habilitacion_minera,programar')->name('personal.habilitacion-minera.emo.cancel');
    Route::post('/personal/habilitacion-minera/emo-citas/{appointmentId}/reprogramar', [PersonalMinaHabilitacionController::class, 'reprogramEmo'])->middleware('web.permission:habilitacion_minera,programar')->name('personal.habilitacion-minera.emo.reprogram');
    Route::post('/personal/habilitacion-minera/intentos/{attemptId}/regularizar-clinica', [PersonalMinaHabilitacionController::class, 'regularizeEmo'])->middleware('web.permission:habilitacion_minera,programar')->name('personal.habilitacion-minera.emo.regularize');
    Route::get('/personal/habilitacion-minera/dashboard/examen-trabajadores', [PersonalMinaHabilitacionController::class, 'dashboardExamWorkers'])->middleware('web.permission:habilitacion_minera,ver')->name('personal.habilitacion-minera.dashboard.exam-workers');
    Route::post('/personal/habilitacion-minera/examenes', [PersonalMinaHabilitacionController::class, 'storeExam'])->middleware('web.permission:habilitacion_minera,crear|configurar')->name('personal.habilitacion-minera.examenes.store');
    Route::get('/personal/habilitacion-minera/examenes/diagnostico', [PersonalMinaHabilitacionController::class, 'catalogAudit'])->middleware('web.permission:habilitacion_minera,configurar')->name('personal.habilitacion-minera.examenes.diagnostico');
    Route::get('/personal/habilitacion-minera/organizar-examenes', [MiningExamCatalogPageController::class, 'index'])->middleware('web.permission:habilitacion_minera,configurar')->name('personal.habilitacion-minera.catalogo.index');
    Route::post('/personal/habilitacion-minera/organizar-examenes/revisar', [MiningExamCatalogPageController::class, 'preview'])->middleware('web.permission:habilitacion_minera,configurar')->name('personal.habilitacion-minera.catalogo.preview');
    Route::post('/personal/habilitacion-minera/organizar-examenes/confirmar', [MiningExamCatalogPageController::class, 'confirm'])->middleware('web.permission:habilitacion_minera,configurar')->name('personal.habilitacion-minera.catalogo.confirm');
    Route::post('/personal/habilitacion-minera/examenes/{examId}', [PersonalMinaHabilitacionController::class, 'updateExam'])->middleware('web.permission:habilitacion_minera,editar|configurar')->name('personal.habilitacion-minera.examenes.update');
    Route::post('/personal/habilitacion-minera/examenes/{examId}/precios', [PersonalMinaHabilitacionController::class, 'storeExamPrice'])->middleware('web.permission:habilitacion_minera,configurar')->name('personal.habilitacion-minera.examenes.prices.store');
    Route::post('/personal/habilitacion-minera/requisitos', [PersonalMinaHabilitacionController::class, 'storeRequirement'])->middleware('web.permission:habilitacion_minera,configurar')->name('personal.habilitacion-minera.requisitos.store');
    Route::post('/personal/habilitacion-minera/requisitos/{requirementId}/convalidacion', [PersonalMinaHabilitacionController::class, 'configureConvalidation'])->middleware('web.permission:habilitacion_minera,configurar')->name('personal.habilitacion-minera.requisitos.convalidation');
    Route::post('/personal/habilitacion-minera/requisitos/{requirementId}/desactivar', [PersonalMinaHabilitacionController::class, 'deactivateRequirement'])->middleware('web.permission:habilitacion_minera,configurar')->name('personal.habilitacion-minera.requisitos.deactivate');
    Route::match(['get', 'post'], '/personal/habilitacion-minera/carga-masiva', [PersonalMinaHabilitacionController::class, 'bulkPreview'])->middleware('web.permission:habilitacion_minera,importar')->name('personal.habilitacion-minera.bulk-preview');
    Route::post('/personal/habilitacion-minera/carga-masiva/revisar-de-nuevo', [PersonalMinaHabilitacionController::class, 'bulkRecheck'])->middleware('web.permission:habilitacion_minera,importar')->name('personal.habilitacion-minera.bulk-recheck');
    Route::post('/personal/habilitacion-minera/carga-masiva/configurar-requisito', [PersonalMinaHabilitacionController::class, 'bulkConfigureRequirement'])->middleware('web.permission:habilitacion_minera,configurar')->name('personal.habilitacion-minera.bulk-configure-requirement');
    Route::post('/personal/habilitacion-minera/carga-masiva/confirmar', [PersonalMinaHabilitacionController::class, 'bulkConfirm'])->middleware('web.permission:habilitacion_minera,importar')->name('personal.habilitacion-minera.bulk-confirm');
    Route::post('/personal/habilitacion-minera/importar/preview', [PersonalMinaHabilitacionController::class, 'previewImport'])->middleware('web.permission:habilitacion_minera,importar')->name('personal.habilitacion-minera.import.preview');
    Route::post('/personal/habilitacion-minera/importar/confirmar', [PersonalMinaHabilitacionController::class, 'confirmImport'])->middleware('web.permission:habilitacion_minera,importar')->name('personal.habilitacion-minera.import.confirm');
    Route::post('/personal/habilitacion-minera/sincronizar-actual', [PersonalMinaHabilitacionController::class, 'syncCurrent'])->middleware('web.permission:habilitacion_minera,actualizar')->name('personal.habilitacion-minera.sync-current');
    Route::post('/personal/habilitacion-minera/asignaciones', [PersonalMinaHabilitacionController::class, 'assign'])->middleware('web.permission:habilitacion_minera,asignar')->name('personal.habilitacion-minera.assign');
    Route::post('/personal/habilitacion-minera/asignaciones/{assignmentId}', [PersonalMinaHabilitacionController::class, 'update'])->middleware('web.permission:habilitacion_minera,actualizar|editar')->name('personal.habilitacion-minera.update');
    Route::post('/personal/habilitacion-minera/asignaciones/{assignmentId}/desactivar', [PersonalMinaHabilitacionController::class, 'deactivate'])->middleware('web.permission:habilitacion_minera,desasignar')->name('personal.habilitacion-minera.deactivate');
    Route::post('/personal/habilitacion-minera/asignaciones/{assignmentId}/generar-examenes', [PersonalMinaHabilitacionController::class, 'generateExams'])->middleware('web.permission:habilitacion_minera,programar')->name('personal.habilitacion-minera.generate-exams');
    Route::post('/personal/habilitacion-minera/examenes-trabajador/{workerExamId}/intentos', [PersonalMinaHabilitacionController::class, 'storeAttempt'])->middleware('web.permission:habilitacion_minera,registrar|programar')->name('personal.habilitacion-minera.exam-attempts.store');
    Route::post('/personal/habilitacion-minera/intentos/{attemptId}/completar', [PersonalMinaHabilitacionController::class, 'completeScheduledAttempt'])->middleware('web.permission:habilitacion_minera,registrar')->name('personal.habilitacion-minera.exam-attempts.complete');
    Route::post('/personal/habilitacion-minera/examenes-trabajador/{workerExamId}/no-aplica', [PersonalMinaHabilitacionController::class, 'notApplicable'])->middleware('web.permission:habilitacion_minera,registrar')->name('personal.habilitacion-minera.exam.not-applicable');
    Route::get('/personal/habilitacion-minera/examenes-trabajador/{workerExamId}/opciones-convalidacion', [PersonalMinaHabilitacionController::class, 'convalidationOptions'])->middleware('web.permission:habilitacion_minera,convalidar')->name('personal.habilitacion-minera.exam.convalidation-options');
    Route::post('/personal/habilitacion-minera/examenes-trabajador/{workerExamId}/convalidar', [PersonalMinaHabilitacionController::class, 'convalidate'])->middleware('web.permission:habilitacion_minera,convalidar')->name('personal.habilitacion-minera.exam.convalidate');
    Route::get('/personal/habilitacion-minera/intentos/{attemptId}/archivo', [PersonalMinaHabilitacionController::class, 'downloadAttempt'])->middleware('web.permission:habilitacion_minera,ver')->name('personal.habilitacion-minera.attempt.download');
    Route::get('/personal/regularizacion', [PersonalRegularizationController::class, 'index'])->middleware('web.permission:personal,editar|actualizar|editar_ficha')->name('personal.regularizacion.index');
    Route::get('/personal/{id}/contratos', [PersonalContratoController::class, 'index'])->middleware('web.permission:personal,ver_contratos')->name('personal.contratos.index');
    Route::post('/personal/{id}/contratos/renovar', [PersonalContratoController::class, 'renew'])->middleware('web.permission:personal,renovar|actualizar')->name('personal.contratos.renew');
    Route::post('/personal/{id}/contratos/reingresar', [PersonalContratoController::class, 'reentry'])->middleware('web.permission:personal,reingresar|actualizar')->name('personal.contratos.reentry');
    Route::get('/personal/{id}/contratos/{contractId}/firmado', [PersonalContratoController::class, 'downloadSignedContract'])->middleware('web.permission:personal,descargar_documentos')->name('personal.contratos.signed.download');
    Route::post('/personal/{id}/contratos/{contractId}/firmado', [PersonalContratoController::class, 'uploadSignedContract'])->middleware('web.permission:personal,subir_contrato_firmado')->name('personal.contratos.signed');
    Route::post('/personal/{id}/contratos/{contractId}/activar-firmado', [PersonalContratoController::class, 'activateSignedContract'])->middleware('web.permission:personal,subir_contrato_firmado')->name('personal.contratos.activate-signed');
    Route::put('/personal/{id}/contratos/{contractId}', [PersonalContratoController::class, 'update'])->middleware('web.permission:personal,editar_datos_contrato')->name('personal.contratos.update');
    Route::get('/personal/{id}/contratos/{contractId}', [PersonalContratoController::class, 'show'])->middleware('web.permission:personal,ver_contratos')->name('personal.contratos.show');
    Route::post('/personal/{id}/contratos/{contractId}/eliminar', [PersonalContratoController::class, 'destroy'])->middleware('web.permission:personal,eliminar')->name('personal.contratos.destroy');
    Route::get('/personal/{id}/documentos', [PersonalDocumentoController::class, 'index'])->middleware('web.permission:personal,ver_documentos')->name('personal.documentos.index');
    Route::post('/personal/{id}/documentos', [PersonalDocumentoController::class, 'store'])->middleware('web.permission:personal,subir_documentos')->name('personal.documentos.store');
    Route::post('/personal/{id}/documentos/descargar', [PersonalDocumentoController::class, 'downloadSelected'])->middleware('web.permission:personal,descargar_documentos')->name('personal.documentos.download-selected');
    Route::post('/personal/{id}/documentos/{tipo}/estado', [PersonalDocumentoController::class, 'updateEstado'])->middleware('web.permission:personal,aprobar')->name('personal.documentos.estado');
    Route::get('/personal/{id}/documentos/contrato-firmado', [PersonalDocumentoController::class, 'contratoFirmado'])->middleware('web.permission:personal,descargar_documentos')->name('personal.documentos.contrato-firmado');
    Route::get('/personal/{id}/gestacion/{bloqueoId}/pdf', [PersonalDocumentoController::class, 'gestacionPdf'])->middleware('web.permission:personal,descargar_documentos')->name('personal.documentos.gestacion.pdf');
    Route::get('/personal/{id}/editar', [PersonalPageController::class, 'edit'])->middleware('web.permission:personal,editar|actualizar|editar_ficha')->name('personal.edit');
    Route::put('/personal/{id}', [PersonalPageController::class, 'update'])->middleware('web.permission:personal,editar|actualizar|editar_ficha')->name('personal.update');
    Route::post('/personal/{id}/solicitar-actualizacion', [PersonalIngresoUpdateController::class, 'issue'])->middleware('web.permission:personal,editar|actualizar|editar_ficha')->name('personal.actualizacion.issue');
    Route::post('/personal/{id}/cesar', [PersonalPageController::class, 'cease'])->middleware('web.permission:personal,cesar_trabajador')->name('personal.cease');
    Route::post('/personal/{id}/lista-negra', [PersonalPageController::class, 'addToListaNegra'])->middleware('web.permission:personal,gestionar_lista_negra')->name('personal.lista-negra.store');
    Route::post('/personal/{id}/lista-negra/quitar', [PersonalPageController::class, 'removeFromListaNegra'])->middleware('web.permission:personal,gestionar_lista_negra')->name('personal.lista-negra.remove');
    Route::post('/personal/{id}/activar', [PersonalPageController::class, 'activate'])->middleware('web.permission:personal,activar_trabajador')->name('personal.activate');
    Route::post('/personal/{id}/eliminar', [PersonalPageController::class, 'destroy'])->middleware('web.permission:personal,eliminar')->name('personal.destroy');
    Route::get('/personal/importar', [PersonalImportController::class, 'showImportForm'])->middleware('web.permission:personal,importar|importar_master_general')->name('personal.importar');
    Route::post('/personal/importar', [PersonalImportController::class, 'import'])->middleware('web.permission:personal,importar|importar_master_general')->name('personal.importar.post');
    Route::get('/personal/{id}', [PersonalPageController::class, 'show'])->middleware('web.permission:personal,ver_detalle')->name('personal.show');

    // Mi Asistencia
    Route::get('/mi-asistencia', [MiAsistenciaPageController::class, 'index'])->middleware('web.permission:mi_asistencia,ver')->name('mi-asistencia.index');
    Route::get('/mi-asistencia/{id}', [MiAsistenciaPageController::class, 'show'])->middleware('web.permission:mi_asistencia,ver')->name('mi-asistencia.show');
    Route::get('/mi-asistencia/{id}/buscar-dni', [MiAsistenciaPageController::class, 'buscarDni'])->middleware('web.permission:mi_asistencia,ver')->name('mi-asistencia.buscar-dni');
    Route::get('/mi-asistencia/{id}/estado', [MiAsistenciaPageController::class, 'estado'])->middleware('web.permission:mi_asistencia,ver')->name('mi-asistencia.estado');
    Route::post('/mi-asistencia/{id}/marcar', [MiAsistenciaPageController::class, 'marcar'])->middleware('web.permission:mi_asistencia,ver')->name('mi-asistencia.marcar');
    Route::post('/mi-asistencia/{id}/marcar-todos', [MiAsistenciaPageController::class, 'marcarTodos'])->middleware('web.permission:mi_asistencia,ver')->name('mi-asistencia.marcar-todos');
    Route::post('/mi-asistencia/{id}/cerrar', [MiAsistenciaPageController::class, 'cerrar'])->middleware('web.permission:mi_asistencia,ver')->name('mi-asistencia.cerrar');
    Route::get('/mi-asistencia-mobile', [MiAsistenciaPageController::class, 'mobile'])->middleware('web.permission:mi_asistencia,ver')->name('mi-asistencia.mobile');
    Route::post('/mi-asistencia-mobile/{id}/marcar', [MiAsistenciaPageController::class, 'marcarMobile'])->middleware('web.permission:mi_asistencia,ver')->name('mi-asistencia.marcar-mobile');

    // Man Power
    Route::get('/man-power', [ManPowerPageController::class, 'index'])->middleware('web.permission:man_power,ver')->name('man-power.index');
    Route::get('/man-power/paradas', [ManPowerPageController::class, 'paradas'])->middleware('web.permission:man_power,ver')->name('man-power.paradas');
    Route::get('/man-power/paradas/{rqMinaId}', [ManPowerPageController::class, 'paradaDetalle'])->middleware('web.permission:man_power,ver')->name('man-power.parada-detalle');
    Route::get('/man-power/grupos/crear', [ManPowerPageController::class, 'crearGrupo'])->middleware('web.permission:man_power,crear')->name('man-power.grupo-crear');
    Route::get('/man-power/grupos', [ManPowerPageController::class, 'grupos'])->middleware('web.permission:man_power,ver')->name('man-power.grupos');
    Route::get('/man-power/grupos/{id}', [ManPowerPageController::class, 'grupoDetalle'])->middleware('web.permission:man_power,ver')->name('man-power.grupo-detalle');

    // Herramientas por parada
    Route::get('/logistica', [LogisticaPageController::class, 'index'])->middleware('web.permission:logistica,ver')->name('logistica.index');
    Route::put('/logistica/transportes/{id}', [LogisticaPageController::class, 'updateTransport'])->middleware('web.permission:logistica,actualizar')->name('logistica.transportes.update');
    Route::get('/logistica/transportes/{id}/documentos/{slot}', [LogisticaPageController::class, 'downloadTransportDocument'])->middleware('web.permission:logistica,ver|ver_logistica_servicios')->name('logistica.transportes.documento');

    Route::get('/transporte/planificacion', [TransportePageController::class, 'index'])->middleware('web.permission:transportes,ver|administrar')->name('transporte.planificacion');
    Route::post('/transporte/servicios', [TransportePageController::class, 'store'])->middleware('web.permission:transportes,crear|administrar')->name('transporte.servicios.store');
    Route::patch('/transporte/servicios/{servicio}', [TransportePageController::class, 'update'])->middleware('web.permission:transportes,editar|actualizar|administrar')->name('transporte.servicios.update');
    Route::post('/transporte/servicios/{servicio}/pasajeros', [TransportePageController::class, 'pasajeros'])->middleware('web.permission:transportes,entregar|actualizar|administrar')->name('transporte.servicios.pasajeros');
    Route::post('/transporte/servicios/{servicio}/pasajeros/{pasajero}/retirar', [TransportePageController::class, 'retirarPasajero'])->middleware('web.permission:transportes,recepcionar|actualizar|administrar')->name('transporte.servicios.pasajeros.retirar');
    Route::post('/transporte/servicios/{servicio}/copiar', [TransportePageController::class, 'copiar'])->middleware('web.permission:transportes,crear|administrar')->name('transporte.servicios.copiar');
    Route::post('/transporte/servicios/{servicio}/estado', [TransportePageController::class, 'estado'])->middleware('web.permission:transportes,actualizar|entregar|recepcionar|administrar')->name('transporte.servicios.estado');

    Route::get('/herramientas-parada', [ParadaHerramientaPageController::class, 'index'])->middleware('web.permission:herramientas,ver')->name('herramientas-parada.index');
    Route::post('/herramientas-parada/catalogo/importar', [ParadaHerramientaPageController::class, 'importarCatalogo'])->middleware('web.permission:herramientas,importar')->name('herramientas-parada.catalogo.importar');
    Route::get('/herramientas-parada/catalogo/sugerencias', [ParadaHerramientaPageController::class, 'sugerenciasCatalogo'])->middleware('web.permission:herramientas,ver')->name('herramientas-parada.catalogo.sugerencias');
    Route::get('/herramientas-parada/catalogo/observaciones', [ParadaHerramientaPageController::class, 'sugerenciasObservaciones'])->middleware('web.permission:herramientas,ver')->name('herramientas-parada.catalogo.observaciones');
    Route::get('/herramientas-parada/{rqMinaId}/confirmar-pedido', [ParadaHerramientaPageController::class, 'confirmarPedido'])->middleware('web.permission:herramientas,ver')->name('herramientas-parada.confirmar-pedido');
    Route::get('/herramientas-parada/{rqMinaId}', [ParadaHerramientaPageController::class, 'show'])->middleware('web.permission:herramientas,ver')->name('herramientas-parada.show');
    Route::post('/herramientas-parada/{rqMinaId}', [ParadaHerramientaPageController::class, 'save'])->middleware('web.permission:herramientas,actualizar')->name('herramientas-parada.save');
    Route::post('/herramientas-parada/{rqMinaId}/pedido', [ParadaHerramientaPageController::class, 'updatePedido'])->middleware('web.permission:herramientas,registrar')->name('herramientas-parada.pedido');
    Route::post('/herramientas-parada/{rqMinaId}/enviar', [ParadaHerramientaPageController::class, 'enviar'])->middleware('web.permission:herramientas,enviar')->name('herramientas-parada.enviar');
    Route::post('/herramientas-parada/{rqMinaId}/grupos/{grupoId}/importar-formato', [ParadaHerramientaPageController::class, 'importarFormato'])->middleware('web.permission:herramientas,importar')->name('herramientas-parada.importar-formato');
    Route::post('/herramientas-parada/{rqMinaId}/grupos/{grupoId}/recordatorio-supervisor', [ParadaHerramientaPageController::class, 'recordarSupervisor'])->middleware('web.permission:herramientas,enviar')->name('herramientas-parada.recordar-supervisor');

    // EPP logistica
    Route::get('/epps', [EppPageController::class, 'index'])->middleware('web.permission:epps,ver')->name('epps.index');
    Route::get('/epps/evidencia/{code}', [EppEvidenceController::class, 'verify'])->middleware('web.permission:epps,ver_evidencia')->name('epps.evidence.verify');
    Route::get('/epps/operaciones/{operation}/constancia', [EppEvidenceController::class, 'receipt'])->middleware('web.permission:epps,descargar_constancia')->name('epps.evidence.receipt');
    Route::get('/epps/kardex/verificable/descargar', [EppEvidenceController::class, 'excel'])->middleware('web.permission:epps,ver_evidencia|descargar_constancia')->name('epps.evidence.excel');
    Route::get('/epps/operaciones/nueva', [EppOperationPageController::class, 'create'])->middleware('web.permission:epps,preparar_entrega')->name('epps.operations.create');
    Route::get('/epps/entregas/{delivery}/perdida', [EppOperationPageController::class, 'lossForm'])->middleware('web.permission:epps,corregir')->name('epps.deliveries.loss.form');
    Route::post('/epps/entregas/{delivery}/perdida', [EppOperationPageController::class, 'loss'])->middleware('web.permission:epps,corregir')->name('epps.deliveries.loss');
    Route::get('/epps/legacy/{delivery}/compensar', [EppOperationPageController::class, 'legacyForm'])->middleware('web.permission:epps,corregir|anular')->name('epps.legacy.form');
    Route::post('/epps/legacy/{delivery}/compensar', [EppOperationPageController::class, 'legacyCompensate'])->middleware('web.permission:epps,corregir|anular')->name('epps.legacy.compensate');
    Route::get('/epps/operaciones/trabajadores', [EppOperationPageController::class, 'searchWorkers'])->middleware('web.permission:epps,preparar_entrega|preparar_devolucion')->name('epps.operations.workers');
    Route::get('/epps/operaciones/devoluciones/nueva', [EppOperationPageController::class, 'createReturn'])->middleware('web.permission:epps,preparar_devolucion')->name('epps.operations.returns.create');
    Route::post('/epps/operaciones/devoluciones', [EppOperationPageController::class, 'storeReturn'])->middleware('web.permission:epps,preparar_devolucion')->name('epps.operations.returns.store');
    Route::post('/epps/operaciones', [EppOperationPageController::class, 'store'])->middleware('web.permission:epps,preparar_entrega')->name('epps.operations.store');
    Route::get('/epps/operaciones/{operation}/editar', [EppOperationPageController::class, 'edit'])->middleware('web.permission:epps,preparar_entrega|preparar_devolucion')->name('epps.operations.edit');
    Route::put('/epps/operaciones/{operation}', [EppOperationPageController::class, 'update'])->middleware('web.permission:epps,preparar_entrega|preparar_devolucion')->name('epps.operations.update');
    Route::get('/epps/operaciones/{operation}/revisar', [EppOperationPageController::class, 'review'])->middleware('web.permission:epps,confirmar_entrega|confirmar_devolucion|aprobar_excepcion_firma')->name('epps.operations.review');
    Route::post('/epps/operaciones/{operation}/firmar', [EppOperationPageController::class, 'sign'])->middleware('web.permission:epps,confirmar_entrega|confirmar_devolucion|aprobar_excepcion_firma')->name('epps.operations.sign');
    Route::post('/epps/operaciones/{operation}/rechazar', [EppOperationPageController::class, 'reject'])->middleware('web.permission:epps,preparar_entrega|preparar_devolucion')->name('epps.operations.reject');
    Route::post('/epps/operaciones/{operation}/corregir', [EppOperationPageController::class, 'correct'])->middleware('web.permission:epps,corregir')->name('epps.operations.correct');
    Route::post('/epps/operaciones/{operation}/anular', [EppOperationPageController::class, 'annul'])->middleware('web.permission:epps,anular')->name('epps.operations.annul');
    Route::get('/epps/operaciones/{operation}', [EppOperationPageController::class, 'show'])->middleware('web.permission:epps,ver_operaciones')->name('epps.operations.show');
    Route::get('/epps/personal/buscar', [EppPageController::class, 'buscarPersonal'])->middleware('web.permission:epps,ver')->name('epps.personal.buscar');
    Route::get('/epps/kardex/trabajadores', [EppPageController::class, 'buscarPersonalKardex'])->middleware('web.permission:epps,ver')->name('epps.kardex.workers');
    Route::get('/epps/entregas/ultima', [EppPageController::class, 'ultimaEntrega'])->middleware('web.permission:epps,ver')->name('epps.entregas.ultima');
    Route::get('/epps/kardex', [EppPageController::class, 'kardexPersonal'])->middleware('web.permission:epps,ver')->name('epps.kardex.show');
    Route::get('/epps/kardex/descargar', [EppPageController::class, 'descargarKardex'])->middleware('web.permission:epps,ver')->name('epps.kardex.download');
    Route::get('/epps/inventario', [EppInventoryPageController::class, 'index'])->middleware('web.permission:epps,gestionar_inventario|ajustar_inventario')->name('epps.inventory.index');
    Route::post('/epps/inventario/apertura/preview', [EppInventoryPageController::class, 'previewOpening'])->middleware('web.permission:epps,gestionar_inventario')->name('epps.inventory.opening.preview');
    Route::post('/epps/inventario/ajuste/preview', [EppInventoryPageController::class, 'previewAdjustment'])->middleware('web.permission:epps,ajustar_inventario')->name('epps.inventory.adjustment.preview');
    Route::post('/epps/inventario/almacen/preview', [EppInventoryPageController::class, 'previewWarehouse'])->middleware('web.permission:epps,gestionar_inventario')->name('epps.inventory.warehouse.preview');
    Route::post('/epps/inventario/apertura', [EppInventoryPageController::class, 'confirm'])->defaults('action', 'apertura')->middleware('web.permission:epps,gestionar_inventario')->name('epps.inventory.apertura.confirm');
    Route::post('/epps/inventario/ajuste', [EppInventoryPageController::class, 'confirm'])->defaults('action', 'ajuste')->middleware('web.permission:epps,ajustar_inventario')->name('epps.inventory.ajuste.confirm');
    Route::post('/epps/inventario/almacen', [EppInventoryPageController::class, 'confirm'])->defaults('action', 'almacen')->middleware('web.permission:epps,gestionar_inventario')->name('epps.inventory.almacen.confirm');
    Route::post('/epps/catalogo', [EppPageController::class, 'storeCatalog'])->middleware('web.permission:epps,gestionar_inventario')->name('epps.catalogo.store');
    Route::put('/epps/catalogo/{id}', [EppPageController::class, 'updateCatalog'])->middleware('web.permission:epps,gestionar_inventario')->name('epps.catalogo.update');
    Route::post('/epps/catalogo/{id}/eliminar', [EppPageController::class, 'destroyCatalog'])->middleware('web.permission:epps,eliminar')->name('epps.catalogo.destroy');
    Route::post('/logistica/catalogo-parada', [EppPageController::class, 'storeToolCatalog'])->middleware('web.permission:epps,configurar')->name('logistica.catalogo-parada.store');
    Route::post('/logistica/catalogo-parada/importar', [EppPageController::class, 'importToolCatalog'])->middleware('web.permission:epps,configurar')->name('logistica.catalogo-parada.importar');
    Route::put('/logistica/catalogo-parada/{id}', [EppPageController::class, 'updateToolCatalog'])->middleware('web.permission:epps,editar')->name('logistica.catalogo-parada.update');
    Route::post('/logistica/catalogo-parada/{id}/eliminar', [EppPageController::class, 'destroyToolCatalog'])->middleware('web.permission:epps,eliminar')->name('logistica.catalogo-parada.destroy');
    Route::get('/epps/devoluciones', [EppCatalogReturnController::class, 'create'])->middleware('web.permission:epps,registrar')->name('epps.catalog-returns.create');
    Route::post('/epps/devoluciones', [EppCatalogReturnController::class, 'store'])->middleware('web.permission:epps,registrar')->name('epps.catalog-returns.store');
    Route::get('/epps/entregas-firma/{operation}', [EppDeliverySignatureController::class, 'review'])->middleware('web.permission:epps,confirmar_entrega|confirmar_devolucion')->name('epps.delivery-signature.review');
    Route::post('/epps/entregas-firma/{operation}', [EppDeliverySignatureController::class, 'confirm'])->middleware('web.permission:epps,confirmar_entrega|confirmar_devolucion')->name('epps.delivery-signature.confirm');
    Route::post('/epps/entregas', [EppPageController::class, 'storeEntrega'])->middleware('web.permission:epps,registrar')->name('epps.entregas.store');
    Route::post('/epps/entregas/{id}/cerrar', [EppPageController::class, 'closeEntrega'])->middleware('web.permission:epps,registrar')->name('epps.entregas.close');
    Route::put('/epps/entregas/{id}', [EppPageController::class, 'updateEntrega'])->middleware('web.permission:epps,actualizar')->name('epps.entregas.update');
    Route::post('/epps/entregas/{id}/eliminar', [EppPageController::class, 'destroyEntrega'])->middleware('web.permission:epps,eliminar')->name('epps.entregas.destroy');

    // RQ Mina
    Route::get('/rq-mina', [RQMinaPageController::class, 'index'])->middleware('web.permission:rq_mina,ver')->name('rq-mina.index');
    Route::get('/rq-mina/personal/buscar', [RQMinaPageController::class, 'buscarPersonal'])->middleware('web.permission:rq_mina,ver')->name('rq-mina.personal.buscar');
    Route::get('/rq-mina/opciones-campo', [RQMinaPageController::class, 'opcionesCampo'])->middleware('web.permission:rq_mina,ver')->name('rq-mina.opciones-campo.index');
    Route::post('/rq-mina/opciones-campo', [RQMinaPageController::class, 'guardarOpcionCampo'])->middleware('web.permission:rq_mina,configurar')->name('rq-mina.opciones-campo.store');
    Route::delete('/rq-mina/opciones-campo/{optionId}', [RQMinaPageController::class, 'eliminarOpcionCampo'])->middleware('web.permission:rq_mina,configurar')->name('rq-mina.opciones-campo.destroy');
    Route::get('/rq-mina/create', [RQMinaPageController::class, 'create'])->middleware('web.permission:rq_mina,crear|duplicar')->name('rq-mina.create');
    Route::get('/rq-mina/{id}/edit', [RQMinaPageController::class, 'edit'])->middleware('web.permission:rq_mina,editar')->name('rq-mina.edit');
    Route::get('/rq-mina/{id}/plan/importar', [RQMinaPageController::class, 'importarPlan'])->middleware('web.permission:rq_mina,importar')->name('rq-mina.plan.importar');
    Route::get('/rq-mina/{id}/plan', [RQMinaPageController::class, 'plan'])->middleware('web.permission:rq_mina,editar')->name('rq-mina.plan');
    Route::get('/rq-mina/{rqMina}/dashboard', [ParadaDashboardController::class, 'show'])->middleware('web.permission:rq_mina,ver')->name('rq-mina.dashboard');
    Route::get('/rq-mina/{rqMina}/dashboard/data', [ParadaDashboardController::class, 'data'])->middleware('web.permission:rq_mina,ver')->name('rq-mina.dashboard.data');
    Route::post('/rq-mina/{rqMina}/dashboard/recalcular', [ParadaDashboardController::class, 'recalculate'])->middleware('web.permission:rq_mina,actualizar')->name('rq-mina.dashboard.recalculate');
    Route::get('/rq-mina/{rqMina}/dashboard/exportar-excel', [ParadaDashboardController::class, 'export'])->middleware('web.permission:rq_mina,ver')->name('rq-mina.dashboard.export');
    Route::get('/rq-mina/{rqMina}/dashboard/imprimir', [ParadaDashboardController::class, 'print'])->middleware('web.permission:rq_mina,ver')->name('rq-mina.dashboard.print');
    Route::get('/rq-mina/{id}/exportar-excel', [RQMinaPageController::class, 'export'])
        ->middleware(['web.permission:rq_mina,ver', 'web.permission:rq_mina,exportar'])
        ->name('rq-mina.export');
    Route::get('/rq-mina/{id}', [RQMinaPageController::class, 'show'])->middleware('web.permission:rq_mina,ver')->name('rq-mina.show');

    // RQ Proserge
    Route::get('/rq-proserge', [RQProsergePageController::class, 'index'])->middleware('web.permission:rq_proserge,ver')->name('rq-proserge.index');
    Route::get('/rq-proserge/personal/buscar', [RQProsergePageController::class, 'buscarPersonal'])->middleware('web.permission:rq_proserge,asignar')->name('rq-proserge.personal.buscar');
    Route::get('/rq-proserge/create', [RQProsergePageController::class, 'create'])->middleware('web.permission:rq_proserge,crear')->name('rq-proserge.create');
    Route::get('/rq-proserge/{id}/edit', [RQProsergePageController::class, 'edit'])->middleware('web.permission:rq_proserge,editar')->name('rq-proserge.edit');
    Route::get('/rq-proserge/{id}', [RQProsergePageController::class, 'show'])->middleware('web.permission:rq_proserge,ver')->name('rq-proserge.show');

    // Bienestar
    Route::get('/bienestar', [BienestarPageController::class, 'index'])->middleware('web.permission:bienestar,ver')->name('bienestar.index');
    Route::get('/bienestar/bloqueos/nuevo', [BienestarPageController::class, 'createBloqueo'])->middleware('web.permission:bienestar,crear')->name('bienestar.bloqueos.create');
    Route::post('/bienestar/bloqueos', [BienestarPageController::class, 'storeBloqueoGeneral'])->middleware('web.permission:bienestar,crear')->name('bienestar.bloqueos.store-general');
    Route::get('/bienestar/bloqueos/{bloqueoId}/editar', [BienestarPageController::class, 'editBloqueo'])->middleware('web.permission:bienestar,editar|actualizar')->name('bienestar.bloqueos.edit');
    Route::put('/bienestar/bloqueos/{bloqueoId}', [BienestarPageController::class, 'updateBloqueo'])->middleware('web.permission:bienestar,editar|actualizar')->name('bienestar.bloqueos.update');
    Route::post('/bienestar/bloqueos/{bloqueoId}/anular', [BienestarPageController::class, 'anularBloqueo'])->middleware('web.permission:bienestar,eliminar|anular')->name('bienestar.bloqueos.anular');
    Route::get('/bienestar/{id}', [BienestarPageController::class, 'show'])->middleware('web.permission:bienestar,ver')->name('bienestar.show');
    Route::post('/bienestar/{id}/bloqueos', [BienestarPageController::class, 'storeBloqueo'])->middleware('web.permission:bienestar,crear')->name('bienestar.bloqueos.store');

    // Asistencia (main dashboard)
    Route::get('/asistencia', [AsistenciaPageController::class, 'index'])->middleware('web.permission:asistencias,ver')->name('asistencia.index');
    Route::get('/asistencia/resumen', [AsistenciaPageController::class, 'resumen'])->middleware('web.permission:asistencias,ver')->name('asistencia.resumen');
    Route::get('/asistencia/mina', [AsistenciaPageController::class, 'mina'])->middleware('web.permission:asistencias,ver')->name('asistencia.mina');
    Route::get('/asistencia/parada', [AsistenciaPageController::class, 'parada'])->middleware('web.permission:asistencias,ver')->name('asistencia.parada');
    Route::get('/asistencia/supervisor', [AsistenciaPageController::class, 'supervisor'])->middleware('web.permission:asistencias,ver')->name('asistencia.supervisor');
    Route::get('/asistencia/personal', [AsistenciaPageController::class, 'personal'])->middleware('web.permission:asistencias,ver')->name('asistencia.personal');
    Route::get('/asistencia/alertas', [AsistenciaPageController::class, 'alertas'])->middleware('web.permission:asistencias,ver')->name('asistencia.alertas');
    Route::get('/asistencia/grupos', [AsistenciaPageController::class, 'grupos'])->middleware('web.permission:asistencias,ver')->name('asistencia.grupos');
    Route::get('/asistencia/grupos/{grupoId}', [AsistenciaPageController::class, 'show'])->middleware('web.permission:asistencias,ver')->name('asistencia.show');
    Route::get('/asistencia/grupos/{grupoId}/marcar', [AsistenciaPageController::class, 'marcar'])->middleware('web.permission:asistencias,registrar')->name('asistencia.marcar');
    Route::get('/asistencia/grupos/{grupoId}/masivo', [AsistenciaPageController::class, 'masivo'])->middleware('web.permission:asistencias,registrar')->name('asistencia.masivo');

    // Faltas
    Route::get('/faltas', [FaltasPageController::class, 'index'])->middleware('web.permission:faltas,ver')->name('faltas.index');
    Route::get('/faltas/{id}', [FaltasPageController::class, 'show'])->middleware('web.permission:faltas,ver')->name('faltas.show');
    Route::get('/faltas/{id}/corregir', [FaltasPageController::class, 'corregir'])->middleware('web.permission:faltas,corregir')->name('faltas.corregir');

    // Evaluaciones
    Route::get('/evaluaciones', [EvaluacionDesempenoPageController::class, 'index'])->middleware('web.permission:evaluaciones,ver_desempeno|evaluar_desempeno|ver_supervisores|evaluar_supervisores|ver_residentes|evaluar_residentes')->name('evaluaciones.index');
    Route::get('/evaluaciones/revisiones-asistencia', [\App\Modules\Evaluaciones\Controllers\EvaluacionAsistenciaRevisionController::class, 'index'])
        ->middleware('web.permission:evaluaciones,ver_desempeno|evaluar_desempeno')->name('evaluaciones.revisiones-asistencia');
    Route::post('/evaluaciones/revisiones-asistencia/{id}', [\App\Modules\Evaluaciones\Controllers\EvaluacionAsistenciaRevisionController::class, 'resolve'])
        ->middleware('web.permission:evaluaciones,evaluar_desempeno')->name('evaluaciones.revisiones-asistencia.resolve');
    Route::get('/evaluaciones/historico/importar', [EvaluacionesHistoricalImportPageController::class, 'index'])->middleware('web.permission:evaluaciones,administrar')->name('evaluaciones.historico.importar');
    Route::post('/evaluaciones/historico/revisar', [EvaluacionesHistoricalImportPageController::class, 'preview'])->middleware('web.permission:evaluaciones,administrar')->name('evaluaciones.historico.preview');
    Route::post('/evaluaciones/historico/confirmar', [EvaluacionesHistoricalImportPageController::class, 'confirm'])->middleware('web.permission:evaluaciones,administrar')->name('evaluaciones.historico.confirmar');
    Route::get('/evaluaciones/historico/{lote}/reporte', [EvaluacionesHistoricalImportPageController::class, 'report'])->middleware('web.permission:evaluaciones,administrar')->whereUuid('lote')->name('evaluaciones.historico.reporte');
    Route::get('/evaluaciones/personal/buscar', [EvaluacionDesempenoPageController::class, 'searchPersonal'])->middleware('web.permission:evaluaciones,evaluar_desempeno|evaluar_supervisores|evaluar_residentes')->name('evaluaciones.personal.buscar');
    Route::get('/evaluaciones/desempeno', [EvaluacionDesempenoPageController::class, 'index'])->middleware('web.permission:evaluaciones,ver_desempeno|evaluar_desempeno')->name('evaluaciones.desempeno.index');
    Route::get('/evaluaciones/desempeno/create', [EvaluacionDesempenoPageController::class, 'create'])->middleware('web.permission:evaluaciones,evaluar_desempeno')->name('evaluaciones.desempeno.create');
    Route::get('/evaluaciones/desempeno/promedios', [EvaluacionDesempenoPageController::class, 'promedios'])->middleware('web.permission:evaluaciones,ver_desempeno|evaluar_desempeno')->name('evaluaciones.desempeno.promedios');
    Route::get('/evaluaciones/desempeno/comparacion', [EvaluacionDesempenoPageController::class, 'comparacion'])->middleware('web.permission:evaluaciones,ver_desempeno|evaluar_desempeno')->name('evaluaciones.desempeno.comparacion');
    Route::get('/evaluaciones/desempeno/{id}', [EvaluacionDesempenoPageController::class, 'show'])->middleware('web.permission:evaluaciones,ver_desempeno|evaluar_desempeno')->name('evaluaciones.desempeno.show');
    Route::get('/evaluaciones/desempeno/{id}/edit', [EvaluacionDesempenoPageController::class, 'edit'])->middleware('web.permission:evaluaciones,editar')->name('evaluaciones.desempeno.edit');

    Route::get('/evaluaciones/supervisor', [EvaluacionDesempenoPageController::class, 'index'])->middleware('web.permission:evaluaciones,ver_supervisores|evaluar_supervisores')->name('evaluaciones.supervisor');
    Route::get('/evaluaciones/residentes', [EvaluacionDesempenoPageController::class, 'index'])->middleware('web.permission:evaluaciones,ver_residentes|evaluar_residentes')->name('evaluaciones.residentes');

    // Usuarios
    Route::get('/usuarios', [UsuarioPageController::class, 'index'])->middleware('web.permission:usuarios,ver')->name('usuarios.index');
    Route::prefix('usuarios/asignar-roles')->middleware(['web.permission:usuarios,ver', 'web.permission:usuarios,asignar'])->group(function (): void {
        Route::get('/', [\App\Modules\Seguridad\Controllers\BulkRoleAssignmentController::class, 'index'])->name('usuarios.asignar-roles.index');
        Route::post('/vista-previa', [\App\Modules\Seguridad\Controllers\BulkRoleAssignmentController::class, 'preview'])->name('usuarios.asignar-roles.preview');
        Route::post('/confirmar', [\App\Modules\Seguridad\Controllers\BulkRoleAssignmentController::class, 'confirm'])->name('usuarios.asignar-roles.confirm');
    });
    Route::get('/usuarios/crear', [UsuarioPageController::class, 'create'])->middleware('web.permission:usuarios,crear')->name('usuarios.create');
    Route::get('/usuarios/buscar-trabajadores', [UsuarioPageController::class, 'buscarTrabajadores'])->middleware('web.permission:usuarios,crear')->name('usuarios.buscar-trabajadores');
    Route::middleware(['web.permission:usuarios,crear', 'web.permission:usuarios,asignar'])->group(function (): void {
        Route::get('/usuarios/crear/varios', [UsuarioAltaLoteController::class, 'create'])->name('usuarios.lotes.create');
        Route::post('/usuarios/lotes', [UsuarioAltaLoteController::class, 'store'])->name('usuarios.lotes.store');
        Route::get('/usuarios/lotes/{lote}', [UsuarioAltaLoteController::class, 'show'])->whereUuid('lote')->name('usuarios.lotes.show');
        Route::post('/usuarios/lotes/{lote}/excel', [UsuarioAltaLoteController::class, 'export'])->whereUuid('lote')->name('usuarios.lotes.export');
    });
    Route::post('/usuarios', [UsuarioPageController::class, 'store'])->middleware('web.permission:usuarios,crear')->name('usuarios.store');
    Route::get('/usuarios/{id}', [UsuarioPageController::class, 'show'])->middleware('web.permission:usuarios,ver')->name('usuarios.show');
    Route::get('/usuarios/{id}/editar', [UsuarioPageController::class, 'edit'])->middleware('web.permission:usuarios,editar|actualizar')->name('usuarios.edit');
    Route::put('/usuarios/{id}', [UsuarioPageController::class, 'update'])->middleware('web.permission:usuarios,editar|actualizar|asignar|activar|desactivar')->name('usuarios.update');
    Route::delete('/usuarios/{id}', [UsuarioPageController::class, 'destroy'])->middleware('web.permission:usuarios,eliminar')->name('usuarios.destroy');
    Route::post('/usuarios/{id}/estado', [UsuarioPageController::class, 'toggleEstado'])->middleware('web.permission:usuarios,activar|desactivar')->name('usuarios.toggle-estado');
    Route::post('/usuarios/{id}/password', [UsuarioPageController::class, 'updatePassword'])->middleware('web.permission:usuarios,configurar')->name('usuarios.password');
    Route::post('/usuarios/{id}/update-password', [UsuarioPageController::class, 'updatePassword'])->middleware('web.permission:usuarios,configurar')->name('usuarios.update-password');
    Route::post('/usuarios/{id}/notificaciones', [UsuarioPageController::class, 'updateNotificationPreferences'])->middleware('web.permission:usuarios,configurar')->name('usuarios.notificaciones');
    Route::get('/usuarios/{usuarioId}/scope', [UsuarioPageController::class, 'editarScope'])->middleware('web.permission:usuarios,scope')->name('usuarios.scope');

    // Catálogos - Hub
    Route::get('/catalogos', [CatalogoHubController::class, 'index'])->middleware('web.permission:catalogos,ver')->name('catalogos.index');
    Route::get('/catalogos/minas', [MinaPageController::class, 'index'])->middleware('web.permission:minas,ver')->name('catalogos.minas.index');
    Route::get('/catalogos/minas/crear', [MinaPageController::class, 'create'])->middleware('web.permission:minas,crear')->name('catalogos.minas.create');
    Route::post('/catalogos/minas', [MinaPageController::class, 'store'])->middleware('web.permission:minas,crear')->name('catalogos.minas.store');
    Route::get('/catalogos/minas/{id}', [MinaPageController::class, 'show'])->middleware('web.permission:minas,ver')->name('catalogos.minas.show');
    Route::get('/catalogos/minas/{id}/editar', [MinaPageController::class, 'edit'])->middleware('web.permission:minas,editar')->name('catalogos.minas.edit');
    Route::put('/catalogos/minas/{id}', [MinaPageController::class, 'update'])->middleware('web.permission:minas,actualizar')->name('catalogos.minas.update');
    Route::post('/catalogos/minas/{id}/inactivar', [MinaPageController::class, 'inactivate'])->middleware('web.permission:minas,desactivar')->name('catalogos.minas.inactivate');
    Route::post('/catalogos/minas/{id}/eliminar', [MinaPageController::class, 'destroy'])->middleware('web.permission:minas,eliminar')->name('catalogos.minas.destroy');
    Route::post('/catalogos/minas/{id}/eliminar-definitivo', [MinaPageController::class, 'forceDestroy'])->middleware('web.permission:minas,eliminar')->name('catalogos.minas.force-destroy');
    Route::get('/catalogos/talleres', [TallerPageController::class, 'index'])->middleware('web.permission:talleres,ver')->name('catalogos.talleres.index');
    Route::get('/catalogos/talleres/crear', [TallerPageController::class, 'create'])->middleware('web.permission:talleres,crear')->name('catalogos.talleres.create');
    Route::post('/catalogos/talleres', [TallerPageController::class, 'store'])->middleware('web.permission:talleres,crear')->name('catalogos.talleres.store');
    Route::get('/catalogos/talleres/{id}', [TallerPageController::class, 'show'])->middleware('web.permission:talleres,ver')->name('catalogos.talleres.show');
    Route::get('/catalogos/talleres/{id}/editar', [TallerPageController::class, 'edit'])->middleware('web.permission:talleres,editar')->name('catalogos.talleres.edit');
    Route::put('/catalogos/talleres/{id}', [TallerPageController::class, 'update'])->middleware('web.permission:talleres,actualizar')->name('catalogos.talleres.update');
    Route::post('/catalogos/talleres/{id}/eliminar', [TallerPageController::class, 'destroy'])->middleware('web.permission:talleres,eliminar')->name('catalogos.talleres.destroy');
    Route::get('/catalogos/oficinas', [OficinaPageController::class, 'index'])->middleware('web.permission:oficinas,ver')->name('catalogos.oficinas.index');
    Route::get('/catalogos/oficinas/crear', [OficinaPageController::class, 'create'])->middleware('web.permission:oficinas,crear')->name('catalogos.oficinas.create');
    Route::post('/catalogos/oficinas', [OficinaPageController::class, 'store'])->middleware('web.permission:oficinas,crear')->name('catalogos.oficinas.store');
    Route::get('/catalogos/oficinas/{id}', [OficinaPageController::class, 'show'])->middleware('web.permission:oficinas,ver')->name('catalogos.oficinas.show');
    Route::get('/catalogos/oficinas/{id}/editar', [OficinaPageController::class, 'edit'])->middleware('web.permission:oficinas,editar')->name('catalogos.oficinas.edit');
    Route::put('/catalogos/oficinas/{id}', [OficinaPageController::class, 'update'])->middleware('web.permission:oficinas,actualizar')->name('catalogos.oficinas.update');
    Route::post('/catalogos/oficinas/{id}/eliminar', [OficinaPageController::class, 'destroy'])->middleware('web.permission:oficinas,eliminar')->name('catalogos.oficinas.destroy');
    Route::get('/catalogos/paraderos', [ParaderoPageController::class, 'index'])->middleware('web.permission:minas,ver')->name('catalogos.paraderos.index');
    Route::get('/catalogos/paraderos/{id}', [ParaderoPageController::class, 'show'])->middleware('web.permission:minas,ver')->name('catalogos.paraderos.show');

    // Roles y Permisos
    Route::get('/seguridad/roles', [RolPageController::class, 'index'])->middleware('web.permission:roles,ver')->name('seguridad.roles.index');
    Route::get('/seguridad/roles/crear', [RolPageController::class, 'create'])->middleware('web.permission:roles,crear')->name('seguridad.roles.create');
    Route::post('/seguridad/roles', [RolPageController::class, 'store'])->middleware('web.permission:roles,crear')->name('seguridad.roles.store');
    Route::get('/seguridad/roles/{id}', [RolPageController::class, 'show'])->middleware('web.permission:roles,ver')->name('seguridad.roles.show');
    Route::get('/seguridad/roles/{id}/editar', [RolPageController::class, 'edit'])->middleware('web.permission:roles,editar|actualizar')->name('seguridad.roles.edit');
    Route::put('/seguridad/roles/{id}', [RolPageController::class, 'update'])->middleware('web.permission:roles,editar|actualizar')->name('seguridad.roles.update');
    Route::post('/seguridad/roles/{id}/duplicar', [RolPageController::class, 'duplicate'])->middleware('web.permission:roles,duplicar')->name('seguridad.roles.duplicate');
    Route::post('/seguridad/roles/{id}/estado', [RolPageController::class, 'toggleEstado'])->middleware('web.permission:roles,activar|desactivar')->name('seguridad.roles.toggle');
    Route::get('/seguridad/permisos', [PermisoPageController::class, 'index'])->middleware('web.permission:roles,ver')->name('seguridad.permisos.index');

    // POST Routes
    Route::post('/rq-mina', [RQMinaPageController::class, 'store'])->middleware('web.permission:rq_mina,crear')->name('rq-mina.store');
    Route::put('/rq-mina/{id}', [RQMinaPageController::class, 'update'])->middleware('web.permission:rq_mina,actualizar')->name('rq-mina.update');
    Route::put('/rq-mina/{id}/plan', [RQMinaPageController::class, 'updatePlan'])->middleware('web.permission:rq_mina,actualizar')->name('rq-mina.plan.update');
    Route::post('/rq-mina/{rqMinaId}/planes', [RQMinaPlanController::class, 'store'])->middleware('web.permission:rq_mina,actualizar')->name('rq-mina.planes.store');
    Route::put('/rq-mina/{rqMinaId}/planes/{planId}', [RQMinaPlanController::class, 'update'])->middleware('web.permission:rq_mina,actualizar')->name('rq-mina.planes.update');
    Route::post('/rq-mina/{rqMinaId}/planes/{planId}/duplicar', [RQMinaPlanController::class, 'duplicate'])->middleware('web.permission:rq_mina,actualizar')->name('rq-mina.planes.duplicate');
    Route::post('/rq-mina/{rqMinaId}/planes/{planId}/archivar', [RQMinaPlanController::class, 'archive'])->middleware('web.permission:rq_mina,actualizar')->name('rq-mina.planes.archive');
    Route::post('/rq-mina/{id}/enviar', [RQMinaPageController::class, 'enviar'])->middleware('web.permission:rq_mina,enviar')->name('rq-mina.enviar');
    Route::post('/rq-mina/{id}/eliminar', [RQMinaPageController::class, 'destroy'])->middleware('web.permission:rq_mina,eliminar')->name('rq-mina.destroy');

    Route::post('/rq-proserge', [RQProsergePageController::class, 'store'])->middleware('web.permission:rq_proserge,crear')->name('rq-proserge.store');
    Route::put('/rq-proserge/{id}', [RQProsergePageController::class, 'update'])->middleware('web.permission:rq_proserge,actualizar')->name('rq-proserge.update');
    Route::post('/rq-proserge/{id}/asignar', [RQProsergePageController::class, 'asignar'])->middleware('web.permission:rq_proserge,asignar')->name('rq-proserge.asignar');
    Route::post('/rq-proserge/{id}/desasignar', [RQProsergePageController::class, 'desasignar'])->middleware('web.permission:rq_proserge,asignar')->name('rq-proserge.desasignar');
    Route::patch('/rq-proserge/{id}/asignaciones/{detalleId}', [RQProsergePageController::class, 'actualizarAsignacion'])->middleware('web.permission:rq_proserge,asignar')->name('rq-proserge.asignaciones.update');
    Route::post('/rq-proserge/{id}/asignaciones/{detalleId}/retirar', [RQProsergePageController::class, 'retirarAsignacion'])->middleware('web.permission:rq_proserge,asignar')->name('rq-proserge.asignaciones.retirar');
    Route::post('/rq-proserge/{id}/asignaciones/{detalleId}/reemplazar', [RQProsergePageController::class, 'reemplazarAsignacion'])->middleware('web.permission:rq_proserge,asignar')->name('rq-proserge.asignaciones.reemplazar');

    Route::post('/man-power/grupos', [ManPowerPageController::class, 'storeGrupo'])->middleware('web.permission:man_power,crear')->name('man-power.guardar-grupo');
    Route::put('/man-power/grupos/{id}', [ManPowerPageController::class, 'updateGrupo'])->middleware('web.permission:man_power,actualizar')->name('man-power.actualizar-grupo');
    Route::post('/man-power/grupos/{id}/agregar-personal', [ManPowerPageController::class, 'agregarPersonal'])->middleware('web.permission:man_power,asignar')->name('man-power.agregar-personal');
    Route::post('/man-power/grupos/{id}/quitar-personal', [ManPowerPageController::class, 'quitarPersonal'])->middleware('web.permission:man_power,asignar')->name('man-power.quitar-personal');
    Route::post('/man-power/grupos/{id}/integrantes/{detalleId}/retirar', [ManPowerPageController::class, 'retirarPersonal'])->middleware('web.permission:man_power,asignar')->name('man-power.retirar-personal');
    Route::post('/man-power/grupos/{id}/integrantes/{detalleId}/reubicar', [ManPowerPageController::class, 'reubicarPersonal'])->middleware('web.permission:man_power,asignar')->name('man-power.reubicar-personal');
    Route::post('/man-power/grupos/{id}/integrantes/{detalleId}/responsable', [ManPowerPageController::class, 'asignarResponsable'])->middleware('web.permission:man_power,asignar')->name('man-power.asignar-responsable');
    Route::post('/man-power/grupos/copiar-dia', [ManPowerPageController::class, 'copiarGruposDia'])->middleware('web.permission:man_power,duplicar')->name('man-power.copiar-grupos-dia');
    Route::post('/man-power/grupos/copiar-rango', [ManPowerPageController::class, 'copiarGruposRango'])->middleware('web.permission:man_power,duplicar')->name('man-power.copiar-grupos-rango');
    Route::post('/man-power/grupos/cancelar-dia', [ManPowerPageController::class, 'cancelarGruposDia'])->middleware('web.permission:man_power,actualizar|editar')->name('man-power.cancelar-grupos-dia');
    Route::post('/man-power/grupos/{id}/copiar', [ManPowerPageController::class, 'copiarGrupo'])->middleware('web.permission:man_power,duplicar')->name('man-power.copiar-grupo');
    Route::post('/man-power/cargos/{detalleId}/compartir', [ManPowerPageController::class, 'updateCargoSharing'])->middleware('web.permission:man_power,actualizar')->name('man-power.cargos.compartir');

    Route::post('/asistencia/grupos/{grupoId}/marcar', [AsistenciaPageController::class, 'marcarPost'])->middleware('web.permission:asistencias,registrar')->name('asistencia.marcar-post');
    Route::post('/asistencia/grupos/{grupoId}/marcar-masivo', [AsistenciaPageController::class, 'marcarMasivoPost'])->middleware('web.permission:asistencias,registrar')->name('asistencia.marcar-masivo-post');
    Route::post('/asistencia/grupos/{grupoId}/cerrar', [AsistenciaPageController::class, 'cerrar'])->middleware('web.permission:asistencias,cerrar')->name('asistencia.cerrar');
    Route::post('/asistencia/grupos/{grupoId}/reabrir', [AsistenciaPageController::class, 'reabrir'])->middleware('web.permission:asistencias,reabrir')->name('asistencia.reabrir');

    Route::post('/faltas/{id}/corregir-asistencia', [FaltasPageController::class, 'corregirPost'])->middleware('web.permission:faltas,corregir')->name('faltas.corregir-post');
    Route::post('/faltas/{id}/anular', [FaltasPageController::class, 'anular'])->middleware('web.permission:faltas,anular')->name('faltas.anular');

    Route::post('/evaluaciones/desempeno', [EvaluacionDesempenoPageController::class, 'storeDaily'])->middleware('web.permission:evaluaciones,evaluar_desempeno')->name('evaluaciones.desempeno.store');
    Route::post('/evaluaciones/desempeno/directa', [EvaluacionDesempenoPageController::class, 'storeDirect'])->middleware('web.permission:evaluaciones,evaluar_desempeno')->name('evaluaciones.desempeno.directa.store');
    Route::post('/evaluaciones/supervisores', [EvaluacionDesempenoPageController::class, 'storeSupervisor'])->middleware('web.permission:evaluaciones,evaluar_supervisores')->name('evaluaciones.supervisores.store');
    Route::post('/evaluaciones/supervisores/{id}/regularizar', [EvaluacionDesempenoPageController::class, 'regularizeSupervisor'])->middleware('web.permission:evaluaciones,editar|actualizar')->whereUuid('id')->name('evaluaciones.supervisores.regularizar');
    Route::post('/evaluaciones/supervisores/{id}/seguimiento', [EvaluacionDesempenoPageController::class, 'followUpSupervisor'])->middleware('web.permission:evaluaciones,editar|actualizar')->whereUuid('id')->name('evaluaciones.supervisores.seguimiento');
    Route::post('/evaluaciones/residentes', [EvaluacionDesempenoPageController::class, 'storeResident'])->middleware('web.permission:evaluaciones,evaluar_residentes')->name('evaluaciones.residentes.store');
    Route::put('/evaluaciones/desempeno/{id}', [EvaluacionDesempenoPageController::class, 'update'])->middleware('web.permission:evaluaciones,actualizar')->name('evaluaciones.desempeno.update');
    Route::delete('/evaluaciones/desempeno/{id}', [EvaluacionDesempenoPageController::class, 'destroy'])->middleware('web.permission:evaluaciones,eliminar')->whereUuid('id')->name('evaluaciones.desempeno.destroy');

    Route::put('/usuarios/{usuarioId}/mina-scope', [UsuarioPageController::class, 'syncScope'])->middleware('web.permission:usuarios,scope')->name('usuarios.scope-update');
    Route::put('/usuarios/{usuarioId}/scope', [UsuarioPageController::class, 'syncScope'])->middleware('web.permission:usuarios,scope')->name('usuarios.scope.sync');
});
