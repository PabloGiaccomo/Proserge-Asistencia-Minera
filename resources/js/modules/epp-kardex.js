document.addEventListener('DOMContentLoaded', function() {
                var searchInput = document.getElementById('kardexPersonalSearch');
                var resultsPanel = document.getElementById('kardexPersonalResults');
                var preview = document.getElementById('kardexPreview');
                var empty = document.getElementById('kardexEmpty');
                var workerName = document.getElementById('kardexWorkerName');
                var workerMeta = document.getElementById('kardexWorkerMeta');
                var tableHead = document.getElementById('kardexTableHead');
                var tableBody = document.getElementById('kardexTableBody');
                var previewPlaceholder = document.getElementById('kardexPreviewPlaceholder');
                var previewContent = document.getElementById('kardexPreviewContent');
                var downloadBtn = document.getElementById('kardexDownloadBtn');
                var pager = document.getElementById('kardexPagination');
                var perPage = document.getElementById('kardexPerPage');
                var pageSummary = document.getElementById('kardexPageSummary');
                var previousPage = document.getElementById('kardexPreviousPage');
                var nextPage = document.getElementById('kardexNextPage');

                if (!searchInput || !resultsPanel) return;

                var searchUrl = searchInput.getAttribute('data-personal-search-url');
                var detailUrl = searchInput.getAttribute('data-kardex-detail-url');
                var downloadUrl = searchInput.getAttribute('data-kardex-download-url');
                var timer = null;
                var selectedWorker = null;
                var activeItems = [];
                var searchAbortController = null;
                var searchRequestId = 0;
                var detailRequestId = 0;
                var detailAbortController = null;
                var pagination = { current_page: 1, last_page: 1, total: 0, from: 0, to: 0 };
                var requestedPage = 1;

                function escapeHtml(value) {
                    return String(value || '').replace(/[&<>"']/g, function(c) {
                        return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];
                    });
                }

                function closeResults() {
                    resultsPanel.hidden = true;
                    resultsPanel.innerHTML = '';
                }

                function renderSearchMessage(message) {
                    activeItems = [];
                    resultsPanel.innerHTML = '<div class="lgt-kardex-result-empty">' + escapeHtml(message) + '</div>';
                    positionResults();
                    resultsPanel.hidden = false;
                }

                function resetSelection() {
                    detailRequestId++;
                    if (detailAbortController) detailAbortController.abort();
                    selectedWorker = null;
                    preview.hidden = true;
                    empty.hidden = false;
                    downloadBtn.disabled = true;
                    pager.hidden = true;
                }

                function positionResults() {
                    resultsPanel.style.width = '100%';
                }

                function renderResults(items) {
                    activeItems = Array.isArray(items) ? items : [];

                    if (activeItems.length === 0) {
                        resultsPanel.innerHTML = '<div class="lgt-kardex-result-empty">Sin coincidencias.</div>';
                    } else {
                        resultsPanel.innerHTML = activeItems.map(function(person, index) {
                            return '<button type="button" class="lgt-kardex-result-row" data-index="' + index + '">' +
                                '<strong>' + escapeHtml(person.nombre || '') + '</strong>' +
                                '<span>' + escapeHtml([person.documento, person.puesto].filter(Boolean).join(' | ')) + '</span>' +
                            '</button>';
                        }).join('');
                    }

                    positionResults();
                    resultsPanel.hidden = false;
                }

                async function doSearch(query) {
                    if (query.length < 2) {
                        closeResults();
                        return;
                    }

                    if (searchAbortController) {
                        searchAbortController.abort();
                    }

                    searchAbortController = window.AbortController ? new AbortController() : null;
                    var requestId = ++searchRequestId;
                    var params = new URLSearchParams({ q: query, limit: '10' });

                    try {
                        var response = await fetch(searchUrl + '?' + params.toString(), {
                            headers: { 'Accept': 'application/json' },
                            credentials: 'same-origin',
                            signal: searchAbortController ? searchAbortController.signal : undefined,
                        });

                        if (requestId !== searchRequestId || query !== searchInput.value.trim()) {
                            return;
                        }

                        if (!response.ok) {
                            renderSearchMessage('No se pudo consultar personal. Recarga la pagina e intenta otra vez.');
                            return;
                        }

                        var payload = await response.json();
                        var items = payload.items || payload.data || [];
                        renderResults(items);
                    } catch (e) {
                        if (e && e.name === 'AbortError') {
                            return;
                        }

                        renderSearchMessage('No se pudo consultar personal. Revisa tu conexion e intenta otra vez.');
                    }
                }

                function renderKardexMatrix(kardex) {
                    var items = kardex && Array.isArray(kardex.items) ? kardex.items : [];
                    var rows = kardex && Array.isArray(kardex.rows) ? kardex.rows : [];
                    var hasObservations = Boolean(kardex && kardex.has_observations);

                    if (rows.length === 0) {
                        tableHead.innerHTML = '<tr><th>Nro</th><th>Fecha</th><th>EPP usado</th><th>Movimiento</th></tr>';
                        tableBody.innerHTML = '<tr><td colspan="4" class="lgt-kardex-loading">No tiene entregas de EPP registradas.</td></tr>';
                        return;
                    }

                    tableHead.innerHTML = '<tr>' +
                        '<th>Nro</th>' +
                        '<th>Fecha</th>' +
                        (items.length ? items.map(function(item) {
                            return '<th class="lgt-kardex-item-head">' + escapeHtml(item.label || 'EPP') + '<small>' + escapeHtml(item.sheet === 'posterior' ? 'Posterior' : 'Anterior') + '</small></th>';
                        }).join('') : '<th>EPP usado</th>') +
                        (hasObservations ? '<th>Observacion</th>' : '') +
                    '</tr>';

                    tableBody.innerHTML = rows.map(function(row) {
                        var codes = row.codes || {};
                        return '<tr>' +
                            '<td>' + escapeHtml(row.number || '-') + '</td>' +
                            '<td>' + escapeHtml(row.date || '-') + '</td>' +
                            (items.length ? items.map(function(item) {
                                return '<td class="lgt-kardex-code">' + escapeHtml(codes[item.key] || '') + '</td>';
                            }).join('') : '<td>-</td>') +
                            (hasObservations ? '<td class="lgt-kardex-observation">' + escapeHtml(row.observation || '') + '</td>' : '') +
                        '</tr>';
                    }).join('');
                }
                function renderPagination() {
                    pager.hidden = false;
                    pageSummary.textContent = 'Mostrando ' + pagination.from + '–' + pagination.to + ' de ' + pagination.total;
                    previousPage.disabled = pagination.current_page <= 1;
                    nextPage.disabled = pagination.current_page >= pagination.last_page;
                    perPage.disabled = false;
                    tableBody.removeAttribute('aria-busy');
                }

                async function loadPage(page) {
                    if (!selectedWorker) return;
                    var workerId = selectedWorker.id;
                    var requestId = ++detailRequestId;
                    requestedPage = page;
                    if (detailAbortController) detailAbortController.abort();
                    detailAbortController = window.AbortController ? new AbortController() : null;
                    downloadBtn.disabled = true;
                    var from = document.getElementById('kardexFechaDesde');
                    var to = document.getElementById('kardexFechaHasta');
                    to.setCustomValidity(to.value && from.value && to.value < from.value ? 'La fecha Hasta no puede ser anterior a Desde.' : '');
                    if (!from.checkValidity() || !to.checkValidity()) {
                        tableBody.removeAttribute('aria-busy');
                        tableBody.innerHTML = '<tr><td colspan="100">Selecciona un rango de fechas valido.</td></tr>';
                        pager.hidden = true;
                        return;
                    }
                    pager.hidden = false;
                    previousPage.disabled = true;
                    nextPage.disabled = true;
                    perPage.disabled = true;
                    pageSummary.textContent = 'Cargando registros...';
                    tableBody.setAttribute('aria-busy', 'true');
                    tableBody.innerHTML = '<tr><td colspan="100" class="lgt-kardex-loading">Cargando historial de EPP del trabajador...</td></tr>';
                    try {
                        var params = new URLSearchParams({ personal_id: workerId, page: String(page), per_page: perPage.value, mina_id: document.getElementById('kardexMinaDestino').value, fecha_desde: document.getElementById('kardexFechaDesde').value, fecha_hasta: document.getElementById('kardexFechaHasta').value });
                        var response = await fetch(detailUrl + '?' + params.toString(), {
                            headers: { 'Accept': 'application/json' },
                            credentials: 'same-origin',
                            signal: detailAbortController ? detailAbortController.signal : undefined,
                        });
                        if (!response.ok) throw new Error('kardex');
                        var payload = await response.json();
                        if (requestId !== detailRequestId || !selectedWorker || selectedWorker.id !== workerId) return;
                        var kardex = (payload.data && payload.data.kardex) || {};
                        renderKardexMatrix(kardex);
                        pagination = kardex.pagination || { current_page: 1, last_page: 1, total: 0, from: 0, to: 0 };
                        perPage.value = String(pagination.per_page || perPage.value);
                        renderPagination();
                        downloadBtn.disabled = false;
                    } catch (e) {
                        if (requestId !== detailRequestId || (e && e.name === 'AbortError')) return;
                        tableBody.removeAttribute('aria-busy');
                        tableBody.innerHTML = '<tr><td colspan="100" class="lgt-kardex-loading">No se pudo cargar el Kardex. <button type="button" class="lgt-btn lgt-btn-secondary" data-kardex-retry>Reintentar</button></td></tr>';
                        pageSummary.textContent = 'No se pudieron cargar los registros.';
                        perPage.disabled = false;
                    }
                }

                function applyPerson(person) {
                    selectedWorker = person;
                    searchInput.value = person.nombre || '';
                    closeResults();

                    // Update worker info
                    workerName.textContent = person.nombre || '-';
                    workerMeta.textContent = [person.documento, person.puesto].filter(Boolean).join(' | ') || '-';

                    // Show preview, hide empty state
                    empty.hidden = true;
                    preview.hidden = false;
                    previewPlaceholder.hidden = true;
                    previewContent.hidden = false;
                    downloadBtn.disabled = true;

                    perPage.value = '20';
                    loadPage(1);
                    searchInput.dispatchEvent(new Event('change', { bubbles: true }));
                }

                ['kardexMinaDestino', 'kardexFechaDesde', 'kardexFechaHasta'].forEach(function(id) { document.getElementById(id).addEventListener('change', function() { downloadBtn.disabled = true; loadPage(1); }); });
                perPage.addEventListener('change', function() { loadPage(1); });
                previousPage.addEventListener('click', function() { loadPage(pagination.current_page - 1); });
                nextPage.addEventListener('click', function() { loadPage(pagination.current_page + 1); });
                tableBody.addEventListener('click', function(event) {
                    if (event.target.closest('[data-kardex-retry]')) loadPage(requestedPage);
                });

                // Search input events
                searchInput.addEventListener('input', function() {
                    clearTimeout(timer);
                    var query = this.value.trim();
                    resetSelection();

                    if (query === '') {
                        closeResults();
                        return;
                    }

                    if (query.length < 2) {
                        renderSearchMessage('Escribe al menos 2 caracteres para buscar.');
                        return;
                    }

                    renderSearchMessage('Buscando coincidencias...');
                    timer = setTimeout(function() { doSearch(query); }, 180);
                });

                searchInput.addEventListener('focus', function() {
                    if (activeItems.length > 0) {
                        positionResults();
                        resultsPanel.hidden = false;
                        return;
                    }

                    var query = this.value.trim();
                    if (query.length >= 2) {
                        renderSearchMessage('Buscando coincidencias...');
                        clearTimeout(timer);
                        timer = setTimeout(function() { doSearch(query); }, 120);
                    }
                });

                searchInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape') {
                        closeResults();
                    }
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        if (activeItems.length > 0) {
                            applyPerson(activeItems[0]);
                        }
                    }
                });

                // Results panel selection. Use mousedown so the row is applied before focus/outside handlers close the panel.
                resultsPanel.addEventListener('mousedown', function(e) {
                    var row = e.target.closest('[data-index]');
                    if (!row) return;
                    e.preventDefault();
                    var person = activeItems[Number(row.dataset.index)];
                    if (person) {
                        applyPerson(person);
                    }
                });

                downloadBtn.addEventListener('click', function() {
                    if (!selectedWorker || downloadBtn.disabled) {
                        return;
                    }

                    var from = document.getElementById('kardexFechaDesde');
                    var to = document.getElementById('kardexFechaHasta');
                    to.setCustomValidity(to.value && from.value && to.value < from.value ? 'La fecha Hasta no puede ser anterior a Desde.' : '');
                    if (!from.reportValidity() || !to.reportValidity()) return;
                    var params = new URLSearchParams({ personal_id: selectedWorker.id, fecha_desde: from.value, fecha_hasta: to.value, mina_id: document.getElementById('kardexMinaDestino').value });
                    window.location.href = downloadUrl + '?' + params.toString();
                });

                // Close results on outside click
                document.addEventListener('mousedown', function(e) {
                    if (resultsPanel.contains(e.target) || e.target === searchInput) {
                        return;
                    }
                    closeResults();
                });

                // Reposition on scroll/resize
                function repositionHandler() {
                    if (!resultsPanel.hidden) {
                        positionResults();
                    }
                }
                window.addEventListener('scroll', repositionHandler, true);
                window.addEventListener('resize', repositionHandler);
            });
