const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');
const cases = require('./casos.cjs');

const root = path.resolve(__dirname, '../../../..');
const output = path.join(root, 'outputs/manuales-usuario/integral');
const work = path.join(output, '_trabajo');
const captures = path.join(output, 'capturas');
const site = 'http://manual.proserge.test';
const publicPath = path.join(root, 'public');
const manifest = JSON.parse(fs.readFileSync(path.join(publicPath, 'build/manifest.json'), 'utf8'));
const siteCss = path.join(publicPath, 'build', manifest['resources/css/app.css'].file);
const types = { '.css': 'text/css', '.js': 'application/javascript', '.png': 'image/png', '.svg': 'image/svg+xml', '.ico': 'image/x-icon', '.woff2': 'font/woff2', '.jpg': 'image/jpeg' };
const isolated = {
    ...process.env, APP_ENV: 'testing', APP_DEBUG: 'false', APP_URL: site,
    APP_KEY: 'base64:' + Buffer.alloc(32, 7).toString('base64'),
    APP_CONFIG_CACHE: path.join(work, 'sin-config-cache.php'), APP_ROUTES_CACHE: path.join(work, 'sin-route-cache.php'),
    VIEW_COMPILED_PATH: path.join(work, 'blade'), LOG_CHANNEL: 'null',
    DB_CONNECTION: 'sqlite', DB_DATABASE: 'proserge_app_test', DB_URL: '', DB_HOST: '127.0.0.1', DB_PORT: '1',
    DB_USERNAME: 'manual-no-database', DB_PASSWORD: '', DB_SOCKET: '',
    SESSION_DRIVER: 'array', CACHE_STORE: 'array', MAIL_MAILER: 'array', QUEUE_CONNECTION: 'sync',
};

function render(script, args, pathname, options) {
    if (script.startsWith('testing:')) {
        return fs.readFileSync(path.join(root, 'storage/app/testing', script.slice(8)), 'utf8')
            .replaceAll('http://127.0.0.1:8000', site)
            .replace(/build\/assets\/app-[\w-]+\.css/g, 'build/' + manifest['resources/css/app.css'].file)
            .replace(/build\/assets\/app-[\w-]+\.js/g, 'build/' + manifest['resources/js/app.js'].file);
    }
    const local = script === 'fixture.php';
    const fullpath = path.join(local ? __dirname : path.join(root, 'tests/Browser'), script);
    const config = { cwd: root, env: isolated, encoding: 'utf8', timeout: 15000, maxBuffer: 12 * 1024 * 1024 };
    const output = execFileSync(process.env.PHP_BINARY || 'php', [fullpath, ...args, ...(local ? [site + pathname] : [])], config);
    if (options.payload) return JSON.parse(output);
    const html = options.json ? JSON.parse(output)[options.json] : output;
    if (!/^\s*<!doctype\s+html/i.test(html || '')) {
        const firstLine = html?.split('\n').map(line => line.trim()).find(Boolean);
        throw new Error(`No se renderizó una vista HTML: ${firstLine || 'sin contenido'}`);
    }
    return html;
}

async function fulfill(route, pathname, html) {
    const request = route.request();
    const url = new URL(request.url());
    if (request.method() !== 'GET') return route.abort();
    if (request.isNavigationRequest() && url.hostname === 'manual.proserge.test' && url.pathname === new URL(site + pathname).pathname) {
        return route.fulfill({ status: 200, contentType: 'text/html; charset=utf-8', body: html });
    }
    let resource = url.pathname;
    if (resource === '/proserge-app.css') resource = '/css/proserge-app.css';
    if (/^\/(build\/assets\/|css\/|img\/|favicon\.ico$)/.test(resource)) {
        const target = path.resolve(publicPath, '.' + resource);
        if (target.startsWith(publicPath + path.sep) && fs.existsSync(target) && fs.statSync(target).isFile()) {
            return route.fulfill({ status: 200, contentType: types[path.extname(target)] || 'application/octet-stream', path: target });
        }
    }
    return route.abort();
}

