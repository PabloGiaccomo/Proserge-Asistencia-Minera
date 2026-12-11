const { chromium } = require('playwright');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

(async () => {
    const browser = await chromium.launch({ channel: 'chrome', headless: true });
    try {
        const page = await browser.newPage();
        const buildDir = process.env.PROSERGE_BROWSER_BUILD || 'public/build';
        const manifest = JSON.parse(fs.readFileSync(path.join(buildDir, 'manifest.json'), 'utf8'));
        await page.addInitScript({ path: path.join(buildDir, manifest['resources/js/app.js'].file) });
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        const html = execFileSync('C:/xampp/php/php.exe', ['tests/Browser/render-epp-signed-delivery.php', 'catalog-form'], { encoding: 'utf8' });
        const historyRequests = [];
        await page.route('**/*', route => {
            const document = route.request().resourceType() === 'document';
            const url = new URL(route.request().url());
            if (url.pathname.endsWith('/entregas/ultima')) {
                const item = url.searchParams.get('epp_id');
                historyRequests.push(item || 'list');
                const json = item ? { data: { fecha_entrega: '20/11/2026', cantidad: 1, estado: 'DEVUELTO', estado_label: 'Devuelto', observacion: `Detalle ${item}` } } : { items: [
                    { id: 'gloves', nombre: 'Guantes Showa', fecha_entrega: '20/11/2026' },
                    { id: 'helmet', nombre: 'Casco', fecha_entrega: '19/11/2026' },
                ] };
                return route.fulfill({ json });
            }
            const body = document ? html.replace(/<script\b[^>]*\bsrc=[^>]*>[\s\S]*?<\/script>/gi, '').replace(/<link\b[^>]*>/gi, '') : JSON.stringify({ data: null, items: [{ id: '00000000-0000-0000-0000-000000000003', label: 'TRABAJADOR DE PRUEBA MOVIL', nombre: 'TRABAJADOR DE PRUEBA MOVIL', documento: '00000001', puesto: 'OPERARIO', estado: 'ACTIVO' }] });
            return route.fulfill({ contentType: document ? 'text/html' : 'application/json', body });
        });
        await page.goto('http://127.0.0.1:8000/synthetic-epp-catalog');
        await page.addStyleTag({ path: 'public/proserge-app.css' });
        await page.addStyleTag({ path: path.join(buildDir, manifest['resources/css/app.css'].file) });
        await page.addStyleTag({ path: 'resources/css/modules/epps.css' });
        await page.locator('[data-epp-open-modal="eppDeliveryModal"]').click();
        const history = page.locator('[data-epp-history-list]');
        await history.getByText('Guantes Showa').waitFor();
        assert.deepEqual(historyRequests.splice(0), ['list']);
        await page.locator('#eppPersonalSearch').fill('PRUEBA');
        await page.locator('#eppPersonalResults button').click();
        await history.getByText('Guantes Showa').waitFor();
        assert.deepEqual(historyRequests, ['list']);
        await history.getByText('Guantes Showa').click();
        await history.getByText('Detalle gloves').waitFor();
        await history.locator('summary').filter({ hasText: 'Casco' }).press('Enter');
        await history.getByText('Detalle helmet').waitFor();
        assert.equal(await history.locator('details[open]').count(), 1);
        assert.deepEqual(historyRequests, ['list', 'gloves', 'helmet']);
        await page.locator('#eppDestinationMine').selectOption('00000000-0000-0000-0000-000000000020');
        const search = page.getByRole('searchbox', { name: 'Buscar EPP' });
        const rows = page.locator('[data-epp-batch-item]');
        await search.fill('seguridád guantes');
        await page.getByRole('checkbox', { name: /GUANTES DE SEGURIDAD/ }).check();
        await rows.nth(0).getByLabel('Talla').selectOption('M');
        await rows.nth(0).getByLabel('Fecha de entrega').fill('2026-10-01');
        assert.equal(await rows.count(), 1);
        assert.equal(await page.locator('#eppPersonalSearch').getAttribute('readonly'), '');
        await search.fill('GLV-REP');
        await page.getByRole('checkbox', { name: /GUANTES DE REEMPLAZO/ }).check();
        await rows.nth(1).getByLabel('Talla').selectOption('L');
        await rows.nth(1).getByLabel('Cantidad').fill('3');
        await rows.nth(1).getByLabel('Fecha de entrega').fill('2026-10-04');
        await rows.nth(1).getByText('Observación (opcional)').click();
        await rows.nth(1).getByLabel('Observación del EPP').fill('Entrega de prueba');
        assert.equal(await rows.count(), 2);
        await rows.nth(1).getByRole('button', { name: 'Agregar otra línea de GUANTES DE REEMPLAZO' }).click();
        assert.equal(await rows.count(), 3);
        await rows.nth(2).getByRole('button', { name: 'Quitar GUANTES DE REEMPLAZO' }).click();
        assert.equal(await rows.count(), 2);
        await search.fill('');
        assert.equal(await page.getByRole('checkbox', { name: /GUANTES DE SEGURIDAD/ }).isChecked(), true);
        assert.equal(await rows.nth(0).getByLabel('Fecha de entrega').inputValue(), '2026-10-01');
        for (const width of [320, 375, 756, 1440]) {
            await page.setViewportSize({ width, height: 900 });
            const sizes = await page.locator('#eppDeliveryModal .epp-modal-card').evaluate(element => [element.scrollWidth, element.clientWidth]);
            assert.ok(sizes[0] <= sizes[1] + 1, `${width}: modal overflow ${sizes}`);
            const positions = await page.locator('#eppDeliveryModal form').evaluate(form => {
                const editor = form.querySelector('[data-epp-batch-summary]').getBoundingClientRect();
                const history = form.querySelector('.epp-delivery-history').getBoundingClientRect();
                return { separated: editor.right <= history.left + 1 || editor.bottom <= history.top + 1 || history.right <= editor.left + 1 };
            });
            assert.equal(positions.separated, true, `${width}: history panel must not overlap item fields`);
            await page.screenshot({ path: `storage/app/testing/epp-catalog-batch-${width}.png`, fullPage: true });
        }
        await page.locator('[data-epp-remove-from-batch]').first().click();
        assert.equal(await page.locator('[data-epp-batch-item]').count(), 1);
        assert.equal(await rows.first().getByLabel('Cantidad').inputValue(), '3');
        assert.equal(await page.getByRole('checkbox', { name: /GUANTES DE SEGURIDAD/ }).isChecked(), false);
        await page.getByRole('checkbox', { name: /GUANTES DE SEGURIDAD/ }).check();
        await rows.nth(1).getByLabel('Talla').selectOption('M');
        await rows.nth(1).getByLabel('Fecha de entrega').fill('2026-10-07');
        // Prevent navigation only after the production submit listener has prepared the payload.
        await page.locator('[data-epp-batch-form]').evaluate(form => form.addEventListener('submit', event => { event.preventDefault(); window.batchPosted = Object.fromEntries(new FormData(form)); }));
        await page.locator('[data-epp-batch-form] button[type="submit"]').click();
        const posted = await page.evaluate(() => window.batchPosted);
        const batch = JSON.parse(posted.items);
        assert.equal(batch[0].cantidad, '3');
        assert.equal(batch[0].talla, 'L');
        assert.equal(batch[0].fecha_entrega, '2026-10-04');
        assert.equal(batch[0].observacion, 'Entrega de prueba');
        assert.equal(batch[1].fecha_entrega, '2026-10-07');
        assert.equal(posted.mina_destino_id, '00000000-0000-0000-0000-000000000020');
        assert.equal(posted.personal_id, '00000000-0000-0000-0000-000000000003');
        assert.equal(posted.personal_label, 'TRABAJADOR DE PRUEBA MOVIL', 'El nombre visible debe sobrevivir al regreso por validacion');
        assert.deepEqual(historyRequests, ['list', 'gloves', 'helmet'], 'Editar el lote no debe volver a consultar el historial');
        const recovered = await browser.newPage();
        const recoveredHtml = execFileSync('C:/xampp/php/php.exe', ['tests/Browser/render-epp-signed-delivery.php', 'catalog-recovery'], { encoding: 'utf8' });
        await recovered.addInitScript({ path: path.join(buildDir, manifest['resources/js/app.js'].file) });
        await recovered.route('**/*', route => route.fulfill({ contentType: 'text/html', body: route.request().resourceType() === 'document' ? recoveredHtml.replace(/<script\b[^>]*\bsrc=[^>]*>[\s\S]*?<\/script>/gi, '').replace(/<link\b[^>]*>/gi, '') : '' }));
        await recovered.goto('http://127.0.0.1:8000/synthetic-epp-recovery');
        assert.equal(await recovered.locator('[data-epp-batch-item]').count(), 1);
        assert.equal(await recovered.locator('[data-epp-batch-item]').getByLabel('Fecha de entrega').inputValue(), '2026-10-03');
        assert.equal(await recovered.locator('#eppPersonalSearch').inputValue(), 'TRABAJADOR DE PRUEBA MOVIL');
        assert.equal(await recovered.locator('#eppPersonalSearch').getAttribute('readonly'), '');
        await recovered.close();
        const replacement = await browser.newPage();
        const replacementHtml = execFileSync('C:/xampp/php/php.exe', ['tests/Browser/render-epp-signed-delivery.php', 'catalog-replacement'], { encoding: 'utf8' });
        await replacement.addInitScript({ path: path.join(buildDir, manifest['resources/js/app.js'].file) });
        await replacement.route('**/*', route => route.fulfill({ contentType: 'text/html', body: route.request().resourceType() === 'document' ? replacementHtml.replace(/<script\b[^>]*\bsrc=[^>]*>[\s\S]*?<\/script>/gi, '').replace(/<link\b[^>]*>/gi, '') : '' }));
        await replacement.goto('http://127.0.0.1:8000/synthetic-epp-replacement');
        assert.equal(await replacement.locator('#eppDeliveryAttributes [name="talla"]').inputValue(), 'L');
        assert.equal(await replacement.locator('#eppDeliveryModal [name="fecha_entrega"]').inputValue(), '2026-10-03');
        assert.equal(await replacement.getByRole('searchbox', { name: 'Buscar EPP' }).count(), 0);
        await replacement.close();
        assert.deepEqual(errors, []);
        console.log('PASS catalog batch: search by name and code, multi-select, per-item dates, keep worker, remove/reindex, responsive modal');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
