'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { chromium } = require('playwright');

(async () => {
    const fixtures = [1, 2].map(page => execFileSync('php', ['tests/Browser/render-user-pagination.php', String(page)], { encoding: 'utf8' }));
    const browser = await chromium.launch({ channel: 'chrome', headless: true });
    try {
        for (const width of [320, 390, 1440]) {
            const page = await browser.newPage({ viewport: { width, height: 900 } });
            const errors = [];
            page.on('pageerror', error => errors.push(error.message));
            await page.route('**/*', route => {
                const url = new URL(route.request().url());
                if (url.origin !== 'http://127.0.0.1:8477') return route.abort();
                if (route.request().resourceType() === 'document') {
                    return route.fulfill({ contentType: 'text/html', body: fixtures[url.searchParams.get('page') === '2' ? 1 : 0] });
                }
                const file = path.resolve('public', '.' + url.pathname);
                if (!file.startsWith(path.resolve('public') + path.sep) || !fs.existsSync(file) || !fs.statSync(file).isFile()) return route.abort();
                return route.fulfill({ body: fs.readFileSync(file), contentType: file.endsWith('.css') ? 'text/css' : file.endsWith('.js') ? 'application/javascript' : 'application/octet-stream' });
            });
            await page.goto('http://127.0.0.1:8477/usuarios?search=operador&estado=ACTIVO');
            assert.equal(await page.locator('tbody tr').count(), 25);
            const nav = page.getByRole('navigation', { name: 'Paginación de usuarios' });
            await nav.getByRole('link', { name: 'Siguiente' }).scrollIntoViewIfNeeded();
            const box = await nav.getByRole('link', { name: 'Siguiente' }).boundingBox();
            assert.ok(box.x >= 0 && box.x + box.width <= width, 'Siguiente debe quedar dentro de la pantalla');
            if (process.env.USER_PAGINATION_SCREENSHOTS === '1') {
                fs.mkdirSync('storage/codex_outputs/user-pagination', { recursive: true });
                await page.screenshot({ path: 'storage/codex_outputs/user-pagination/users-' + width + '.png' });
            }
            await nav.getByRole('link', { name: 'Siguiente' }).click();
            assert.equal(await page.locator('tbody tr').count(), 15);
            assert.match(page.url(), /search=operador/);
            assert.match(page.url(), /estado=ACTIVO/);
            await page.getByRole('navigation', { name: 'Paginación de usuarios' }).getByRole('link', { name: 'Anterior' }).click();
            assert.equal(await page.locator('tbody tr').count(), 25);
            assert.deepEqual(errors, []);
            await page.close();
        }
        console.log('Usuarios: paginación, filtros y controles verificados a 320/390/1440 px.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