async function auditControls(page, scope, contexts) {
    return page.evaluate(({ scope, contexts }) => {
        const root = document.querySelector(scope) || document.body;
        const selectors = 'a[href], button, input:not([type=hidden]), select, textarea, [role=button], [role=tab], summary, [tabindex="0"], [onclick], [contenteditable=true]';
        const text = value => (value || '').replace(/\s+/g, ' ').trim().slice(0, 160);
        const visible = el => el.checkVisibility({ checkOpacity: true, checkVisibilityCSS: true }) && !el.closest('[aria-hidden=true], [inert]');
        const all = [...new Set([root, ...contexts.flatMap(selector => [...document.querySelectorAll(selector)])].flatMap(host => [...host.querySelectorAll(selectors)]))];
        return all.filter(visible).map(el => {
            const hints = ['aria-label', 'title', 'placeholder', 'name', 'id'].map(name => el.getAttribute(name));
            const control = text(hints[0] || hints[1] || (el.matches('input,select,textarea') ? [...(el.labels || [])].map(x => x.innerText).join(' ') : el.innerText) || hints[2] || hints[3] || hints[4] || el.getAttribute('value'));
            const section = el.closest('dialog, details, form, section, article');
            const group = text(section?.querySelector('h1,h2,h3,h4,legend,summary,[data-dialog-title]')?.innerText || section?.id);
            const form = el.form;
            const isSubmit = Boolean(form && el.type === 'submit');
            const href = el.getAttribute('href') || (isSubmit ? el.getAttribute('formaction') || form.getAttribute('action') || location.pathname : '');
            const method = el.matches('a[href]') ? 'GET' : isSubmit ? (form.querySelector('[name="_method"]')?.value || el.getAttribute('formmethod') || form.method).toUpperCase() : '';
            let target = href;
            if (/^https?:/.test(href)) { const url = new URL(href); target = url.pathname; }
            const options = el.matches('select') ? [...el.options].map(option => text(option.text)).filter(Boolean).slice(0, 12).join(' | ') : '';
            return { control, element: el.getAttribute('role') || el.tagName.toLowerCase(), group, target, method,
                state: el.matches(':disabled, [aria-disabled=true]') ? 'Deshabilitado' : 'Visible', options };
        });
    }, { scope, contexts });
}

async function take(page, filename, selector, delta = 0) {
    await page.evaluate(() => document.fonts.ready);
    const box = await page.locator(selector).first().boundingBox().catch(() => null);
    const viewport = page.viewportSize();
    if (!box) return page.screenshot({ path: filename, animations: 'disabled' });
    const x = Math.max(0, Math.floor(box.x));
    const y = Math.max(0, Math.floor(box.y + delta));
    const w = Math.min(viewport.width - x, Math.ceil(box.width));
    const h = Math.min(viewport.height - y, Math.ceil(box.height));
    if (w < 150 || h < 70) return page.screenshot({ path: filename, animations: 'disabled' });
    return page.screenshot({ path: filename, animations: 'disabled', clip: { x, y, width: w, height: h } });
}

async function readNavigation(page, kind) {
    if (kind === 'menu') {
        return page.locator('#sidebar a.nav-item:visible').evaluateAll(links => links.map(link => ({
            group: link.closest('.nav-group').querySelector('.nav-group-title').textContent.trim(),
            label: link.querySelector('.nav-label').textContent.trim(),
            target: new URL(link.href).pathname,
        })));
    }
    return page.locator('[data-logistics-tab-link]:visible').evaluateAll(links => links.map(link => ({
        key: link.dataset.logisticsTabLink,
        label: link.textContent.trim(),
        selected: link.getAttribute('aria-selected') === 'true',
    })));
}

