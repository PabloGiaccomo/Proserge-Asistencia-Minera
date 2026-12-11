<dialog
    class="ingreso-contract-dialog ingreso-batch-dialog"
    id="ingresoBatchDialog"
    aria-labelledby="ingresoBatchTitle"
    data-preview-url="{{ route('personal.ingresos.lotes.preview') }}"
    data-review-url="{{ route('personal.ingresos.lotes.show', 'LOTE') }}"
>
    <form class="ingreso-contract-body" id="ingresoBatchForm">
        @csrf
        <h2 id="ingresoBatchTitle">Preparar revisión de fichas</h2>
        <p class="page-subtitle">Las altas necesitan un periodo para preparar el contrato. Puedes copiar las mismas fechas a todas y ajustar cualquier excepción.</p>
        <div class="ingreso-contract-grid" id="ingresoBatchDates">
            <label>Fecha de inicio común <input class="form-control" type="date" id="ingresoBatchStart"></label>
            <label>Fecha de fin común <input class="form-control" type="date" id="ingresoBatchEnd"></label>
            <button class="btn btn-outline" type="button" id="ingresoBatchFill">Copiar fechas a las altas</button>
        </div>
        <div id="ingresoBatchRows"></div>
        <p id="ingresoBatchStatus" role="alert"></p>
        <div class="ficha-actions-bar">
            <button type="button" class="btn btn-outline" id="ingresoBatchCancel">Volver a la selección</button>
            <button type="submit" class="btn btn-primary" id="ingresoBatchPreview">Ver fichas por confirmar</button>
        </div>
    </form>
</dialog>
