const assert = require('node:assert/strict');
const { spawn } = require('node:child_process');
const { randomBytes } = require('node:crypto');
const { mkdirSync, writeFileSync } = require('node:fs');
const path = require('node:path');
const { setTimeout: delay } = require('node:timers/promises');
const { chromium } = require('playwright');

const root = path.resolve(__dirname, '../../../..');
const base = 'http://127.0.0.1:8195';
const images = path.join(root, 'docs/manuales-usuario/guias/02-perfil/imagenes');
const work = path.join(root, 'outputs/manuales-usuario/02-perfil/_trabajo');
const captures = [];
const observations = [];
const errors = [];

async function capture(page, filename, account, description, target = page, clip) {
    await page.evaluate(() => document.fonts.ready);
    await target.screenshot({ path: path.join(images, filename + '.png'), animations: 'disabled', clip });
    captures.push({ archivo: filename + '.png', escenario: account, pantalla: new URL(page.url()).pathname,
        viewport: page.viewportSize(), fecha: process.env.MANUAL_CAPTURE_DATE || new Date().toISOString().slice(0, 10), descripcion: description });
}

async function newPage(browser, width = 1440, height = 1000) {
    const page = await browser.newPage({ viewport: { width, height }, deviceScaleFactor: 1 });
    await page.route('**/*', route => new URL(route.request().url()).origin === base ? route.continue() : route.abort());
    page.on('pageerror', error => errors.push(error.message));
    page.on('response', response => { if (response.status() >= 500) errors.push(`${response.status()} ${response.url()}`); });
    return page;
}

async function login(page, account) {
    await page.goto(base + '/login');
    await page.locator('#email').fill(`${account}@example.test`);
    await page.locator('#password').fill('PracticaPerfil02!');
    await Promise.all([page.waitForURL(base + '/inicio'), page.locator('button[type=submit]').click()]);
}

async function inventory(page, scenario) {
    const entries = await page.evaluate(() => Array.from(document.querySelectorAll('a[href], button, input:not([type=hidden]), select, textarea, [role=button], [role=tab], [role=separator], summary, [contenteditable]'))
        .filter(el => el.checkVisibility() && !el.closest('[aria-hidden="true"]') && (el.checkVisibility({ opacityProperty: true }))
            && el.getBoundingClientRect().right > 0 && el.getBoundingClientRect().left < innerWidth)
        .map(el => ({ tag: el.tagName.toLowerCase(), id: el.id || null,
            label: el.getAttribute('aria-label') || el.getAttribute('title') || el.innerText.trim(),
            href: el.getAttribute('href'), inModule: Boolean(el.closest('main')) })));
    assert.equal(entries.filter(entry => entry.inModule).length, 0, 'Apareció un control propio de Mi Perfil, revisar el inventario.');
    observations.push({ scenario, controls: entries });
}

async function checkProfile(browser) {
    const page = await newPage(browser);
    await login(page, 'consulta');
    const card = page.locator('a.user-card');
    await capture(page, 'G02-C01-tarjeta-de-usuario', 'consulta', 'Tarjeta de usuario en el menú lateral.', card);
    await card.click();
    await page.getByRole('heading', { name: 'Mi Perfil', exact: true }).waitFor();
    const main = page.locator('main');
    for (const value of ['Andrea Demostración', 'consulta@example.test', 'CONSULTA DE DEMOSTRACIÓN', 'ACTIVO', 'demo-consulta',
        'Mina Ejemplo Norte', 'Habilitado', 'En proceso', 'No habilitado', 'Observado', 'Finalizado por desaprobacion', 'Asignación inactiva', 'Por revisar', '17.00', '21/11/2026']) {
        assert.ok((await main.innerText()).includes(value), `Mi Perfil debe mostrar ${value}`);
    }
    const evaluations = main.locator('.card').filter({ hasText: 'Evaluaciones diarias' });
    assert.deepEqual(await evaluations.locator('.text-2xl').allTextContents(), ['2', '17.00', '21/11/2026']);
    await inventory(page, 'escritorio, sin desplegables');
    await capture(page, 'G02-C02-vista-general', 'consulta', 'Vista de Mi Perfil en computadora.');
    const personalData = await main.locator('.card').filter({ hasText: 'Información Personal' }).boundingBox();
    const permissions = await main.locator('.card').filter({ hasText: 'Accesos y Permisos' }).boundingBox();
    await capture(page, 'G02-C03-datos-y-permisos', 'consulta', 'Datos de la cuenta en Información Personal y Accesos y Permisos.', page, {
        x: personalData.x, y: personalData.y, width: personalData.width, height: permissions.y + permissions.height - personalData.y,
    });
    await capture(page, 'G02-C04-minas-y-habilitacion', 'consulta', 'Alcance de la cuenta separado de la habilitación del trabajador.', main.locator('.lg\\:col-span-1'));
    await page.locator('#headerUserMenuToggle').click();
    const options = page.locator('#headerUserMenuDropdown');
    await options.getByRole('menuitem', { name: 'Ver perfil' }).waitFor();
    await inventory(page, 'escritorio, opciones de usuario abiertas');
    await page.waitForFunction(() => document.querySelector('#headerUserMenuToggle').getAttribute('aria-expanded') === 'true');
    await capture(page, 'G02-C05-ver-perfil', 'consulta', 'Enlace Ver perfil y opción Cerrar sesión en el encabezado.', page, { x: 1160, y: 0, width: 280, height: 165 });
    await options.getByRole('menuitem', { name: 'Ver perfil' }).click();
    await page.getByRole('heading', { name: 'Mi Perfil', exact: true }).waitFor();
    for (const toggle of ['#sidebarCollapseToggle', '#menuToggle']) await page.locator(toggle).click();
    await page.locator('#headerNotifToggle').click();
    await page.getByText('No tienes notificaciones.').waitFor();
    await page.waitForFunction(() => document.querySelector('#headerNotifPanel').getAttribute('aria-hidden') === 'false');
    await inventory(page, 'escritorio, bandeja vacía abierta');
    await capture(page, 'G02-C14-bandeja-vacia', 'consulta', 'Bandeja vacía con el botón Cerrar.', page.locator('#headerNotifPanel'));
    await page.locator('#headerNotifClose').click();
    await page.close();
}