async function capture(browser, entry, html, width) {
    const [chapter, key, desc, script, args, pathname, options = {}] = entry;
    const file = (id) => `${chapter}-${key}-${width}${id ? '-' + id.replaceAll(' ', '-') : ''}.png`;
    const viewport = { width, height: width < 600 ? 844 : 940 };
    const scope = options.body || 'main';
    const page = await browser.newPage({ viewport, deviceScaleFactor: 1 });
    const errors = [];
    try {
        page.on('pageerror', error => errors.push(error.message));
        await page.route('**/*', route => fulfill(route, pathname, html));
        const response = await page.goto(site + pathname, { waitUntil: 'domcontentloaded', timeout: 12000 });
        if (response.status() !== 200) throw new Error('El HTML del escenario no se cargó');
        if (options.partial) await page.addStyleTag({ path: siteCss });
        for (const script of options.scripts || []) await page.addScriptTag({ path: path.join(root, 'resources/js/modules', script) });
        await page.evaluate(() => document.fonts.ready);
        const body = await page.locator(scope).first().count() ? scope : 'body';
        if (!(await page.locator(body).first().innerText()).trim()) throw new Error('La vista resultó vacía');
        for (const [selector, expected] of Object.entries(options.checks || {})) {
            const actual = Boolean(await page.locator(selector).first().isVisible());
            if (actual !== expected) throw new Error(`Control ${selector}: visibilidad ${actual}, se esperaba ${expected}`);
        }
        const documentName = `${chapter}-${key}`;
        const base = { chapter, screen: documentName, description: desc, path: pathname, viewport,
            source: [script, ...args], mode: script.startsWith('testing:') ? 'HTML de prueba existente' : 'Vista local con datos ficticios' };
        const getRow = async (selector, state, caption, id, hiddenControls = []) => {
            const filename = file(id);
            await take(page, path.join(captures, filename), selector);
            const controls = await auditControls(page, body, hiddenControls);
            const navigation = options.navigation ? await readNavigation(page, options.navigation) : undefined;
            return { ...base, filename, description: caption, state, controls, navigation, errors: [...errors] };
        };
        if (options.scrollTo) await page.locator(options.scrollTo).first().scrollIntoViewIfNeeded({ timeout: 3000 });
        const rows = [await getRow(body, options.scrollTo ? 'Sección enfocada' : 'Vista inicial', desc, '', ['#headerUserMenuDropdown'])];
        for (const variant of options.variants || []) {
            const container = variant.within ? page.locator(variant.within).first() : page;
            const trigger = container.locator(variant.selector).filter({ visible: true }).first();
            if (!(await trigger.count())) {
                rows[0].variantError = `No se mostró el control ${variant.selector}`;
                continue;
            }
            try {
                await trigger.click({ timeout: 3000 });
                if (variant.focus) {
                    await page.locator(variant.focus).first().waitFor({ state: 'visible', timeout: 3000 });
                    if (variant.scroll) await page.locator(variant.focus).first().scrollIntoViewIfNeeded({ timeout: 3000 });
                }
                const modal = 'dialog[open], [role=dialog]:visible';
                const selector = variant.focus || (await page.locator(modal).count() ? modal : body);
                const caption = variant.caption || `${desc} · ${variant.name}`;
                rows.push(await getRow(selector, `Interacción ${variant.name}`, caption, variant.name, ['dialog[open]', '[role=dialog]', ...(variant.focus ? [variant.focus] : [])]));
            } catch (error) {
                rows[0].variantError = String(error.message).split('\n')[0];
            }
        }
        return rows;
    } finally {
        await page.close();
    }
}

async function main() {
    fs.mkdirSync(captures, { recursive: true });
    fs.mkdirSync(path.join(work, 'blade'), { recursive: true });
    const filter = process.argv[2] ? new RegExp(process.argv[2]) : null;
    const prior = path.join(work, 'capturas-playwright.json');
    const oldRows = filter && fs.existsSync(prior) ? JSON.parse(fs.readFileSync(prior, 'utf8')) : { screenshots: [], failures: [] };
    const selection = cases.filter(([chapter, key]) => !filter || filter.test(`${chapter}-${key}`));
    const selectedKeys = new Set(selection.map(([c, k]) => `${c}-${k}`));
    const screenshots = oldRows.screenshots.filter(row => !selectedKeys.has(row.screen));
    const failures = oldRows.failures.filter(row => !selectedKeys.has(row.screen));
    const browser = await chromium.launch({ channel: 'chrome', headless: true });
    try {
        for (const item of selection) {
            const [chapter, key, desc, script, args, pathname, options = {}] = item;
            try {
                const html = render(script, args, pathname, options);
                const viewports = options.onlyMobile ? [390] : options.mobile ? [1440, 390] : [1440];
                for (const width of viewports) {
                    const rows = await capture(browser, item, html, width);
                    screenshots.push(...rows);
                    console.log(`${chapter}-${key} ${width}: ${rows.length} captura(s), ${rows[0].controls.length} controles observados`);
                }
            } catch (error) {
                const reason = String(error.stderr || error.message).split('\n').map(line => line.trim()).find(Boolean)?.slice(0, 350);
                failures.push({ chapter, screen: `${chapter}-${key}`, description: desc, source: [script, ...args], reason });
                console.log(`PENDIENTE ${chapter}-${key}: ${reason}`);
            }
        }
    } finally {
        await browser.close();
        fs.writeFileSync(prior, JSON.stringify({ screenshots, failures }, null, 2) + '\n');
    }
    console.log(`${screenshots.length} capturas nuevas registradas y ${failures.length} escenarios por resolver.`);
}

module.exports = { render, fulfill, site, siteCss, root };

if (require.main === module) {
    main().catch(error => { console.error(error); process.exitCode = 1; });
}
