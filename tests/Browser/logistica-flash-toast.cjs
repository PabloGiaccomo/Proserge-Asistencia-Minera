const { chromium } = require('playwright');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

(async () => {
    const fixtures = Object.fromEntries(['embedded', 'standalone'].map(mode => [mode,
        execFileSync('php', ['tests/Browser/render-logistica-toast.php', mode], { encoding: 'utf8', maxBuffer: 8 * 1024 * 1024 }),
    ]));
    const browser = await chromium.launch({ channel: 'chrome', headless: true });
    try {
        for (const width of [320, 390, 1440]) {
            const page = await browser.newPage({ viewport: { width, height: 900 } });
            const errors = [];
            page.on('pageerror', error => errors.push(error.message));
            await page.route('**/*', route => {
                const url = new URL(route.request().url());
                if (url.pathname.startsWith('/build/')) {
                    const file = path.join('public', url.pathname);
                    return route.fulfill({ contentType: file.endsWith('.css') ? 'text/css' : 'application/javascript', body: fs.readFileSync(file) });
                }
                if (route.request().resourceType() === 'document') {
                    return route.fulfill({ contentType: 'text/html; charset=utf-8', body: fixtures[url.pathname === '/epps' ? 'standalone' : 'embedded'] });
                }
                return route.fulfill({ contentType: 'application/json', body: '{}' });
            });
            for (const url of ['/logistica?tab=entregas', '/epps']) {
                await page.goto('http://synthetic.local' + url);
                const toast = page.locator('[data-flash-toast]');
                await toast.waitFor();
                assert.equal(await toast.count(), 1, 'The message must appear exactly once');
                assert.equal(await toast.evaluate(el => getComputedStyle(el).position), 'fixed');
                const bounds = await toast.boundingBox();
                assert.ok(bounds.x >= 0 && bounds.x + bounds.width <= width + 1);
                const nav = await page.locator('.mobile-bottom-nav').boundingBox();
                if (width < 1024 && nav) assert.ok(bounds.y + bounds.height <= nav.y, 'Toast must stay above mobile navigation');
                const panel = page.locator('[data-epp-filter-panel]');
                const before = await panel.boundingBox();
                await page.getByRole('button', { name: 'Cerrar aviso' }).click();
                assert.equal(await toast.count(), 0);
                const after = await panel.boundingBox();
                assert.equal(after.y, before.y, 'Dismissing the toast must not move the form');
            }
            await page.goto('http://synthetic.local/logistica?tab=entregas');
            await page.mouse.move(0, 0);
            const toast = page.locator('[data-flash-toast]');
            await page.screenshot({ path: `.codex-tmp/logistica-toast-${width}.png`, fullPage: false });
            await toast.waitFor({ state: 'detached', timeout: 9000 });
            assert.deepEqual(errors, []);
            console.log(`PASS ${width}px: one floating toast, manual close, automatic dismissal and no form movement.`);
            await page.close();
        }
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
