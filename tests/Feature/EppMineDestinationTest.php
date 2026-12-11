<?php

namespace Tests\Feature;

use App\Models\EppAlmacen;
use App\Models\EppOperacion;
use App\Models\Mina;
use App\Models\Personal;
use App\Models\PersonalMina;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\UsuarioMinaScope;
use App\Modules\Catalogos\Services\MinaCatalogService;
use App\Modules\Epps\Services\EppAcceptanceService;
use App\Modules\Epps\Services\EppCatalogReturnService;
use App\Modules\Epps\Services\EppDeliverySignatureService;
use App\Modules\Epps\Services\EppKardexExcelService;
use App\Modules\Epps\Services\EppKardexMovementService;
use App\Modules\Epps\Services\EppService;
use App\Modules\Epps\Support\EppCanonicalPayload;
use App\Support\Rbac\PermissionCatalog;
use App\Support\Rbac\PermissionMatrix;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EppMineDestinationTest extends TestCase
{
    use DatabaseTransactions;

    private Usuario $actor;

    private Personal $worker;

    private Mina $mine;

    private Mina $otherMine;

    private array $input;

    private array $session;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('proserge_app_test', DB::connection()->getDatabaseName());
        Storage::fake('local');
        $role = Rol::query()->firstOrCreate(['nombre' => 'ADMIN'], ['id' => (string) Str::uuid(), 'estado' => 'ACTIVO']);
        $this->actor = Usuario::query()->create(['id' => (string) Str::uuid(), 'email' => Str::uuid().'@test.local', 'password' => bcrypt('secret'), 'rol_id' => $role->id, 'estado' => 'ACTIVO']);
        $this->worker = Personal::query()->create(['id' => (string) Str::uuid(), 'dni' => (string) random_int(10000000, 99999999), 'nombre_completo' => 'PRUEBA DESTINO EPP', 'puesto' => 'OPERARIO', 'estado' => 'ACTIVO', 'qr_code' => (string) Str::uuid()]);
        $this->mine = $this->mine('DESTINO A');
        $this->otherMine = $this->mine('DESTINO B');
        $product = app(EppService::class)->storeCatalog(['nombre' => 'CASCO DESTINO', 'vida_util_dias' => 365]);
        $this->input = ['personal_id' => $this->worker->id, 'epp_id' => $product->id, 'cantidad' => 3, 'fecha_entrega' => '2026-10-01', 'mina_destino_id' => $this->mine->id, 'submission_uuid' => (string) Str::uuid()];
        $this->session = ['auth_token' => 'test-token', 'user_id' => $this->actor->id, 'user' => ['id' => $this->actor->id, 'permissions' => PermissionMatrix::effectivePermissions($this->actor)]];
    }

    public function test_delivery_requires_destination_without_requiring_a_stop(): void
    {
        $input = $this->input;
        unset($input['mina_destino_id']);
        $this->withSession($this->session)->postJson(route('epps.entregas.store'), $input)->assertUnprocessable()->assertJsonValidationErrors('mina_destino_id');
        $this->post(route('epps.entregas.store'), $this->input)->assertSessionHasNoErrors();
        $operation = EppOperacion::query()->where('submission_uuid', $this->input['submission_uuid'])->firstOrFail();
        $this->assertSame($this->mine->id, $operation->resumen_json['destination']['mine_id']);
        $this->post(route('epps.delivery-signature.confirm', $operation), $this->signature($operation))->assertSessionHasNoErrors();
        $delivery = $operation->entregas()->firstOrFail();
        $this->assertSame($this->mine->id, $delivery->mina_destino_id);
        $this->assertSame($this->mine->nombre, $delivery->mina_destino_nombre_snapshot);
        $this->assertTrue(app(EppAcceptanceService::class)->verify($operation->fresh()->aceptacion)['valid']);
        $page = app(EppService::class)->pageData(['mina_id' => $this->mine->id], $this->actor);
        $this->assertSame(1, $page['entregas']->total());
        $this->assertSame(3, $page['conteos']['unidades_entregadas']);
        $this->assertSame(3, $page['conteos']['unidades_pendientes']);
        $this->assertSame(0, $page['entregas']->first()['dias_uso_efectivo']);
        $this->assertSame(0, app(EppService::class)->pageData(['mina_id' => $this->otherMine->id], $this->actor)['entregas']->total());
    }

    public function test_batch_destination_is_frozen_and_retry_does_not_duplicate_deliveries(): void
    {
        $input = $this->input + ['items' => [['epp_id' => $this->input['epp_id'], 'cantidad' => 2], ['epp_id' => $this->input['epp_id'], 'cantidad' => 1]]];
        $operation = app(EppDeliverySignatureService::class)->prepare($input, $this->actor);
        $this->withSession($this->session)->post(route('epps.delivery-signature.confirm', $operation), $this->signature($operation))->assertSessionHasNoErrors();
        $this->post(route('epps.delivery-signature.confirm', $operation), $this->signature($operation))->assertSessionHasNoErrors();
        $this->assertSame(2, $operation->entregas()->count());
        $this->assertSame([$this->mine->id], $operation->entregas()->pluck('mina_destino_id')->unique()->all());
        $this->expectException(\InvalidArgumentException::class);
        app(EppDeliverySignatureService::class)->prepare(array_replace($input, ['mina_destino_id' => $this->otherMine->id]), $this->actor);
    }

    public function test_kardex_includes_accepted_alternative_delivery_date_format(): void
    {
        $input = array_replace($this->input, ['fecha_entrega' => '2026/10/01']);
        $this->withSession($this->session)->post(route('epps.entregas.store'), $input)->assertSessionHasNoErrors();
        $operation = EppOperacion::query()->where('submission_uuid', $input['submission_uuid'])->firstOrFail();
        $this->post(route('epps.delivery-signature.confirm', $operation), $this->signature($operation))->assertSessionHasNoErrors();
        $this->assertSame('2026-10-01', $operation->entregas()->firstOrFail()->fecha_entrega->toDateString());

        $events = app(EppKardexMovementService::class)->events($this->worker, $this->actor, '2026-10-01', '2026-10-01', false, $this->mine->id);
        $this->assertSame(['2026-10-01'], array_column($events, 'date'));
    }

    public function test_catalog_batch_preserves_each_item_date_in_review_delivery_and_kardex(): void
    {
        $gloves = app(EppService::class)->storeCatalog(['nombre' => 'GUANTES PARA FECHAS', 'vida_util_dias' => 90]);
        $input = array_diff_key($this->input, array_flip(['epp_id', 'cantidad', 'fecha_entrega']));
        $input['items'] = [
            ['epp_id' => $this->input['epp_id'], 'cantidad' => 2, 'fecha_entrega' => '2026-10-08'],
            ['epp_id' => $gloves->id, 'cantidad' => 1, 'fecha_entrega' => '2026-10-02'],
        ];
        $this->withSession($this->session)->post(route('epps.entregas.store'), array_replace($input, ['items' => json_encode($input['items'])]))->assertSessionHasNoErrors();
        $operation = EppOperacion::query()->where('submission_uuid', $input['submission_uuid'])->firstOrFail();
        $review = $this->get(route('epps.delivery-signature.review', $operation))->assertOk();
        $review->assertSeeInOrder(['CASCO DESTINO', '08/10/2026', 'GUANTES PARA FECHAS', '02/10/2026']);
        $this->assertSame(0, $operation->entregas()->count());
        $this->post(route('epps.delivery-signature.confirm', $operation), $this->signature($operation))->assertSessionHasNoErrors();

        $this->assertSame([
            $gloves->id => ['2026-10-02', 1],
            $this->input['epp_id'] => ['2026-10-08', 2],
        ], $operation->entregas()->orderBy('fecha_entrega')->get()->mapWithKeys(fn ($delivery) => [
            $delivery->epp_id => [$delivery->fecha_entrega->toDateString(), $delivery->cantidad],
        ])->all());
        $acceptance = $operation->fresh()->aceptacion;
        $this->assertTrue(app(EppAcceptanceService::class)->verify($acceptance)['valid']);
        $this->get(route('epps.evidence.verify', $acceptance->codigo_verificacion))->assertOk()
            ->assertSeeInOrder(['CASCO DESTINO', '08/10/2026', 'GUANTES PARA FECHAS', '02/10/2026']);
        $events = app(EppKardexMovementService::class)->events($this->worker, $this->actor, '2026-10-08', '2026-10-08', true, $this->mine->id);
        $this->assertSame(['2026-10-08'], array_column($events, 'date'));
        $this->assertSame([2], array_column($events, 'quantity'));
        $this->assertNotNull($events[0]['signature']);
        $book = app(EppKardexExcelService::class)->workbook($this->worker, $this->actor, '2026-10-08', '2026-10-08', $this->mine->id);
        $this->assertCount(1, collect($book->getSheet(0)->getDrawingCollection())->filter(fn ($drawing) => str_starts_with($drawing->getName(), 'Firma ')));
        $book->disconnectWorksheets();
    }

    public function test_catalog_batch_requires_a_date_for_each_item_without_a_common_date(): void
    {
        $input = array_diff_key($this->input, array_flip(['epp_id', 'cantidad', 'fecha_entrega']));
        $input['items'] = [
            ['epp_id' => $this->input['epp_id'], 'cantidad' => 2, 'fecha_entrega' => '2026-10-08'],
            ['epp_id' => $this->input['epp_id'], 'cantidad' => 1],
        ];
        $this->withSession($this->session)->postJson(route('epps.entregas.store'), $input)
            ->assertUnprocessable()->assertJsonValidationErrors('items.1.fecha_entrega');
        $this->assertFalse(EppOperacion::query()->where('submission_uuid', $input['submission_uuid'])->exists());
    }

    public function test_mine_with_epp_history_can_be_inactivated_but_not_deleted(): void
    {
        $operation = app(EppDeliverySignatureService::class)->prepare($this->input, $this->actor);
        $this->withSession($this->session)->post(route('epps.delivery-signature.confirm', $operation), $this->signature($operation))->assertSessionHasNoErrors();
        $catalog = app(MinaCatalogService::class);

        foreach (['delete', 'forceDeleteAccidental'] as $method) {
            try {
                $catalog->{$method}($this->mine);
                $this->fail('La mina con entregas EPP no se puede eliminar.');
            } catch (ValidationException $exception) {
                $this->assertStringContainsString('Entregas de EPP', $exception->errors()['mina'][0]);
            }
        }

        $this->mine->update(['estado' => 'INACTIVO']);
        $this->assertSame(1, app(EppService::class)->pageData(['mina_id' => $this->mine->id], $this->actor)['entregas']->total());
    }

    public function test_catalog_markers_are_not_valid_delivery_destinations(): void
    {
        $marker = Mina::query()->firstOrCreate(['nombre' => 'SIN MINA'], ['id' => (string) Str::uuid(), 'unidad_minera' => 'SIN MINA', 'estado' => 'ACTIVO']);
        $marker->update(['estado' => 'ACTIVO']);
        $this->withSession($this->session)->post(route('epps.entregas.store'), array_replace($this->input, ['mina_destino_id' => $marker->id]))
            ->assertSessionHas('error');
        $this->assertFalse(EppOperacion::query()->where('submission_uuid', $this->input['submission_uuid'])->exists());
        $mines = app(EppService::class)->pageData([], $this->actor)['minas'];
        $this->assertFalse($mines->contains('id', $marker->id));
        $this->assertTrue($mines->contains('id', $this->mine->id));
    }

    public function test_destination_filters_match_screen_excel_and_legacy_without_guessing(): void
    {
        foreach ([$this->mine, $this->otherMine] as $mine) {
            $input = array_replace($this->input, ['mina_destino_id' => $mine->id, 'submission_uuid' => (string) Str::uuid()]);
            $operation = app(EppDeliverySignatureService::class)->prepare($input, $this->actor);
            $this->withSession($this->session)->post(route('epps.delivery-signature.confirm', $operation), $this->signature($operation))->assertSessionHasNoErrors();
        }
        $legacy = app(EppService::class)->deliver($this->input, $this->actor);
        $legacy->update(['mina_destino_id' => null, 'mina_destino_nombre_snapshot' => null]);
        $events = app(EppKardexMovementService::class)->events($this->worker, $this->actor, '2026-10-01', '2026-10-01', false, $this->mine->id);
        $this->assertCount(1, $events);
        $this->assertSame(3, $events[0]['quantity']);
        $this->assertCount(1, app(EppKardexMovementService::class)->events($this->worker, $this->actor, '2026-10-01', '2026-10-01', false, 'sin_mina'));
        $url = route('epps.kardex.show', ['personal_id' => $this->worker->id, 'mina_id' => $this->mine->id, 'fecha_desde' => '2026-10-01', 'fecha_hasta' => '2026-10-01']);
        $this->getJson($url)->assertOk()->assertJsonPath('data.kardex.pagination.total', 3);
        $this->getJson($url.'&fecha_desde=2026-11-01&fecha_hasta=2026-11-30')->assertOk()->assertJsonPath('data.kardex.pagination.total', 0);
        $book = app(EppKardexExcelService::class)->workbook($this->worker, $this->actor, '2026-10-01', '2026-10-01', $this->mine->id);
        $this->assertSame('N', $book->getSheet(0)->getCell('C16')->getValue());
        $this->assertNull($book->getSheet(0)->getCell('C17')->getValue());
        $this->assertGreaterThanOrEqual(20, $book->getSheet(0)->getRowDimension(7)->getRowHeight());
        $book->disconnectWorksheets();
        $this->assertSame(0, $operation->eventos()->where('accion', 'EVIDENCIA_CONSULTADA')->count(), 'Exportar A no consulta evidencia de B.');
    }

    public function test_destination_scope_also_protects_evidence_for_a_shared_worker(): void
    {
        $operation = app(EppDeliverySignatureService::class)->prepare($this->input, $this->actor);
        $this->withSession($this->session)->post(route('epps.delivery-signature.confirm', $operation), $this->signature($operation))->assertSessionHasNoErrors();
        $role = Rol::query()->create(['id' => (string) Str::uuid(), 'nombre' => 'DESTINO '.Str::uuid(), 'estado' => 'ACTIVO', 'permisos' => PermissionCatalog::matrixFromSelections(['epps' => ['ver', 'registrar', 'confirmar_entrega', 'ver_evidencia', 'descargar_constancia']])]);
        $this->actor->update(['rol_id' => $role->id]);
        UsuarioMinaScope::query()->create(['id' => (string) Str::uuid(), 'usuario_id' => $this->actor->id, 'mina_id' => $this->otherMine->id]);
        PersonalMina::query()->create(['id' => (string) Str::uuid(), 'personal_id' => $this->worker->id, 'mina_id' => $this->otherMine->id, 'estado' => 'EN_PROCESO', 'activo' => true]);
        $this->actor = $this->actor->fresh();
        $this->assertFalse(Gate::forUser($this->actor)->allows('viewEvidence', $operation->fresh()));
        $this->assertSame(0, app(EppService::class)->pageData([], $this->actor)['entregas']->total());
        $this->getJson(route('epps.kardex.show', ['personal_id' => $this->worker->id, 'mina_id' => $this->mine->id]))->assertForbidden();
    }

    public function test_logistics_reads_signed_deliveries_by_destination_without_a_worker_mine_assignment(): void
    {
        $service = app(EppDeliverySignatureService::class);
        $allowed = $service->prepare($this->input, $this->actor);
        $outside = $service->prepare(array_replace($this->input, [
            'mina_destino_id' => $this->otherMine->id,
            'submission_uuid' => (string) Str::uuid(),
        ]), $this->actor);
        foreach ([$allowed, $outside] as $operation) {
            $this->withSession($this->session)->post(route('epps.delivery-signature.confirm', $operation), $this->signature($operation))->assertSessionHasNoErrors();
        }
        app(EppService::class)->deliver(array_diff_key($this->input, ['mina_destino_id' => true]), $this->actor);

        $role = Rol::query()->create([
            'id' => (string) Str::uuid(),
            'nombre' => 'LOGISTICA '.Str::uuid(),
            'estado' => 'ACTIVO',
            'permisos' => PermissionCatalog::matrixFromSelections([
                'logistica' => ['ver', 'ver_logistica_entregas', 'ver_logistica_kardex'],
                'epps' => ['ver', 'registrar', 'ver_evidencia', 'descargar_constancia'],
            ]),
        ]);
        $viewer = Usuario::query()->create(['id' => (string) Str::uuid(), 'email' => Str::uuid().'@test.local', 'password' => 'secret', 'rol_id' => $role->id, 'estado' => 'ACTIVO']);
        UsuarioMinaScope::query()->create(['id' => (string) Str::uuid(), 'usuario_id' => $viewer->id, 'mina_id' => $this->mine->id]);

        $deliveryId = $allowed->entregas()->firstOrFail()->id;
        $page = app(EppService::class)->pageData(['q' => $this->worker->id], $viewer);
        $this->assertSame([$deliveryId], $page['entregas']->getCollection()->pluck('model.id')->all());
        $this->withSession(['auth_token' => 'test-token', 'user_id' => $viewer->id]);
        $this->get(route('logistica.index', ['tab' => 'entregas', 'trabajador' => $this->worker->id]))
            ->assertOk()->assertSee($this->mine->nombre)->assertSee($this->worker->nombre_completo)
            ->assertDontSee('data-epp-open-modal="eppCloseModal'.$deliveryId.'"', false);
        $this->getJson(route('epps.kardex.workers', ['q' => $this->worker->id]))->assertOk()->assertJsonPath('items.0.id', $this->worker->id);
        $this->getJson(route('epps.personal.buscar', ['q' => $this->worker->id]))->assertOk()->assertExactJson(['items' => []]);
        $this->getJson(route('epps.kardex.show', ['personal_id' => $this->worker->id]))
            ->assertOk()->assertJsonPath('data.kardex.pagination.total', $this->input['cantidad']);
        $this->getJson(route('epps.kardex.show', ['personal_id' => $this->worker->id, 'mina_id' => $this->otherMine->id]))->assertForbidden();
        $this->getJson(route('epps.entregas.ultima', ['personal_id' => $this->worker->id]))->assertOk()->assertJsonPath('data.id', $deliveryId);
        $this->get(route('epps.evidence.verify', $allowed->fresh()->aceptacion->codigo_verificacion))->assertOk();
        $this->get(route('epps.evidence.verify', $outside->fresh()->aceptacion->codigo_verificacion))->assertForbidden();
        $this->get(route('epps.evidence.receipt', $allowed))->assertOk();
        $this->get(route('epps.evidence.receipt', $outside))->assertForbidden();
        $this->get(route('epps.evidence.excel', ['personal_id' => $this->worker->id, 'fecha_desde' => '2026-10-01', 'fecha_hasta' => '2026-10-01']))->assertOk();
        $this->postJson(route('epps.entregas.store'), $this->input)->assertForbidden();
    }

    public function test_excel_does_not_audit_an_administrative_movement_omitted_from_the_workbook(): void
    {
        $warehouse = EppAlmacen::query()->create(['nombre' => 'ALMACEN REVISION '.Str::uuid(), 'mina_id' => $this->mine->id]);
        $operation = EppOperacion::query()->create([
            'personal_id' => $this->worker->id,
            'almacen_id' => $warehouse->id,
            'tipo' => 'CORRECCION',
            'estado' => 'FIRMADO',
            'submission_uuid' => (string) Str::uuid(),
            'resumen_json' => ['date' => '2026-10-01', 'details' => [['epp_id' => $this->input['epp_id'], 'epp_name' => 'CASCO DESTINO', 'processed_quantity' => 1]]],
        ]);

        $book = app(EppKardexExcelService::class)->workbook($this->worker, $this->actor, '2026-10-01', '2026-10-01');
        $this->assertNull($book->getSheet(0)->getCell('B14')->getValue());
        $book->disconnectWorksheets();
        $this->assertFalse($operation->eventos()->where('accion', 'EVIDENCIA_CONSULTADA')->exists());
    }

    public function test_cumulative_usage_survives_mine_filter_and_worker_moving(): void
    {
        $delivery = app(EppService::class)->deliver($this->input, $this->actor);
        foreach ([[$this->mine, '2026-10-01', '2026-10-08'], [$this->otherMine, '2026-10-09', '2026-10-13']] as [$mine, $from, $to]) {
            $rq = (string) Str::uuid();
            $rqMine = (string) Str::uuid();
            $rqDetail = (string) Str::uuid();
            DB::table('rq_mina')->insert(['id' => $rqMine, 'mina_id' => $mine->id, 'area' => 'PRUEBA USO EPP', 'fecha_inicio' => $from, 'fecha_fin' => $to, 'created_by_usuario_id' => $this->actor->id]);
            DB::table('rq_mina_detalle')->insert(['id' => $rqDetail, 'rq_mina_id' => $rqMine, 'puesto' => 'OPERARIO', 'cantidad' => 1]);
            DB::table('rq_proserge')->insert(['id' => $rq, 'rq_mina_id' => $rqMine, 'responsable_rrhh_id' => $this->actor->id, 'mina_id' => $mine->id, 'estado' => 'BORRADOR']);
            DB::table('rq_proserge_detalle')->insert(['id' => (string) Str::uuid(), 'rq_proserge_id' => $rq, 'rq_mina_detalle_id' => $rqDetail, 'personal_id' => $this->worker->id, 'puesto_asignado' => 'OPERARIO', 'fecha_inicio' => $from, 'fecha_fin' => $to]);
        }
        $presented = app(EppService::class)->presentEntrega($delivery, $this->mine->id);
        $this->assertSame(13, $presented['dias_uso_efectivo']);
        $this->assertSame('2026-10-01', $delivery->fresh()->fecha_entrega->toDateString());
        $this->assertSame($delivery->id, $presented['model']->id);
        $role = Rol::query()->create(['id' => (string) Str::uuid(), 'nombre' => 'USO PARCIAL '.Str::uuid(), 'estado' => 'ACTIVO', 'permisos' => PermissionCatalog::matrixFromSelections(['epps' => ['ver']])]);
        $this->actor->update(['rol_id' => $role->id]);
        UsuarioMinaScope::query()->create(['id' => (string) Str::uuid(), 'usuario_id' => $this->actor->id, 'mina_id' => $this->mine->id]);
        PersonalMina::query()->create(['id' => (string) Str::uuid(), 'personal_id' => $this->worker->id, 'mina_id' => $this->mine->id, 'estado' => 'EN_PROCESO', 'activo' => true]);
        $page = app(EppService::class)->pageData(['mina_id' => $this->mine->id], $this->actor->fresh());
        $this->assertSame(13, $page['entregas']->first()['dias_uso_efectivo']);
        $this->assertCount(1, $page['entregas']->first()['periodos_uso'], 'El acumulado global no expone el detalle de otra mina.');
    }

    private function mine(string $name): Mina
    {
        return Mina::query()->create(['id' => (string) Str::uuid(), 'nombre' => $name, 'unidad_minera' => $name, 'estado' => 'ACTIVO']);
    }

    public function test_replacement_closure_keeps_old_destination_and_new_delivery_uses_new_destination(): void
    {
        $source = app(EppService::class)->deliver($this->input, $this->actor);
        $source->update(['cantidad_original' => 3, 'cantidad_pendiente_devolucion' => 3, 'politica_devolucion_snapshot' => 'RETORNABLE']);
        $input = array_replace($this->input, ['submission_uuid' => (string) Str::uuid(), 'mina_destino_id' => $this->otherMine->id, 'fecha_entrega' => '2026-10-03', '_epp_replaces_entrega_id' => $source->id, '_epp_replacement_fecha' => '2026-10-02', '_epp_replacement_motivo' => 'Desgaste']);
        $operation = app(EppDeliverySignatureService::class)->prepare($input, $this->actor);
        $this->withSession($this->session)->post(route('epps.delivery-signature.confirm', $operation), $this->signature($operation))->assertSessionHasNoErrors();
        $old = app(EppKardexMovementService::class)->events($this->worker, $this->actor, '2026-10-02', '2026-10-03', false, $this->mine->id);
        $new = app(EppKardexMovementService::class)->events($this->worker, $this->actor, '2026-10-02', '2026-10-03', false, $this->otherMine->id);
        $this->assertCount(1, $old);
        $this->assertCount(1, $new);
        $this->assertSame('2026-10-02', $old[0]['date']);
        $this->assertSame('2026-10-03', $new[0]['date']);
        $this->assertSame($this->mine->id, $source->fresh()->mina_destino_id);
        $this->assertSame($this->otherMine->id, $operation->entregas()->firstOrFail()->mina_destino_id);

        $role = Rol::query()->create(['id' => (string) Str::uuid(), 'nombre' => 'DESTINO PARCIAL '.Str::uuid(), 'estado' => 'ACTIVO', 'permisos' => PermissionCatalog::matrixFromSelections(['epps' => ['ver', 'ver_evidencia', 'descargar_constancia']])]);
        $this->actor->update(['rol_id' => $role->id]);
        foreach ([$this->mine, $this->otherMine] as $mine) {
            UsuarioMinaScope::query()->where('usuario_id', $this->actor->id)->delete();
            UsuarioMinaScope::query()->create(['id' => (string) Str::uuid(), 'usuario_id' => $this->actor->id, 'mina_id' => $mine->id]);
            $actor = $this->actor->fresh();
            $events = app(EppKardexMovementService::class)->events($this->worker, $actor, '2026-10-02', '2026-10-03', true, $mine->id);
            $this->assertCount(1, $events, 'El movimiento autorizado no debe desaparecer por compartir una firma con otra mina.');
            $this->assertNull($events[0]['signature']);
            $this->assertNull($events[0]['acceptance_id']);
            $this->assertFalse(Gate::forUser($actor)->allows('viewEvidence', $operation->fresh()));
        }
    }

    public function test_partial_return_inherits_destination_and_preserves_original_signed_evidence(): void
    {
        $operation = app(EppDeliverySignatureService::class)->prepare($this->input, $this->actor);
        $this->withSession($this->session)->post(route('epps.delivery-signature.confirm', $operation), $this->signature($operation))->assertSessionHasNoErrors();
        $source = $operation->entregas()->firstOrFail();
        $hash = $operation->fresh()->aceptacion->contenido_sha256;
        $input = ['personal_id' => $this->worker->id, 'devuelto_at' => '2026-10-02', 'submission_uuid' => (string) Str::uuid(), 'items' => [['entrega_id' => $source->id, 'cantidad' => 1]]];
        $this->post(route('epps.catalog-returns.store'), $input)->assertSessionHasNoErrors();
        $return = EppOperacion::query()->where('submission_uuid', $input['submission_uuid'])->firstOrFail();
        $this->post(route('epps.delivery-signature.confirm', $return), $this->signature($return))->assertSessionHasNoErrors();
        $events = app(EppKardexMovementService::class)->events($this->worker, $this->actor, '2026-10-02', '2026-10-02', false, $this->mine->id);
        $this->assertCount(1, $events);
        $this->assertSame('D', $events[0]['code']);
        $this->assertSame(1, $events[0]['quantity']);
        $this->assertSame(2, $source->fresh()->cantidad_pendiente_devolucion);
        $this->assertSame($hash, $operation->fresh()->aceptacion->contenido_sha256);
        $this->assertSame('2026-10-01', $source->fecha_entrega->toDateString());
    }

    public function test_inactive_destination_invalidates_pending_delivery_but_not_signed_history(): void
    {
        $operation = app(EppDeliverySignatureService::class)->prepare($this->input, $this->actor);
        $this->mine->update(['estado' => 'INACTIVO']);
        $this->withSession($this->session)->post(route('epps.delivery-signature.confirm', $operation), $this->signature($operation))->assertSessionHasErrors();
        $this->assertSame(0, $operation->entregas()->count());
        $this->assertSame(0, $operation->aceptacion()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('epp/firmas/'.$operation->id));
    }

    public function test_unknown_destination_filter_returns_validation_error_instead_of_server_error(): void
    {
        $this->withSession($this->session)->getJson(route('logistica.index', ['tab' => 'entregas', 'mina_id' => (string) Str::uuid()]))->assertStatus(422);
    }

    public function test_changing_only_destination_of_unsigned_review_invalidates_the_previous_signature_hash(): void
    {
        $service = app(EppDeliverySignatureService::class);
        $operation = $service->prepare($this->input, $this->actor)->fresh();
        $oldSignature = $this->signature($operation);
        $updated = $service->prepare(array_replace($this->input, ['mina_destino_id' => $this->otherMine->id]), $this->actor)->fresh();
        $this->assertSame($operation->id, $updated->id);
        $this->assertSame($operation->version + 1, $updated->version);
        $this->assertNotSame($operation->resumen_sha256, $updated->resumen_sha256);
        $this->withSession($this->session)->post(route('epps.delivery-signature.confirm', $updated), $oldSignature)->assertSessionHasErrors();
        $this->assertSame(0, $updated->entregas()->count());
        $this->post(route('epps.delivery-signature.confirm', $updated), $this->signature($updated))->assertSessionHasNoErrors();
        $this->assertSame($this->otherMine->id, $updated->entregas()->firstOrFail()->mina_destino_id);
    }

    public function test_pending_historical_return_tolerates_only_new_null_destination_columns(): void
    {
        $source = app(EppService::class)->deliver(array_diff_key($this->input, ['mina_destino_id' => true]), $this->actor);
        $source->update(['cantidad_original' => 3, 'cantidad_pendiente_devolucion' => 3, 'politica_devolucion_snapshot' => 'RETORNABLE']);
        $input = ['personal_id' => $this->worker->id, 'devuelto_at' => '2026-10-02', 'submission_uuid' => (string) Str::uuid(), 'items' => [['entrega_id' => $source->id, 'cantidad' => 1]]];
        $return = app(EppCatalogReturnService::class)->prepare($input, $this->actor);
        $payload = $return->resumen_json;
        unset($payload['details'][0]['snapshot']['source_snapshot']['mina_destino_id'], $payload['details'][0]['snapshot']['source_snapshot']['mina_destino_nombre_snapshot']);
        // Snapshot key is asserted below so the fixture truly models a pre-migration review.
        $snapshot = $payload['details'][0]['snapshot'];
        $this->assertNotEmpty($snapshot);
        $this->assertArrayNotHasKey('mina_destino_id', $snapshot['source_snapshot']);
        $return->detalles()->firstOrFail()->update(['snapshot_json' => $snapshot]);
        $return->update(['resumen_json' => $payload, 'resumen_sha256' => hash('sha256', EppCanonicalPayload::json($payload))]);
        $this->withSession($this->session)->post(route('epps.delivery-signature.confirm', $return), $this->signature($return))->assertSessionHasNoErrors();
        $this->assertSame(2, $source->fresh()->cantidad_pendiente_devolucion);
    }

    private function signature(EppOperacion $operation): array
    {
        $operation->refresh();
        $image = imagecreatetruecolor(600, 300);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        $pen = imagecolorallocate($image, 10, 20, 30);
        imagesetthickness($image, 3);
        imageline($image, 40, 160, 170, 50, $pen);
        imageline($image, 170, 50, 110, 210, $pen);
        imageline($image, 110, 210, 400, 100, $pen);
        ob_start();
        imagepng($image);
        $bytes = ob_get_clean();
        imagedestroy($image);

        return ['submission_uuid' => $operation->submission_uuid, 'personal_id' => $operation->personal_id, 'review_hash' => $operation->resumen_sha256, 'review_version' => $operation->version, 'firma_data_url' => 'data:image/png;base64,'.base64_encode($bytes), 'ink' => ['point_count' => 40, 'bounds' => ['min_x' => 40, 'min_y' => 50, 'max_x' => 400, 'max_y' => 210]], 'confirmacion' => '1'];
    }
}
