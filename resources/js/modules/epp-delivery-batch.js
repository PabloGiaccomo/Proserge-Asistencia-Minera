function normalizedText(value) {
    return String(value ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim().toLowerCase();
}

function readJson(form, selector) {
    return JSON.parse(form.querySelector(selector).textContent);
}

function renderAttributes(container, config = {}, initial = {}, replacement = false) {
    container.replaceChildren();

    function addSelect(label, options, value, field, attributeIndex = null) {
        const values = (Array.isArray(options) ? options : []).map(option => String(option ?? '').trim()).filter(Boolean);
        if (!values.length) return;

        const wrapper = document.createElement('label');
        wrapper.className = 'epp-delivery-field';
        const caption = document.createElement('span');
        caption.textContent = label;
        const select = document.createElement('select');
        select.required = true;
        select.append(new Option('Seleccionar ' + label.toLowerCase(), ''));
        values.forEach(option => select.append(new Option(option, option, false, normalizedText(option) === normalizedText(value))));

        if (attributeIndex === null) {
            if (replacement) {
                select.name = field;
            } else {
                select.dataset.eppField = field;
            }
        } else if (replacement) {
            const name = document.createElement('input');
            name.type = 'hidden';
            name.name = 'atributos[' + attributeIndex + '][nombre]';
            name.value = label;
            wrapper.append(name);
            select.name = 'atributos[' + attributeIndex + '][valor]';
        } else {
            select.dataset.eppAttribute = label;
        }

        wrapper.prepend(caption);
        wrapper.append(select);
        container.append(wrapper);
    }

    if (config.requiere_talla) addSelect('Talla', config.tallas, initial.talla, 'talla');
    if (config.requiere_color) addSelect('Color', config.colores, initial.color, 'color');
    const attributes = Object.values(initial.atributos || {});
    (config.otros_atributos || []).forEach((attribute, index) => {
        const name = String(attribute.nombre ?? '').trim();
        if (!name) return;
        const previous = attributes.find(item => normalizedText(item.nombre) === normalizedText(name) || String(item.index) === String(index));
        addSelect(name, attribute.valores, previous?.valor, null, index);
    });

    container.hidden = !container.childElementCount;
}

function initReplacement(form) {
    const picker = form.querySelector('#eppSelect');
    const container = form.querySelector('#eppDeliveryAttributes');
    const config = readJson(form, '[data-epp-delivery-config]');
    const previous = readJson(form, '[data-epp-replacement-attributes]');
    const initialProduct = picker.value;

    function sync() {
        renderAttributes(container, config[picker.value], picker.value === initialProduct ? previous : {}, true);
    }

    picker.addEventListener('change', sync);
    sync();
}

function initBatch(form) {
    const worker = form.querySelector('[name="personal_id"]');
    const workerSearch = form.querySelector('#eppPersonalSearch');
    const picker = form.querySelector('#eppBatchOptions');
    const search = form.querySelector('[data-epp-batch-search]');
    const empty = form.querySelector('[data-epp-batch-empty]');
    const summary = form.querySelector('[data-epp-batch-summary]');
    const count = form.querySelector('[data-epp-batch-count]');
    const list = form.querySelector('[data-epp-batch-list]');
    const template = form.querySelector('[data-epp-batch-template]');
    const error = form.querySelector('[data-epp-batch-error]');
    const payload = form.querySelector('[data-epp-batch-payload]');
    const submit = form.querySelector('[type="submit"]');
    const config = readJson(form, '[data-epp-delivery-config]');
    const restoredItems = readJson(form, '[data-epp-batch-initial]');
    const catalog = new Map(Array.from(picker.querySelectorAll('[data-epp-batch-option]'), option => {
        const checkbox = option.querySelector('input');
        const name = option.querySelector('strong').textContent;
        const code = option.querySelector('small')?.textContent;
        return [checkbox.value, {
            checkbox,
            option,
            name,
            searchText: normalizedText(name + ' ' + (code ?? '')),
        }];
    }));
    let submitting = false;

    function showError(message) {
        error.textContent = message;
        error.hidden = false;
    }

    function syncSelection() {
        const selected = new Set(Array.from(list.children, row => row.dataset.eppId));
        catalog.forEach(item => {
            item.checkbox.checked = selected.has(item.checkbox.value);
        });
        count.textContent = '(' + list.childElementCount + ')';
        summary.hidden = !list.childElementCount;
        workerSearch.readOnly = Boolean(worker.value) && list.childElementCount > 0;
    }

    function addRow(eppId, initial = {}) {
        if (list.childElementCount >= 50) {
            showError('Puedes incluir hasta 50 artículos en una firma.');
            return null;
        }

        const row = template.content.firstElementChild.cloneNode(true);
        const name = catalog.get(eppId)?.name ?? 'EPP no disponible en el catálogo';
        row.dataset.eppId = eppId;
        row.querySelector('[data-epp-batch-name]').textContent = name;
        row.querySelector('[data-epp-field="cantidad"]').value = initial.cantidad ?? 1;
        row.querySelector('[data-epp-field="fecha_entrega"]').value = initial.fecha_entrega ?? form.dataset.defaultDate;
        row.querySelector('[data-epp-field="observacion"]').value = initial.observacion ?? '';
        row.querySelector('.epp-batch-note').open = Boolean(initial.observacion);
        row.querySelector('[data-epp-repeat-item]').setAttribute('aria-label', 'Agregar otra línea de ' + name);
        row.querySelector('[data-epp-repeat-item]').disabled = !catalog.has(eppId);
        row.querySelector('[data-epp-remove-from-batch]').setAttribute('aria-label', 'Quitar ' + name);
        renderAttributes(row.querySelector('[data-epp-item-attributes]'), config[eppId], initial);
        list.append(row);
        return row;
    }

    function filterCatalog() {
        const terms = normalizedText(search.value).split(/\s+/).filter(Boolean);
        let matches = 0;
        catalog.forEach(item => {
            item.option.hidden = !terms.every(term => item.searchText.includes(term));
            if (!item.option.hidden) matches++;
        });
        empty.hidden = matches !== 0;
    }

    search.addEventListener('input', filterCatalog);
    search.addEventListener('keydown', event => {
        if (event.key === 'Enter') event.preventDefault();
    });
    picker.addEventListener('change', event => {
        const checkbox = event.target;
        error.hidden = true;
        if (checkbox.checked) {
            addRow(checkbox.value);
        } else {
            Array.from(list.children).filter(row => row.dataset.eppId === checkbox.value).forEach(row => row.remove());
        }
        syncSelection();
    });

    list.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button) return;

        const row = button.closest('[data-epp-batch-item]');
        const eppId = row.dataset.eppId;
        error.hidden = true;
        if (button.matches('[data-epp-remove-from-batch]')) {
            const product = catalog.get(eppId);
            row.remove();
            (!product || product.option.hidden ? search : product.checkbox).focus();
        } else {
            addRow(eppId)?.querySelector('[data-epp-field="cantidad"]').focus();
        }
        syncSelection();
    });

    workerSearch.addEventListener('input', () => workerSearch.setCustomValidity(''));
    worker.addEventListener('change', () => {
        workerSearch.setCustomValidity('');
        syncSelection();
    });
    form.addEventListener('submit', event => {
        error.hidden = true;
        if (submitting || !worker.value || !list.childElementCount) {
            event.preventDefault();
            if (!worker.value) {
                workerSearch.setCustomValidity('Selecciona al trabajador desde los resultados de búsqueda.');
                workerSearch.reportValidity();
            } else if (!list.childElementCount) {
                showError('Selecciona al menos un EPP antes de continuar a la firma.');
                search.focus();
            }
            return;
        }

        payload.value = JSON.stringify(Array.from(list.children, row => ({
            epp_id: row.dataset.eppId,
            ...Object.fromEntries(Array.from(row.querySelectorAll('[data-epp-field]'), field => [field.dataset.eppField, field.value])),
            atributos: Array.from(row.querySelectorAll('[data-epp-attribute]'), field => ({ nombre: field.dataset.eppAttribute, valor: field.value })),
        })));
        submitting = true;
        submit.disabled = true;
    });
    window.addEventListener('pageshow', () => {
        submitting = false;
        submit.disabled = false;
    });

    Object.values(restoredItems || {}).forEach(item => {
        if (item?.epp_id) addRow(item.epp_id, item);
    });
    filterCatalog();
    syncSelection();
}

export function initEppDeliveryBatches() {
    document.querySelectorAll('[data-epp-replacement-form]').forEach(initReplacement);
    document.querySelectorAll('[data-epp-batch-form]').forEach(initBatch);
}
