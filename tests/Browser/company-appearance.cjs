const { chromium } = require('playwright');
const { execFileSync } = require('node:child_process');
const assert = require('node:assert/strict');
const fs = require('node:fs');

(async () => {
    const pages = JSON.parse(execFileSync('php', ['tests/Browser/render-company-appearance.php'], { encoding: 'utf8' }));
    const manifest = JSON.parse(fs.readFileSync('public/build/manifest.json', 'utf8'));
    const css = fs.readFileSync('public/build/' + manifest['resources/css/app.css'].file, 'utf8');
    const browser = await chromium.launch({ channel: 'chrome', headless: true });
    try {
        for (const width of [390, 1440]) {
            const page = await browser.newPage({ viewport: { width, height: 900 }, colorScheme: 'dark' });
            await page.route('**/*', route => {
                const request = route.request();
                if (request.resourceType() !== 'document') return route.abort();
                const path = new URL(request.url()).pathname;
                const settings = path !== '/login';
                const body = (path === '/configuracion/smtp' ? pages.smtp : settings ? pages.settings : pages.login)
                    .replace(/<script\b[^>]*\bsrc=[^>]*>[\s\S]*?<\/script>/gi, '')
                    .replace(/<link\b[^>]*>/gi, '');
                return route.fulfill({ contentType: 'text/html; charset=utf-8', body: settings ? body.replace(/<head>/, `<head><style>${css}</style>`) : body });
            });
            await page.goto('http://localhost/login');
            const toggle = page.getByRole('button', { name: 'Modo oscuro' });
            assert.equal(await toggle.getAttribute('aria-pressed'), 'true');
            assert.equal(await page.locator('.login-card').evaluate(el => getComputedStyle(el).backgroundColor), 'rgb(27, 39, 55)');
            await toggle.click();
            assert.equal(await page.locator('.login-card').evaluate(el => getComputedStyle(el).backgroundColor), 'rgb(255, 255, 255)');
            await page.goto('http://localhost/configuracion/apariencia');
            assert.equal(await toggle.getAttribute('aria-pressed'), 'false');
            await toggle.click();
            await page.reload();
            assert.equal(await toggle.getAttribute('aria-pressed'), 'true');
            await page.getByRole('button', { name: 'Guardar apariencia' }).waitFor();
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
            await page.goto('http://localhost/configuracion/smtp');
            assert.equal(await page.getByLabel('Servidor SMTP').inputValue(), 'smtp.qa.test');
            assert.equal(await page.getByLabel('Contraseña SMTP').inputValue(), '');
            await page.getByRole('button', { name: 'Enviar prueba y activar' }).waitFor();
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
            console.log(`PASS ${width}px: tema, persistencia y formulario SMTP sin contraseña visible`);
            await page.close();
        }
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