async function checkVariants(browser) {
    for (const [account, expected, filename, description] of [
        ['vacio', ['Sin minas asignadas a esta cuenta.', 'Sin habilitaciones registradas.', 'Sin evaluaciones disponibles para tu trabajador.'], 'G02-C06-sin-registros', 'Cuenta con evaluación habilitada, sin registros visibles.'],
        ['general', ['Acceso a todas las minas en los módulos autorizados.', 'Sin habilitaciones registradas.', 'Evaluaciones no disponibles para esta cuenta.'], 'G02-C07-alcance-general', 'Cuenta con alcance general y evaluaciones no disponibles.'],
        ['sin-puntaje', ['Sin puntaje', '19/11/2026'], 'G02-C08-sin-puntaje', 'Resumen que registra fecha y cantidad, aunque carece de un puntaje válido.'],
    ]) {
        const page = await newPage(browser);
        await login(page, account);
        await page.locator('a.user-card').click();
        for (const item of expected) await page.getByText(item, { exact: true }).waitFor();
        const target = account === 'sin-puntaje' ? page.locator('.card').filter({ hasText: 'Evaluaciones diarias' }) : page.locator('main .grid').first();
        await capture(page, filename, account, description, target);
        await page.close();
    }

    const page = await newPage(browser);
    await login(page, 'sin-perfil');
    assert.equal(await page.locator('a.user-card').count(), 0);
    await page.locator('#headerUserMenuToggle').click();
    assert.equal(await page.getByRole('menuitem', { name: 'Ver perfil' }).count(), 0);
    await capture(page, 'G02-C09-sin-opcion', 'sin-perfil', 'Menú de usuario sin la opción Ver perfil.', page, { x: 1160, y: 0, width: 280, height: 165 });
    const blocked = await page.goto(base + '/perfil');
    assert.equal(blocked.status(), 403);
    await capture(page, 'G02-C10-acceso-denegado', 'sin-perfil', 'Mensaje cuando la cuenta carece del permiso de consulta.', page.getByText('No tienes permiso para acceder a este módulo.', { exact: false }).locator('..'));
    await page.close();
}

async function checkMobile(browser) {
    const page = await newPage(browser, 390, 844);
    await login(page, 'consulta');
    await page.locator('#menuToggleBtn').click();
    await inventory(page, 'celular, menú lateral abierto');
    await capture(page, 'G02-C11-menu-celular', 'consulta', 'Más abre el menú lateral con la tarjeta de usuario.');
    await page.locator('a.user-card').click();
    await page.getByRole('heading', { name: 'Mi Perfil', exact: true }).waitFor();
    await inventory(page, 'celular, perfil abierto');
    await capture(page, 'G02-C12-perfil-celular', 'consulta', 'Mi Perfil en celular y controles de navegación.');
    const evaluation = page.locator('.card').filter({ hasText: 'Evaluaciones diarias' });
    await capture(page, 'G02-C13-evaluaciones-celular', 'consulta', 'Evaluaciones diarias después de desplazar la pantalla.', evaluation);
    await page.setViewportSize({ width: 320, height: 820 });
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'Desbordamiento horizontal a 320 px.');
    await page.locator('#headerUserMenuToggle').click();
    await page.getByRole('menuitem', { name: 'Cerrar sesión' }).click();
    await page.waitForURL(base + '/login');
    await page.goto(base + '/perfil');
    await page.waitForURL(base + '/login');
    await page.close();
}

async function run() {
    mkdirSync(images, { recursive: true });
    mkdirSync(work, { recursive: true });
    const php = spawn(process.env.PHP_BINARY || 'php', ['-S', '127.0.0.1:8195', path.join(__dirname, 'router.php')], {
        cwd: root, env: { ...process.env, MANUAL_PROSERGE_KEY: `base64:${randomBytes(32).toString('base64')}` },
    });
    let serverLog = '';
    php.stderr.on('data', data => { serverLog += data; });
    php.on('error', error => errors.push(error.message));
    let browser;
    try {
        for (let attempt = 0; attempt < 75 && !serverLog.includes('started'); attempt++) {
            if (php.exitCode !== null) break;
            await delay(100);
        }
        assert.ok(serverLog.includes('started'), serverLog || errors.join('\n'));
        browser = await chromium.launch({ channel: 'chrome', headless: true });
        await checkProfile(browser);
        await checkVariants(browser);
        await checkMobile(browser);
        assert.deepEqual(errors, []);
        writeFileSync(path.join(images, 'capturas.json'), JSON.stringify(captures, null, 2) + '\n');
        writeFileSync(path.join(work, 'controles-playwright.json'), JSON.stringify(observations, null, 2) + '\n');
        console.log(`${captures.length} capturas. ${observations.length} inventarios de controles. 0 errores JavaScript o HTTP 5xx.`);
    } finally {
        if (browser) await browser.close();
        php.kill();
        writeFileSync(path.join(work, 'servidor.log'), serverLog);
    }
}

run().catch(error => { console.error(error); process.exitCode = 1; });
