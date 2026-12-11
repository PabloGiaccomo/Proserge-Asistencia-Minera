@extends('layouts.app')
@section('title', 'Carga histórica de Evaluaciones - Proserge')
@section('content')
<div class="evaluations-page">
    <a href="{{ route('evaluaciones.index') }}">Volver a evaluaciones</a>
    <header class="evaluations-heading"><div><h1>{{ $daily ? 'Cargar historial diario' : 'Carga de datos históricos' }}</h1>
        <p>{{ $daily ? 'Importa la hoja EV DESEMPENO. El sistema contrasta los DNI con Personal y revisa las referencias de asistencia del Excel.' : 'Solo evaluaciones de supervisores. No se importan asistencias, técnicos ni residentes.' }}</p></div></header>
    @if($errors->any())<div class="eval-alert eval-alert-error" role="alert">{{ $errors->first() }}</div>@endif
    <section class="eval-section">
        <div class="eval-section-heading"><h2>Archivos de origen</h2></div>
        <form method="POST" action="{{ route('evaluaciones.historico.preview') }}" enctype="multipart/form-data" class="eval-form" data-historical-submit>
            @csrf
            <input type="hidden" name="tipo" value="{{ $daily ? 'daily' : 'supervisor' }}">
            <div class="eval-form-grid eval-form-grid-2">
                <div class="eval-field"><label for="hist-control">Control de asistencia · hoja {{ $daily ? 'EV DESEMPENO' : 'EV SUPERVISORES' }}</label><input id="hist-control" name="control" type="file" accept=".xlsx" required>@error('control')<small class="eval-field-error">{{ $message }}</small>@enderror</div>
            </div>
            <div class="eval-actions"><button class="btn btn-primary" type="submit">Revisar archivos</button></div>
        </form>
    </section>
    @if($batch)
    <section class="eval-section">
        <div class="eval-section-heading"><h2>Revisión de la carga</h2><a class="btn btn-outline" href="{{ route('evaluaciones.historico.reporte', ['lote' => $batch->id]) }}">Descargar reporte</a></div>
        <div class="eval-form">
            <p>{{ count($manifest['proposed']) }} cambios propuestos · {{ count($manifest['blocked']) }} filas bloqueadas · {{ count($manifest['unchanged']) }} sin cambios · {{ count($manifest['warnings']) }} advertencias</p>
            <form method="GET" action="{{ route('evaluaciones.historico.importar') }}">
                <input type="hidden" name="lote" value="{{ $batch->id }}">
                <input type="hidden" name="tipo" value="{{ $daily ? 'daily' : 'supervisor' }}">
                <div class="eval-form-grid eval-form-grid-3">
                    <div class="eval-field"><label for="hist-q">Buscar DNI, nombre, hoja o motivo</label><input id="hist-q" name="q" value="{{ $filters['q'] ?? '' }}"></div>
                    <div class="eval-field"><label for="hist-status">Estado</label><select id="hist-status" name="estado">@foreach(['proposed' => 'Cambios propuestos', 'blocked' => 'Con errores', 'unchanged' => 'Sin cambios', 'warnings' => 'Advertencias por revisar', 'all' => 'Todas las filas'] as $key => $label)<option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>@endforeach</select></div>
                </div>
                <div class="eval-actions"><a class="btn btn-outline" href="{{ route('evaluaciones.historico.importar', ['lote' => $batch->id, 'tipo' => $daily ? 'daily' : 'supervisor']) }}">Limpiar filtros</a><button class="btn btn-outline" type="submit">Filtrar</button></div>
            </form>
            @if($daily)<p>Un DNI respaldado por el padrón del Excel se puede registrar como Personal histórico inactivo. Las filas con identidad o datos sin confirmar quedan bloqueadas.</p>@endif
            @if($daily && count($manifest['warnings']))
                <p><a class="btn btn-outline" href="{{ route('evaluaciones.historico.importar', ['tipo' => 'daily', 'lote' => $batch->id, 'estado' => 'warnings']) }}">Revisar advertencias ({{ count($manifest['warnings']) }})</a></p>
            @endif
            @php
                $fileHasErrors = collect($manifest['blocked'])->contains(fn ($row) => !isset($row['source_row']));
                $canConfirm = count($manifest['proposed']) && (!count($manifest['blocked']) || ($daily && !$fileHasErrors));
            @endphp
            @if(count($manifest['blocked']))
                <div class="eval-alert eval-alert-error">{{ $daily && !$fileHasErrors ? 'Descarga las filas bloqueadas. Puedes corregirlas y revisar el archivo otra vez, o confirmar solo las evaluaciones válidas.' : 'Corrige los errores y revisa el archivo nuevamente.' }}</div>
                <div class="eval-actions">
                    <a class="btn btn-outline" href="{{ route('evaluaciones.historico.reporte', ['lote' => $batch->id, 'estado' => 'blocked']) }}">Descargar filas bloqueadas ({{ count($manifest['blocked']) }})</a>
                </div>
            @endif
            <div class="eval-table-wrap"><table class="eval-table"><thead><tr><th>Hoja / fila</th><th>DNI</th><th>Fecha</th><th>Nota</th><th>Revisión</th></tr></thead><tbody>
                @forelse($paginator as $row)
                <tr>
                    <td>{{ $row['source_sheet'] ?? $row['source_file'] ?? '-' }}<small class="block">Fila {{ $row['source_row'] ?? '-' }}</small></td>
                    <td>
                        {{ $row['dni'] ?? $row['dni_ref'] ?? '-' }}
                        <small class="block">{{ $row['personal_name'] ?? $row['name'] ?? '' }}</small>
                        @if(!empty($row['dni']) && !empty($row['dni_ref']) && (string) $row['dni_ref'] !== $row['dni'])
                            <small class="block">Referencia original: {{ $row['dni_ref'] }}</small>
                        @endif
                        @if(!empty($row['name']) && $row['name'] !== ($row['personal_name'] ?? $row['name']))<small class="block">Excel: {{ $row['name'] }}</small>@endif
                        @foreach($row['attendance_matches'] ?? [] as $match)
                            <small class="block">Asistencia: {{ $match['dni'] ?? $match['reference'] ?? 'Sin DNI' }} · {{ $match['sheet'] }} fila {{ $match['row'] }}</small>
                        @endforeach
                    </td>
                    <td>{{ $row['date'] ?? '-' }}</td>
                    <td>{{ $row['payload']['resultado_final'] ?? $row['payload']['total'] ?? $row['total'] ?? '-' }}@if(($row['payload']['calculo_version'] ?? '') === 'HISTORICA')<small class="block">Cálculo histórico</small>@endif</td>
                    <td>
                        {{ $row['reason'] ?? (['proposed' => 'Listo para guardar', 'unchanged' => 'Sin cambios', 'blocked' => 'Revisar datos', 'warnings' => 'Advertencia'][$row['review_status']]) }}
                        @if(!empty($row['related_excel_rows']))<small class="block">Filas relacionadas: {{ implode(', ', $row['related_excel_rows']) }}</small>@endif
                        @if(!empty($row['existing_evaluation_ids']))<small class="block">Evaluaciones existentes: {{ count($row['existing_evaluation_ids']) }}. Consulta el reporte para ver los identificadores.</small>@endif
                        @if(($row['payload']['estado'] ?? '') === \App\Models\EvaluacionSupervisor::PENDING_REGULARIZATION)
                            <small class="block">Se guardará pendiente de regularización, fuera de indicadores.</small>
                        @endif
                        @foreach($row['identity_suggestions'] ?? [] as $suggestion)
                            <small class="block">Coincidencia por nombre, sin asignar: {{ $suggestion['nombre_completo'] }} · DNI {{ $suggestion['dni'] }}</small>
                        @endforeach
                    </td>
                </tr>
                @empty<tr><td colspan="5">No hay filas con estos filtros.</td></tr>@endforelse
            </tbody></table></div>
            <div class="eval-actions"><span>{{ $paginator->total() }} filas</span>@if($paginator->previousPageUrl())<a class="btn btn-outline" href="{{ $paginator->previousPageUrl() }}">Anterior</a>@endif<span>{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>@if($paginator->nextPageUrl())<a class="btn btn-outline" href="{{ $paginator->nextPageUrl() }}">Siguiente</a>@endif</div>
            <form method="POST" action="{{ route('evaluaciones.historico.confirmar') }}" data-historical-submit>
                @csrf<input type="hidden" name="tipo" value="{{ $daily ? 'daily' : 'supervisor' }}"><input type="hidden" name="lote_id" value="{{ $batch->id }}"><input type="hidden" name="hash" value="{{ $batch->hash }}">
                @if($daily && count($manifest['blocked']) && $canConfirm)
                    <label class="eval-check"><input type="checkbox" name="omitir_bloqueadas" value="1" required><span>Confirmo que las {{ count($manifest['blocked']) }} filas bloqueadas quedarán fuera de esta carga única y disponibles para descarga.</span></label>
                @endif
                <label class="eval-check"><input type="checkbox" name="confirmacion" value="1" required @disabled(!$canConfirm)><span>{{ $daily ? 'He revisado las advertencias y confirmo la carga única.' : 'He revisado el reporte y confirmo la carga única de estos datos.' }}</span></label>
                <div class="eval-actions"><button class="btn btn-primary" type="submit" @disabled(!$canConfirm)>Aplicar carga ({{ count($manifest['proposed']) }})</button></div>
            </form>
        </div>
    </section>
    @endif
</div>
@endsection
@push('scripts')
<script>
document.querySelectorAll('[data-historical-submit]').forEach(form => {
    form.addEventListener('submit', event => {
        if (form.dataset.submitting) { event.preventDefault(); return; }
        form.dataset.submitting = '1';
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        button.textContent = 'Procesando…';
    });
});
window.addEventListener('pageshow', event => { if (event.persisted) window.location.reload(); });
</script>
@endpush
