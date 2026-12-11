'use strict';

const { chromium } = require('playwright');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const assert = require('node:assert/strict');

(async () => {
    const html = execFileSync('php', ['tests/Browser/render-rq-plan-performance.php'], { encoding: 'utf8', maxBuffer: 8 * 1024 * 1024 });
    const manifest = JSON.parse(fs.readFileSync('public/build/manifest.json', 'utf8'));
    const css = fs.readFileSync('public/proserge-app.css', 'utf8') + '\n' + fs.readFileSync('public/build/' + manifest['resources/css/app.css'].file, 'utf8');
    const browser = await chromium.launch({ channel: 'chrome', headless: true });
    try {
        for (const width of [1440, 390]) {
            const page = await browser.newPage({ viewport: { width, height: 1000 } });
            const errors = [];
            page.on('pageerror', error => errors.push(error.message));
            await page.setContent(html);
            await page.addStyleTag({ content: css });
            await page.waitForFunction(() => window.rqMinaPlanEditors?.performanceEditor);
            await page.evaluate(() => {
                const body = document.querySelector('[data-plan-body]');
                const original = body.querySelectorAll.bind(body);
                window.planTraversals = 0;
                body.querySelectorAll = function (selector) {
                    if (selector === '.rq-plan-group') window.planTraversals++;
                    return original(selector);
                };
            });
            const traversals = () => page.evaluate(() => window.planTraversals);
            const root = page.locator('#performanceEditor');
            const group = root.locator('.rq-plan-group').first();
            const activity = group.locator('.rq-plan-activity').first();
            const name = group.locator('[name$="[nombre]"]');
            await name.click();
            await name.fill('Nombre pendiente');
            await name.evaluate(el => { window.originalNameField = el; });
            assert.equal(await name.evaluate(el => el === document.activeElement), true);
            await activity.locator('[data-toggle-activity]').click();
            assert.equal(await activity.locator('[data-toggle-activity]').getAttribute('aria-expanded'), 'false');
            await activity.locator('[data-toggle-activity]').click();
            await group.locator('[data-toggle-group]').click();
            assert.equal(await group.locator('[data-toggle-group]').getAttribute('aria-expanded'), 'false');
            await group.locator('[data-toggle-group]').click();
            await root.locator('[data-toggle-plan-body]').click();
            await root.locator('[data-toggle-plan-body]').click();
            assert.equal(await name.inputValue(), 'Nombre pendiente');
            assert.equal(await name.evaluate(el => el === window.originalNameField), true, 'Collapsing must preserve the input node.');
            assert.equal(await traversals(), 0, 'Input and collapse clicks must not traverse the entire plan.');

            await activity.locator('[name$="[tipo_trabajo]"]').selectOption('OT');
            await activity.locator('[name$="[ot_obligatorio]"]').fill('OT pendiente');
            await activity.locator('[name$="[turno_a]"]').first().fill('7');
            const secondGroup = root.locator('.rq-plan-group').nth(1);
            await secondGroup.locator('[data-toggle-group]').click();
            await group.locator('[data-add-activity]').click();
            assert.equal(await traversals(), 1);
            assert.equal(await secondGroup.locator('[data-toggle-group]').getAttribute('aria-expanded'), 'false', 'A structural redraw must retain collapsed groups.');
            assert.equal(await group.locator('.rq-plan-activity').count(), 5);
            assert.equal(await name.inputValue(), 'Nombre pendiente');
            assert.equal(await activity.locator('[name$="[ot_obligatorio]"]').inputValue(), 'OT pendiente');
            await group.locator('.rq-plan-activity').last().locator('[data-remove-activity]').click();
            assert.equal(await traversals(), 2);
            await group.locator('[data-add-transport]').click();
            assert.equal(await traversals(), 3);
            await group.locator('[data-remove-transport]').last().click();
            assert.equal(await traversals(), 4);
            await root.locator('[data-add-plan-group]').click();
            assert.equal(await traversals(), 5);
            await root.locator('.rq-plan-group').last().locator('[data-remove-group]').click();
            assert.equal(await traversals(), 6);
            page.once('dialog', dialog => dialog.accept());
            await group.locator('[data-remove-transport]').first().click();
            assert.equal(await traversals(), 6, 'An attended transport must remain protected without collecting the plan.');
            assert.equal(await group.locator('.rq-plan-transport-row').count(), 1);
            await name.fill('Nombre al guardar');
            const plan = await page.evaluate(() => window.rqMinaPlanEditors.performanceEditor.getPlan());
            assert.equal(await traversals(), 7, 'Saving must collect the current DOM once.');
            assert.equal(plan.length, 8);
            assert.equal(plan[0].nombre, 'Nombre al guardar');
            assert.equal(plan[0].actividades.length, 4);
            assert.equal(plan[0].actividades[0].ot_obligatorio, 'OT pendiente');
            assert.equal(plan[0].actividades[0].turnos[0].turno_a, '7');
            assert.equal(plan[0].transportes[0].placas_asignadas, 'DEMO-01');
            assert.equal(plan[0].transportes[0].atencion, 'ASIGNADO');
            assert.equal(await name.evaluate(el => el === document.activeElement), true, 'Collecting the plan must keep the active field.');
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true, 'The editor must fit the viewport.');
            assert.deepEqual(errors, []);
            fs.mkdirSync('outputs/rq-plan-performance', { recursive: true });
            await page.screenshot({ path: `outputs/rq-plan-performance/editor-${width}.png` });
            console.log(JSON.stringify({ width, groups: 8, activities: 32, calendarDays: 14, nonStructuralTraversals: 0, structuralTraversals: 6, saveTraversals: 1 }));
            await page.close();
        }
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
