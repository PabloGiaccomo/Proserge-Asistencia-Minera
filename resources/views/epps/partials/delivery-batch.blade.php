<section class="epp-batch-picker" aria-labelledby="eppCatalogPickerTitle">
    <h3 id="eppCatalogPickerTitle">Seleccionar EPP</h3>
    <label class="epp-delivery-field">
        <span>Buscar EPP</span>
        <input type="search" data-epp-batch-search placeholder="Nombre o código" autocomplete="off" aria-controls="eppBatchOptions">
    </label>
    <div id="eppBatchOptions" class="epp-batch-options" role="group" aria-label="EPP disponibles">
        @foreach($eppsActivos as $epp)
            <label class="epp-batch-option" data-epp-batch-option>
                <input type="checkbox" value="{{ $epp->id }}">
                <span><strong>{{ $epp->nombre }}</strong>@if($epp->codigo)<small>{{ $epp->codigo }}</small>@endif</span>
            </label>
        @endforeach
    </div>
    <p class="epp-batch-empty" data-epp-batch-empty role="status" hidden>No se encontraron EPP.</p>
</section>

<section class="epp-batch-summary" data-epp-batch-summary aria-labelledby="eppSelectedTitle" hidden>
    <h3 id="eppSelectedTitle">EPP seleccionados <span data-epp-batch-count aria-live="polite"></span></h3>
    <div data-epp-batch-list></div>
</section>
<p class="epp-alert epp-alert-error" data-epp-batch-error role="alert" hidden></p>
<input type="hidden" name="items" data-epp-batch-payload>
<script type="application/json" data-epp-batch-initial>@json(old('items', []))</script>

<template data-epp-batch-template>
    <article class="epp-batch-item" data-epp-batch-item>
        <header class="epp-batch-item-header">
            <h4 data-epp-batch-name></h4>
            <div class="epp-batch-item-actions">
                <button type="button" class="epp-btn epp-btn-ghost" data-epp-repeat-item>Otra línea</button>
                <button type="button" class="epp-btn epp-btn-ghost" data-epp-remove-from-batch>Quitar</button>
            </div>
        </header>
        <div class="epp-batch-item-fields">
            <label class="epp-delivery-field">
                <span>Cantidad</span>
                <input type="number" data-epp-field="cantidad" min="1" max="1000" value="1" required>
            </label>
            <label class="epp-delivery-field">
                <span>Fecha de entrega</span>
                <input type="date" data-epp-field="fecha_entrega" required>
            </label>
        </div>
        <div class="epp-batch-item-fields" data-epp-item-attributes hidden></div>
        <details class="epp-batch-note">
            <summary>Observación (opcional)</summary>
            <label class="epp-delivery-field">
                <textarea data-epp-field="observacion" rows="2" maxlength="1000" aria-label="Observación del EPP"></textarea>
            </label>
        </details>
    </article>
</template>
