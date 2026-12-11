import { createPersonalLiveResults } from './personal-live-results';

const batchLimit = 50;

export function initIngresosInbox() {
    const inbox = document.querySelector('[data-ingresos-inbox]');
    if (!inbox) return;

    const filters = inbox.querySelector('.ingresos-filters');
    const results = inbox.querySelector('#ingresos-results');
    const count = inbox.querySelector('#ingresos-result-count');
    const error = inbox.querySelector('#ingresos-filter-error');
    const review = initBatchReview(inbox, results);
    const request = createPersonalLiveResults({
        isValidResult: data => Number.isInteger(data.total) && typeof data.canReviewBatch === 'boolean',
        onResults(data, url) {
            if (data.canReviewBatch !== Boolean(review)) {
                location.replace(url);
                return;
            }
            results.innerHTML = data.html;
            count.textContent = data.total + ' ficha(s) en la bandeja.';
            review?.update();
            if (location.href !== url.href) history.pushState(history.state, '', url);
        },
        onBusy(busy) {
            results.setAttribute('aria-busy', String(busy));
            if (busy) error.hidden = true;
        },
        onError(message) {
            error.textContent = message;
            error.hidden = false;
        },
    });

    filters.addEventListener('submit', event => {
        event.preventDefault();
        const url = new URL(filters.action);
        for (const [name, value] of new FormData(filters)) {
            if (value.trim()) url.searchParams.set(name, value.trim());
        }
        request.load(url);
    });

    window.addEventListener('popstate', () => {
        const url = new URL(location.href);
        for (const name of ['q', 'estado']) {
            filters.elements.namedItem(name).value = url.searchParams.get(name) || '';
        }
        request.load(url);
    });
}

function initBatchReview(inbox, results) {
    const open = inbox.querySelector('#review-ingreso-batch');
    if (!open) return null;

    const selected = new Map();
    const clear = inbox.querySelector('#clear-ingreso-batch');
    const note = inbox.querySelector('#ingresos-selection-note');
    const dialog = document.getElementById('ingresoBatchDialog');
    const form = dialog.querySelector('form');
    const list = dialog.querySelector('#ingresoBatchRows');
    const status = dialog.querySelector('#ingresoBatchStatus');
    const dates = dialog.querySelector('#ingresoBatchDates');
    const cancel = dialog.querySelector('#ingresoBatchCancel');
    const preview = dialog.querySelector('#ingresoBatchPreview');

    function update() {
        let visible = 0;
        for (const check of results.querySelectorAll('[data-ingreso-batch]')) {
            check.checked = selected.has(check.value);
            check.disabled = !check.checked && selected.size >= batchLimit;
            if (check.checked) visible += 1;
        }

        const count = selected.size;
        const outsideFilter = count - visible;
        open.disabled = count === 0;
        open.textContent = count ? 'Revisar seleccionadas (' + count + ')' : 'Revisar seleccionadas';
        clear.hidden = count === 0;
        note.textContent = [
            outsideFilter ? outsideFilter + ' fuera del filtro actual' : '',
            count === batchLimit ? 'Máximo de 50 fichas por revisión' : '',
        ].filter(Boolean).join(' · ');
    }

    results.addEventListener('change', event => {
        const check = event.target;
        if (!check.matches('[data-ingreso-batch]')) return;

        if (check.checked && selected.size < batchLimit) {
            selected.set(check.value, {
                name: check.dataset.nombre,
                isUpdate: check.dataset.proposito === 'ACTUALIZACION',
            });
        } else {
            selected.delete(check.value);
        }
        update();
    });

    clear.addEventListener('click', () => {
        selected.clear();
        update();
        inbox.querySelector('#q').focus();
    });

    open.addEventListener('click', () => {
        status.textContent = '';
        list.replaceChildren();
        for (const [id, item] of selected) {
            const row = document.createElement('div');
            row.className = 'ingreso-batch-item';
            row.dataset.id = id;

            const heading = document.createElement('div');
            heading.className = 'ingreso-batch-item-heading';
            const name = document.createElement('strong');
            name.textContent = (item.name || 'Ficha sin nombre') + (item.isUpdate ? ' · Actualización' : ' · Alta');
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'btn btn-outline btn-sm';
            remove.dataset.removeIngreso = '';
            remove.textContent = 'Quitar';
            remove.setAttribute('aria-label', 'Quitar ' + (item.name || 'ficha sin nombre'));
            heading.append(name, remove);
            row.append(heading);

            if (!item.isUpdate) {
                const fields = document.createElement('div');
                fields.className = 'ingreso-contract-grid';
                fields.append(dateInput('Inicio de contrato', 'start', true), dateInput('Fin de contrato', 'end'));
                row.append(fields);
            }
            list.append(row);
        }

        dates.hidden = !list.querySelector('[data-start]');
        dialog.showModal();
    });

    list.addEventListener('click', event => {
        const button = event.target.closest('[data-remove-ingreso]');
        if (!button || preview.disabled) return;
        const row = button.closest('.ingreso-batch-item');
        selected.delete(row.dataset.id);
        row.remove();
        update();
        dates.hidden = !list.querySelector('[data-start]');
        if (!selected.size) {
            dialog.close();
            inbox.querySelector('#q').focus();
        } else {
            list.querySelector('[data-remove-ingreso]').focus();
        }
    });

    dialog.querySelector('#ingresoBatchFill').addEventListener('click', () => {
        for (const key of ['start', 'end']) {
            const value = dialog.querySelector('#ingresoBatch' + (key === 'start' ? 'Start' : 'End')).value;
            for (const input of list.querySelectorAll('[data-' + key + ']')) input.value = value;
        }
    });
    cancel.addEventListener('click', () => dialog.close());
    dialog.addEventListener('cancel', event => {
        if (preview.disabled) event.preventDefault();
    });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (preview.disabled || !selected.size) return;

        const filas = [...list.children].map(row => ({
            ingreso_id: row.dataset.id,
            fecha_inicio_contrato: row.querySelector('[data-start]')?.value || null,
            fecha_fin_contrato: row.querySelector('[data-end]')?.value || null,
        }));
        preview.disabled = cancel.disabled = true;
        list.querySelectorAll('[data-remove-ingreso]').forEach(button => { button.disabled = true; });
        status.textContent = 'Preparando la revisión.';
        try {
            const response = await fetch(dialog.dataset.previewUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': form.elements._token.value,
                },
                body: JSON.stringify({filas}),
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok || !result.id) {
                throw new Error(Object.values(result.errors || {}).flat()[0] || 'No se pudo preparar la revisión. Comprueba tu sesión.');
            }

            const url = new URL(dialog.dataset.reviewUrl.replace('LOTE', result.id));
            const filters = new URLSearchParams(location.search);
            for (const key of ['estado', 'q']) {
                if (filters.get(key)) url.searchParams.set(key, filters.get(key));
            }
            selected.clear();
            update();
            location.assign(url);
        } catch (error) {
            status.textContent = error.message;
        } finally {
            preview.disabled = cancel.disabled = false;
            list.querySelectorAll('[data-remove-ingreso]').forEach(button => { button.disabled = false; });
        }
    });
    update();
    return {update};
}

function dateInput(label, property, required = false) {
    const field = document.createElement('label');
    const input = document.createElement('input');
    input.type = 'date';
    input.className = 'form-control';
    input.dataset[property] = '1';
    input.required = required;
    field.append(label, input);
    return field;
}
