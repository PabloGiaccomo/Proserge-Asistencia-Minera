const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const { chromium } = require('playwright');

const origin = 'http://127.0.0.1:8476';
const key = '09000000-0000-4000-8000-00000000000';
const lot = key + '1';
const config = { encoding: 'utf8', env: { ...process.env, APP_URL: origin } };
const render = (name, ...args) => execFileSync('php', ['tests/Browser/render-rrhh-batches.php', name, ...args], config);
const contracts = '/personal/contratos/firmados';
const contractLot = contracts + '/lotes/' + lot;
const ingresos = '/personal/ingresos/lotes';
const review = ingresos + '/' + lot;
const windows = [{width: 390, height: 844}, {width: 1440, height: 1000}];

(async () => {
    const pages = {
        contracts: render('contratos'),
        review: render('revision'),
        inbox: render('bandeja'),
    };
    const results = Object.fromEntries(['', 'MORALES', '10000101', 'SIN COINCIDENCIAS'].map(query => [
        query, JSON.parse(render('bandeja-resultados', query)),
    ]));
    const browser = await chromium.launch({ channel: 'chrome', headless: true });
    try {
        for (const viewport of windows) {
            const page = await browser.newPage({ viewport });
            const failures = [];
            page.on('pageerror', error => failures.push(error.message));
            const uploadRows = [];
            const reviewRows = [
                { id: key + '2', estado: 'LISTA', mensaje: null },
                { id: key + '3', estado: 'LISTA', mensaje: null },
            ];
            const candidate = { id: key + '6', trabajador: 'Persona de prueba', numero: 2, periodo: '04/11/2026 al 04/12/2026' };
            let requestLost = false;
            let activationDone = false;
            await page.route('**/*', async route => {
                const request = route.request();
                const path = new URL(request.url()).pathname;
                const method = request.method();
                if (path === contracts) return route.fulfill({ contentType: 'text/html', body: pages.contracts });
                if (path === contracts + '/lotes') return route.fulfill({ status: 201, json: { id: lot } });
                if (path === contractLot) return route.fulfill({ json: { revision: 'test', archivos: uploadRows } });
                if (path === contractLot + '/archivos' && method === 'POST') {
                    const id = key + (uploadRows.length + 2);
                    const name = request.postData().match(/filename="([^"]+)"/)[1];
                    uploadRows.push({ id, nombre: name, estado: 'PENDIENTE', listo: false });
                    return route.fulfill({ status: 201, json: { id } });
                }
                if (path === contracts + '/buscar') return route.fulfill({ json: { contratos: [candidate] } });
                if (path === contracts + '/listos') return route.fulfill({ json: {
                    contratos: activationDone ? [] : [{ ...candidate, revision: 'revision-de-prueba' }], mas: false,
                } });
                if (path === contracts + '/activar') {
                    assert.equal(request.postDataJSON().contratos[0].id, candidate.id);
                    activationDone = true;
                    return route.fulfill({ json: { resultados: [{id: candidate.id, estado: 'ACTIVO'}] } });
                }
                if (path.startsWith(contractLot + '/archivos/') && method === 'PATCH') {
                    const row = uploadRows.find(row => path.endsWith(row.id));
                    row.contrato = { ...candidate, id: key + (uploadRows.indexOf(row) + 6) };
                    row.listo = true;
                    return route.fulfill({ json: { ok: true } });
                }
                if (path === contractLot + '/confirmar') {
                    assert.deepEqual(request.postDataJSON().archivos, uploadRows.map(row => row.id));
                    for (const row of uploadRows) Object.assign(row, { estado: 'GUARDADO', listo: false, mensaje: 'PDF guardado.' });
                    return route.fulfill({ json: { resultados: uploadRows } });
                }
                if (path === '/personal/fichas/temporales') {
                    const query = new URL(request.url()).searchParams.get('q') || '';
                    if (query === 'ERROR DE PRUEBA') return route.fulfill({status: 503});
                    return request.headers().accept === 'application/json'
                        ? route.fulfill({json: results[query]})
                        : route.fulfill({contentType: 'text/html; charset=utf-8', body: pages.inbox});
                }
                if (path === ingresos && method === 'POST') {
                    const [alta, update] = request.postDataJSON().filas;
                    assert.deepEqual(request.postDataJSON().filas.map(row => row.ingreso_id), [key + '4', key + '5']);
                    assert.equal(alta.fecha_inicio_contrato, '2026-11-04');
                    assert.equal(update.fecha_inicio_contrato, null);
                    return route.fulfill({ status: 201, json: { id: lot } });
                }
                if (path === review) {
                    return request.headers().accept === 'application/json'
                        ? route.fulfill({ json: { filas: reviewRows, vencido: false } })
                        : route.fulfill({ contentType: 'text/html', body: pages.review });
                }
                if (path.startsWith(review + '/filas/') && path.endsWith('/revision')) {
                    const isNewHire = path.includes('/' + key + '2/');
                    return route.fulfill({ json: {
                        proposito: isNewHire ? 'ALTA' : 'ACTUALIZACION',
                        campos: [{campo: 'Correo', antes: isNewHire ? null : 'actual@example.test', propuesto: 'nuevo@example.test'}],
                        familiares: [{mensaje: 'Agregar familiar', campos: [
                            {campo: 'Apellidos y nombres', propuesto: 'FAMILIAR DE PRUEBA'},
                            {campo: 'Parentesco', propuesto: 'Hijo'},
                            {campo: 'Contacto de emergencia', propuesto: 'No'},
                        ]}],
                    } });
                }
                if (path === review + '/confirmar') {
                    const payload = request.postDataJSON();
                    assert.equal(payload.revisado, true);
                    assert.deepEqual(payload.filas, requestLost ? [key + '3'] : [key + '2']);
                    const result = reviewRows.filter(row => payload.filas.includes(row.id));
                    if (!requestLost) {
                        requestLost = true;
                        Object.assign(result[0], { estado: 'ACEPTADA', mensaje: 'Ficha agregada.' });
                        return route.abort();
                    }
                    for (const row of result) Object.assign(row, { estado: 'ACEPTADA', mensaje: 'Ficha aceptada.' });
                    return route.fulfill({ json: { resultados: result } });
                }
                if (path.startsWith('/build/')) {
                    const file = require('node:path').resolve('public', '.' + path);
                    if (require('node:fs').existsSync(file)) return route.fulfill({ path: file });
                }
                return route.fulfill({ status: 404 });
            });

            await page.goto(origin + contracts);
            await page.locator('#signed-files').setInputFiles(['uno.pdf', 'dos.pdf'].map(name => ({
                name, mimeType: 'application/pdf', buffer: Buffer.from('%PDF-1.4 sintético'),
            })));
            await page.getByText('PDF recibidos: 2', { exact: false }).waitFor();
            for (const row of [0, 1]) {
                const entry = page.locator('.signed-row').nth(row);
                await entry.getByLabel('Buscar trabajador').fill('Persona');
                await entry.getByRole('button', { name: 'Buscar contrato' }).click();
                await entry.getByRole('button', { name: /Persona de prueba/ }).click();
                await entry.getByText('Listo para revisar y guardar.').waitFor();
            }
            await page.getByRole('button', { name: 'Marcar todos los listos' }).click();
            assert.equal(await page.getByRole('button', { name: /Guardar seleccionados/ }).isDisabled(), true);
            await page.getByLabel('Revisé el PDF y el periodo de cada contrato marcado.').check();
            await page.getByRole('button', { name: /Guardar seleccionados/ }).click();
            await page.getByText('PDF guardados: 2. Por revisar: 0.').waitFor();
            await page.getByText('Contratos firmados listos para activar', { exact: true }).click();
            await page.getByLabel('Revisé y quiero activar este contrato').check();
            await page.getByRole('button', { name: 'Activar seleccionados' }).click();
            await page.getByText('Contratos activados: 1. Por revisar: 0.').waitFor();
            await page.screenshot({path: require('node:path').join(require('node:os').tmpdir(), 'proserge-rrhh-contratos-' + viewport.width + '.png'), fullPage: true});

            await page.goto(origin + '/personal/fichas/temporales?estado=FICHA_RECIBIDA');
            const alta = page.getByRole('checkbox', { name: /Seleccionar ficha de MORALES/ });
            const actualizacion = page.getByRole('checkbox', { name: /Seleccionar ficha de RUIZ/ });
            const filter = async query => {
                await page.getByRole('textbox', { name: 'Buscar', exact: true }).fill(query);
                await page.getByRole('button', { name: 'Filtrar', exact: true }).click();
                await page.waitForURL(url => (url.searchParams.get('q') || '') === query);
            };
            const inbox = page.locator('[data-ingresos-inbox]');
            const firstRow = inbox.locator('tbody tr').first();
            await inbox.screenshot({path: require('node:path').join(require('node:os').tmpdir(), 'proserge-ingresos-bandeja-' + viewport.width + '.png')});
            assert.equal(await inbox.locator('tbody tr').count(), 6);
            const rowHeight = (await firstRow.boundingBox()).height;
            assert.ok(rowHeight <= (viewport.width === 390 ? 170 : 58), 'Altura de fila a ' + viewport.width + ' px: ' + rowHeight);
            const checkPosition = await alta.boundingBox();
            const namePosition = await firstRow.locator('.ingresos-worker-cell strong').boundingBox();
            assert.ok(checkPosition.x < namePosition.x && Math.abs(checkPosition.y - namePosition.y) < 18);
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);

            await filter('MORALES');
            await inbox.locator('summary[aria-label^="Más acciones para MORALES"]').click();
            await inbox.getByRole('button', { name: 'Ficha errónea' }).click();
            await page.getByRole('dialog').getByRole('button', { name: 'Cancelar', exact: true }).click();
            await alta.check();
            assert.equal(new URL(page.url()).searchParams.get('q'), 'MORALES');
            await filter('10000101');
            await page.getByText('1 fuera del filtro actual').waitFor();
            await actualizacion.check();
            assert.equal(new URL(page.url()).searchParams.get('q'), '10000101');
            await page.getByRole('textbox', { name: 'Buscar', exact: true }).fill('ERROR DE PRUEBA');
            await page.getByRole('button', { name: 'Filtrar', exact: true }).click();
            await page.getByText('No se pudo actualizar el listado.', {exact: false}).waitFor();
            assert.equal(await actualizacion.isChecked(), true);
            assert.equal(await page.getByRole('button', { name: 'Revisar seleccionadas (2)' }).isEnabled(), true);
            await filter('SIN COINCIDENCIAS');
            await page.getByText('2 fuera del filtro actual').waitFor();
            await page.getByText('No hay fichas recibidas con esos filtros.').waitFor();
            await filter('MORALES');
            assert.equal(await alta.isChecked(), true);
            await filter('10000101');
            assert.equal(await actualizacion.isChecked(), true);
            await page.getByRole('button', { name: 'Revisar seleccionadas (2)' }).click();
            await page.getByRole('button', { name: /Quitar RUIZ/ }).click();
            await page.getByRole('button', { name: 'Volver a la selección' }).click();
            assert.equal(await actualizacion.isChecked(), false);
            await actualizacion.check();

            await filter('');
            assert.equal(await alta.isChecked(), true);
            assert.equal(await actualizacion.isChecked(), true);
            await page.getByRole('button', { name: 'Revisar seleccionadas (2)' }).click();
            await page.getByLabel('Fecha de inicio común').fill('2026-11-04');
            await page.getByRole('button', { name: 'Copiar fechas a las altas' }).click();
            await page.getByRole('button', { name: 'Ver fichas por confirmar' }).click();
            await page.waitForURL(origin + review + '?estado=FICHA_RECIBIDA');
            const checks = page.getByLabel('Revisé esta ficha');
            assert.equal(await checks.first().isEnabled(), true);
            const firstReviewRow = page.locator('.ingreso-lote-row').first();
            assert.ok((await firstReviewRow.boundingBox()).height <= (viewport.width === 390 ? 112 : 72));
            await checks.first().check();
            await checks.first().uncheck();
            assert.equal(await page.getByRole('button', { name: 'Aceptar revisadas', exact: true }).isDisabled(), true);
            await page.screenshot({path: require('node:path').join(require('node:os').tmpdir(), 'proserge-ingresos-revision-compacta-' + viewport.width + '.png'), fullPage: true});
            for (const details of await page.locator('[data-fila-review]').all()) {
                await details.locator('summary').click();
                await details.getByText(/^(Propuesto · )?nuevo@example\.test$/).waitFor();
                await details.getByText('FAMILIAR DE PRUEBA', {exact: true}).waitFor();
            }
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
            await page.screenshot({path: require('node:path').join(require('node:os').tmpdir(), 'proserge-rrhh-comparacion-' + viewport.width + '.png'), fullPage: true});
            await checks.first().check();
            await page.getByRole('button', { name: 'Aceptar 1 revisada', exact: true }).click();
            await page.getByText(/La solicitud se interrumpió/).waitFor();
            await page.getByRole('button', { name: 'Consultar resultado' }).click();
            await page.getByText('Fichas aceptadas en este lote: 1.').waitFor();
            assert.equal(await checks.count(), 1);
            assert.equal(await checks.first().isChecked(), false);
            await checks.first().check();
            await page.getByRole('button', { name: 'Aceptar 1 revisada', exact: true }).click();
            await page.getByText('Fichas aceptadas en este lote: 2.').waitFor();
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
            await page.screenshot({path: require('node:path').join(require('node:os').tmpdir(), 'proserge-rrhh-ingresos-' + viewport.width + '.png'), fullPage: true});
            assert.deepEqual(failures, []);
            await page.close();
        }
        console.log('RRHH: contratos e ingresos verificados en Chrome 390 y 1440 px.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
