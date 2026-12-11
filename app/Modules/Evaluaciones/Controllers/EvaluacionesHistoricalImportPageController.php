<?php

namespace App\Modules\Evaluaciones\Controllers;

use App\Http\Controllers\WebPageController;
use App\Models\EvaluacionDesempeno;
use App\Models\EvaluacionesImportLote;
use App\Models\EvaluacionSupervisor;
use App\Modules\Evaluaciones\Services\EvaluacionesHistoricalImportService;
use App\Support\Rbac\PermissionMatrix;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class EvaluacionesHistoricalImportPageController extends WebPageController
{
    public function __construct(private readonly EvaluacionesHistoricalImportService $service) {}

    public function index(Request $request)
    {
        $this->authorizeImport();
        $filters = $request->validate([
            'lote' => ['nullable', 'uuid'],
            'estado' => ['nullable', 'in:proposed,blocked,unchanged,warnings,all'],
            'tipo' => ['nullable', 'in:supervisor,daily'],
            'q' => ['nullable', 'string', 'max:191'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $daily = ($filters['tipo'] ?? null) === 'daily';
        abort_unless($this->service->isOpen($daily ? EvaluacionesHistoricalImportService::DAILY : true), 409, 'La carga historica esta cerrada.');
        $batch = null;
        $manifest = ['proposed' => [], 'blocked' => [], 'unchanged' => [], 'warnings' => []];
        if (! empty($filters['lote'])) {
            [$batch, $manifest] = $this->loadManifest($filters['lote']);
            if (($manifest['scope'] ?? null) !== ($daily ? EvaluacionesHistoricalImportService::DAILY : 'SUPERVISORS')) {
                return redirect()->route('evaluaciones.historico.importar', ['tipo' => $daily ? 'daily' : 'supervisor'])->withErrors(['importacion' => 'El lote corresponde a otra carga. Revisa nuevamente el archivo Control.']);
            }
        }
        $status = $filters['estado'] ?? ($manifest['blocked'] ? 'blocked' : 'proposed');
        $rows = collect();
        foreach (['proposed', 'blocked', 'unchanged', 'warnings'] as $group) {
            if (($status === 'all' && $group !== 'warnings') || $status === $group) {
                foreach ($manifest[$group] as $entry) {
                    $rows->push([...$entry, 'review_status' => $group]);
                }
            }
        }
        $search = mb_strtolower(trim((string) ($filters['q'] ?? '')));
        $rows = $rows->filter(fn ($row) => (empty($filters['tipo']) || ($row['type'] ?? '') === $filters['tipo'])
            && ($search === '' || str_contains(mb_strtolower(implode(' ', [
                $row['dni'] ?? '', $row['name'] ?? '', $row['personal_name'] ?? '', $row['source_sheet'] ?? '',
                $row['source_row'] ?? '', $row['reason'] ?? '',
                $row['detail_ref'] ?? '', implode(' ', array_column($row['attendance_matches'] ?? [], 'dni')),
            ])), $search)))->values();
        $page = (int) ($filters['page'] ?? 1);
        $paginator = new LengthAwarePaginator($rows->slice(($page - 1) * 50, 50)->values(), $rows->count(), 50, $page, [
            'path' => route('evaluaciones.historico.importar'), 'query' => $request->except('page'),
        ]);

        return view('evaluaciones.historical-import', compact('batch', 'manifest', 'filters', 'status', 'paginator', 'daily'));
    }

    public function preview(Request $request)
    {
        $actor = $this->authorizeImport();
        $data = $request->validate([
            'control' => ['required', 'file', 'mimes:xlsx', 'max:20480'],
            'tipo' => ['nullable', 'in:supervisor,daily'],
        ]);
        $daily = ($data['tipo'] ?? null) === 'daily';
        abort_unless($this->service->isOpen($daily ? EvaluacionesHistoricalImportService::DAILY : true), 409, 'La carga historica esta cerrada.');
        try {
            $path = $request->file('control')->getRealPath();
            $result = $daily ? $this->service->previewDaily($actor, $path) : $this->service->previewSupervisors($actor, $path);
        } catch (\Throwable $exception) {
            Log::warning('evaluaciones.historical_preview_failed', ['exception_class' => $exception::class]);

            return back()->withErrors(['importacion' => 'No se pudo revisar los libros. Verifica su formato e intenta nuevamente.']);
        }
        if (! $result['ok']) {
            return back()->withErrors(['importacion' => $result['message']]);
        }

        return redirect()->route('evaluaciones.historico.importar', ['lote' => $result['lote_id'], 'tipo' => $daily ? 'daily' : 'supervisor']);
    }

    public function confirm(Request $request)
    {
        $actor = $this->authorizeImport();
        $payload = $request->validate([
            'lote_id' => ['required', 'uuid'], 'hash' => ['required', 'string', 'size:64'],
            'confirmacion' => ['accepted'],
            'tipo' => ['nullable', 'in:supervisor,daily'],
            'omitir_bloqueadas' => ['sometimes', 'accepted'],
        ]);
        $daily = ($payload['tipo'] ?? null) === 'daily';
        try {
            $result = $daily
                ? $this->service->confirmDaily($actor, $payload['lote_id'], $payload['hash'], isset($payload['omitir_bloqueadas']))
                : $this->service->confirmSupervisors($actor, $payload['lote_id'], $payload['hash']);
        } catch (\Throwable $exception) {
            Log::warning('evaluaciones.historical_confirmation_failed', ['lote_id' => $payload['lote_id'], 'exception_class' => $exception::class]);

            return back()->withErrors(['importacion' => 'La carga no pudo completarse. No se guardaron cambios. Revisa el reporte antes de reintentar.']);
        }
        if (! $result['ok']) {
            return back()->withErrors(['importacion' => $result['message']]);
        }

        $message = 'Carga histórica completada: '.$result['counts']['proposed'].' evaluaciones guardadas.';
        if ($result['counts']['blocked']) {
            $message .= ' Descarga el Excel con las '.$result['counts']['blocked'].' filas que quedaron fuera.';
        }

        return redirect()->route('evaluaciones.index', ['tipo' => $daily ? 'desempeno' : 'supervisores'])->with('success', $message);
    }

    public function report(Request $request, string $lote)
    {
        $this->authorizeImport();
        [$batch, $manifest] = $this->loadManifest($lote);
        if ($request->query('estado') === 'blocked') {
            return $this->blockedWorkbook($batch, $manifest['blocked']);
        }
        $daily = ($manifest['scope'] ?? null) === EvaluacionesHistoricalImportService::DAILY;
        $saved = ($daily ? EvaluacionDesempeno::query() : EvaluacionSupervisor::query())
            ->where('import_lote_id', $batch->id)->get()->keyBy('source_key');

        return response()->streamDownload(function () use ($manifest, $saved, $daily): void {
            $output = fopen('php://output', 'w');
            $headers = ['Estado revision', 'Tipo', 'Libro', 'Hoja', 'Fila', 'DNI', 'Fecha', 'Nota original', 'Motivo revision', 'Referencia original', 'Coincidencias por nombre sin asignar', 'Estado actual', 'Criterios pendientes', 'Seguimiento', 'Nota actual', 'Version calculo'];
            if ($daily) {
                array_push($headers, 'Hora original', 'Mina original', 'Referencia asistencia', 'DNI y fila de asistencia', 'Filas Excel relacionadas', 'Evaluaciones existentes relacionadas', 'Campos diferentes');
            }
            fputcsv($output, $headers, ',', '"', '');
            foreach (['proposed', 'blocked', 'unchanged', 'warnings'] as $group) {
                foreach ($manifest[$group] as $row) {
                    $item = $saved->get($row['source_key'] ?? '');
                    $cells = [
                        $group, $row['type'] ?? '', $row['source_file'] ?? '', $row['source_sheet'] ?? '',
                        $row['source_row'] ?? '', $row['dni'] ?? '', $row['date'] ?? '',
                        $row['payload']['resultado_final'] ?? $row['payload']['total'] ?? $row['total'] ?? '', $row['reason'] ?? '',
                        $row['dni_ref'] ?? '',
                        implode(' | ', array_map(fn ($person) => $person['nombre_completo'].' / '.$person['dni'], $row['identity_suggestions'] ?? [])),
                        $daily ? ($item?->estado_revision ?? '') : ($item?->estado ?? ''), $daily ? '' : implode(', ', $item?->missingCriteria() ?? []),
                        $daily ? '' : implode(' | ', array_map(fn ($event) => $event['fecha'].' '.$event['accion'].' / '.($event['motivo'] ?? '').' / '.($event['actor'] ?? $event['usuario_id']), $item?->regularizationEvents() ?? [])),
                        $daily ? ($item?->total ?? '') : ($item?->resultado_final ?? ''), $daily ? ($item?->origen ?? '') : ($item?->calculo_version ?? ''),
                    ];
                    if ($daily) {
                        array_push($cells, $row['payload']['hora'] ?? $row['hora'] ?? '', $row['mine'] ?? '', $row['detail_ref'] ?? '',
                            implode(' | ', array_map(fn ($match) => ($match['dni'] ?? $match['reference'] ?? 'Sin DNI').' · '.$match['sheet'].' fila '.$match['row'], $row['attendance_matches'] ?? [])),
                            implode(', ', $row['related_excel_rows'] ?? []), implode(', ', $row['existing_evaluation_ids'] ?? []), implode(', ', $row['different_fields'] ?? []));
                    }
                    $cells = array_map(fn ($value) => preg_match('/^[=+@\-\t\r]/', (string) $value) ? "'".$value : $value, $cells);
                    fputcsv($output, $cells, ',', '"', '');
                }
            }
            fclose($output);
        }, 'revision-historica-'.$batch->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function blockedWorkbook(EvaluacionesImportLote $batch, array $rows)
    {
        return response()->streamDownload(function () use ($rows): void {
            $workbook = new Spreadsheet;
            try {
                $sheet = $workbook->getActiveSheet()->setTitle('Filas bloqueadas');
                $sheet->fromArray([
                    'Hoja', 'Fila', 'ID evaluación', 'DNI', 'Referencia del evaluado', 'Evaluado',
                    'Fecha', 'Mina', 'Nota original', 'Referencia de asistencia', 'Motivo',
                ], null, 'A1');
                foreach (array_values($rows) as $index => $row) {
                    $cells = [
                        $row['source_sheet'] ?? '', $row['source_row'] ?? '', $row['source_id'] ?? '',
                        $row['dni'] ?? '', $row['dni_ref'] ?? '', $row['personal_name'] ?? $row['name'] ?? '',
                        $row['date'] ?? '', $row['mine'] ?? '', $row['source_total'] ?? $row['total'] ?? '',
                        $row['detail_ref'] ?? '', $row['reason'] ?? '',
                    ];
                    foreach ($cells as $column => $value) {
                        $cell = Coordinate::stringFromColumnIndex($column + 1).($index + 2);
                        $sheet->setCellValueExplicit($cell, (string) $value, DataType::TYPE_STRING);
                    }
                }
                $sheet->getStyle('A1:K1')->getFont()->setBold(true);
                foreach ([24, 10, 40, 14, 40, 42, 15, 24, 16, 27, 69] as $column => $width) {
                    $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($column + 1))->setWidth($width);
                }
                $sheet->setAutoFilter('A1:K'.(count($rows) + 1));
                $sheet->freezePane('C2');
                (new Xlsx($workbook))->save('php://output');
            } finally {
                $workbook->disconnectWorksheets();
            }
        }, 'filas-bloqueadas-'.$batch->id.'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function authorizeImport()
    {
        $user = $this->requireAuthenticatedUser();
        abort_unless(PermissionMatrix::userCanDirect($user, 'evaluaciones', 'administrar'), 403);

        return $user;
    }

    private function loadManifest(string $id): array
    {
        $batch = EvaluacionesImportLote::query()->findOrFail($id);
        $path = "evaluaciones-historicas/{$batch->id}/manifest.json";
        abort_unless($batch->manifest_path === $path && Storage::disk('local')->exists($path), 404);

        return [$batch, json_decode(Storage::disk('local')->get($path), true, 512, JSON_THROW_ON_ERROR)];
    }
}
