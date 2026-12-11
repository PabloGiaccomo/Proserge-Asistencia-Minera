const { chromium } = require('playwright');
const { execFileSync } = require('node:child_process');
const assert = require('node:assert/strict');
const fs = require('node:fs');

(async () => {
    const pages = JSON.parse(execFileSync('php', ['tests/Browser/render-bulk-role-assignment.php'], { encoding: 'utf8' }));
    const manifest = JSON.parse(fs.readFileSync('public/build/manifest.json', 'utf8'));
    const css = fs.readFileSync('public/build/' + manifest['resources/css/app.css'].file, 'utf8');
    const browser = await chromium.launch({ channel: 'chrome', headless: true });
    try {
        for (const width of [390, 1440]) {
            const page = await browser.newPage({ viewport: { width, height: 900 } });
            const submissions = [];
            await page.route('**/*', route => {
                const request = route.request();
                if (request.resourceType() !== 'document') return route.abort();

                const path = new URL(request.url()).pathname;
                let body = pages.index;
                if (request.method() === 'POST') {
                    submissions.push(new URLSearchParams(request.postData()));
                    body = path.endsWith('/vista-previa') ? pages.preview : pages.result;
                }

                return route.fulfill({
                    contentType: 'text/html; charset=utf-8',
                    body: body.replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, '').replace(/<link\b[^>]*>/gi, '')
                        .replace('</head>', `<style>${css}</style></head>`),
                });
            });
            await page.goto('http://localhost/usuarios/asignar-roles');
            await page.getByLabel('qa-uno@example.test').check();
            await page.getByLabel('qa-dos@example.test').check();
            await page.getByLabel('Lectura QA').check();
            await page.getByLabel('Exportación QA').check();
            await page.getByLabel('Motivo de la asignación').fill('Validación QA');
            await page.getByRole('button', { name: 'Revisar asignación' }).click();
            await page.getByRole('heading', { name: 'Revisar asignación' }).waitFor();
            assert.equal(submissions[0].getAll('usuarios[]').length, 2);
            assert.equal(submissions[0].getAll('roles[]').length, 2);
            await page.getByRole('button', { name: 'Confirmar asignación' }).click();
            await page.getByText('4 asignaciones agregadas').waitFor();
            assert.equal(submissions[1].get('revision'), 'synthetic-revision');
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
            console.log(`PASS ${width}px: selección, revisión y confirmación de roles en lote`);
            await page.close();
        }
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
