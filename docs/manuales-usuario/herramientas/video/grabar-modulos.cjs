const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { chromium } = require('playwright');
const { render, fulfill, site, siteCss, root } = require('../integral/capturar.cjs');
const { montage } = require('./montar.cjs');
const cases = require('../integral/casos.cjs');
const explanations = Object.assign({}, ...['rrhh', 'operaciones', 'logistica'].map(part => require('./explicaciones-' + part + '.json')));

const out = path.join(root, 'outputs/manuales-usuario/videos');
const headings = [
    'Navegación y controles básicos', 'Inicio y tableros', 'Mi Perfil', 'Personal', 'Ingresos y fichas de RR. HH.',
    'Ficha del trabajador', 'Documentos de Personal', 'Contratos y vencimientos', 'Habilitación minera', 'Citas, cursos y EMO',
    'Bienestar', 'RQ Mina', 'RQ Proserge', 'Man Power', 'Mi Asistencia', 'Asistencias', 'Faltas', 'Evaluaciones',
    'Logística', 'EPP, operación diaria', 'EPP, inventario', 'Transporte operativo', 'Herramientas por parada',
    'Catálogos', 'Usuarios', 'Roles y permisos', 'Notificaciones',
    'Arquitectura y reglas', 'API e integraciones', 'Instalación y soporte',
];
const profile = ['02', 'perfil', 'Datos de cuenta, alcance y evaluaciones', 'fixture.php', ['perfil'], '/perfil', { mobile: true }];
const allCases = [...cases, profile];
const cached = new Map();
const controlsSelector = 'a[href],button,input:not([type=hidden]),select,textarea,summary,[role=button],[role=tab]';

function html(entry) {
    if (!cached.has(entry)) {
        const [, , , script, args, pathname, options = {}] = entry;
        cached.set(entry, render(script, args, pathname, options));
    }
    return cached.get(entry);
}

async function pageFor(browser, width, entry) {
    const page = await browser.newPage({ viewport: { width, height: width < 600 ? 820 : 800 },
        reducedMotion: 'reduce', deviceScaleFactor: 1 });
    let primary = entry;
    try {
        await page.route('**/*', route => {
            const url = new URL(route.request().url());
            if (url.origin !== site) return route.abort();
            const target = url.pathname + url.search;
            if (route.request().isNavigationRequest() && target !== primary[5]) {
                const other = allCases.find(item => item[5] === target) || allCases.find(item => item[5] === url.pathname);
                if (other) return fulfill(route, other[5], html(other));
            }
            return fulfill(route, primary[5], html(primary));
        });
        return {
            page,
            go: async item => {
                primary = item;
                const options = item[6] || {};
                const response = await page.goto(site + item[5], { waitUntil: 'domcontentloaded', timeout: 21000 });
                assert.equal(response?.status(), 200, item[5]);
                if (options.partial) await page.addStyleTag({ path: siteCss });
                for (const script of options.scripts || []) {
                    await page.addScriptTag({ path: path.join(root, 'resources/js/modules', script) });
                }
                await page.evaluate(() => document.fonts.ready);
                if (options.scrollTo) await page.locator(options.scrollTo).first().scrollIntoViewIfNeeded();
                for (const [selector, expected] of Object.entries(options.checks || {})) {
                    assert.equal(await page.locator(selector).first().isVisible(), expected, selector);
                }
            },
        };
    } catch (error) {
        await page.close();
        throw error;
    }
}

async function frame(page, heading, caption, duration, points = []) {
    if (points.length) {
        await page.evaluate(points => {
            for (const [index, box] of points.entries()) {
                const marker = document.createElement('div');
                marker.dataset.videoPointer = 'true';
                marker.style.cssText = 'position:fixed;z-index:2147483647;pointer-events:none;box-sizing:border-box;border:2px solid #009cad;border-radius:7px;background:#4cc9f026;box-shadow:0 0 0 2px white';
                for (const [property, value] of Object.entries({ left: box.x, top: box.y, width: box.width, height: box.height })) {
                    marker.style[property] = value + 'px';
                }
                if (points.length > 1) {
                    const number = document.createElement('span');
                    number.style.cssText = 'position:absolute;left:0;top:0;background:#005b71;color:white;border-radius:0 0 5px 0;font:bold 12px Arial;padding:2px 4px;transform:translate(-65%,-55%)';
                    number.textContent = String(index + 1);
                    marker.append(number);
                }
                document.documentElement.append(marker);
            }
        }, points);
    }
    try {
        return { heading, caption, duration, image: await page.screenshot({ type: 'jpeg', quality: 87, animations: 'disabled' }) };
    } finally {
        if (points.length) await page.evaluate(() => document.querySelectorAll('[data-video-pointer]').forEach(node => node.remove()));
    }
}

async function findControls(page, scope) {
    return page.locator(scope).first().locator(controlsSelector).evaluateAll(list => {
        const seen = new Set();
        return list.flatMap((node, index) => {
            if (!node.checkVisibility({ checkOpacity: true, checkVisibilityCSS: true }) || node.closest('[aria-hidden=true], [inert]')) return [];
            const clean = value => (value || '').replace(/\s+/g, ' ').trim();
            const label = clean(node.getAttribute('aria-label') || node.title
                || [...(node.labels || [])].map(el => el.innerText).join(' ')
                || (node.matches('input,select,textarea') ? node.parentElement.querySelector(':scope > label')?.innerText : '')
                || node.innerText || node.placeholder || node.name || node.id);
            if (!label) return [{ index, label: '', kind: node.localName }];
            const isLink = node.localName === 'a';
            const url = isLink ? node.getAttribute('href') : node.form?.getAttribute('action') || '';
            const tag = node.localName;
            const kind = tag === 'input' ? node.type : tag;
            const disabled = node.matches(':disabled,[aria-disabled=true]');
            const readonly = node.matches('input[readonly],textarea[readonly]');
            const action = isLink ? 'Enlace' : ['select', 'textarea', 'text', 'search', 'date', 'file', 'number', 'checkbox', 'radio', 'email'].includes(kind) ? 'Campo' : 'Botón';
            const group = node.closest('dialog,[role=dialog],details,section,article,form');
            const section = clean(group?.querySelector('h1,h2,h3,h4,legend,summary')?.innerText || group?.id || '');
            const key = JSON.stringify([label, kind, url, disabled, section]);
            if (seen.has(key)) return [];
            seen.add(key);
            return [{ index, label: label.slice(0, 88), kind, action, disabled, readonly, section }];
        });
    });
}

function inFrame(box, view) {
    return box && box.x >= 0 && box.y >= 0 && box.x + box.width <= view.width && box.y + box.height <= view.height;
}

async function showControls(page, scope, scene, scenes, rows) {
    if (!await page.locator(scope).count()) return;
    const marks = await findControls(page, scope);
    const controls = page.locator(scope).first().locator(controlsSelector);
    const queue = marks.filter(mark => mark.label);
    for (const missing of marks.filter(mark => !mark.label)) rows.push({ scene, control: missing.kind, state: 'Etiqueta por identificar' });
    const view = page.viewportSize();
    while (queue.length) {
        const first = queue.shift();
        const current = controls.nth(first.index);
        const point = await current.evaluate(el => {
            el.scrollIntoView({ block: 'center', inline: 'center', behavior: 'instant' });
            const box = el.getBoundingClientRect();
            return { x: box.x, y: box.y, width: box.width, height: box.height };
        }, null, { timeout: 2000 }).catch(() => null);
        if (!inFrame(point, view)) {
            rows.push({ scene, control: first.label, state: 'Fuera del encuadre' });
            continue;
        }
        const group = [{ mark: first, point }];
        while (queue.length && group.length < 4) {
            const next = queue[0];
            const box = await controls.nth(next.index).boundingBox({ timeout: 1500 }).catch(() => null);
            if (!inFrame(box, view) || Math.abs(box.y - point.y) > 250) break;
            queue.shift();
            group.push({ mark: next, point: box });
        }
        const label = group.map(({ mark }, index) => (group.length > 1 ? (index + 1) + '. ' : '')
            + mark.label + (mark.disabled ? ' (deshabilitado)' : mark.readonly ? ' (solo lectura)' : '')).join('   ·   ');
        const position = scenes.length;
        scenes.push(await frame(page, scene, label, group.length === 1 ? 3000 : 4600, group.map(item => item.point)));
        for (const { mark } of group) rows.push({ scene, control: mark.label, state: 'Ubicado en pantalla', position });
    }
}

async function showAction(page, selector, heading, before, after, confirm, scenes, rows) {
    const control = page.locator(selector).filter({ visible: true }).first();
    await control.scrollIntoViewIfNeeded({ timeout: 3000 });
    const box = await control.boundingBox();
    assert.ok(box, selector);
    const label = await control.evaluate(el => (el.getAttribute('aria-label') || el.title || el.innerText || el.id).trim());
    scenes.push(await frame(page, heading, before, 2600, [box]));
    await control.click({ timeout: 3000 });
    if (confirm) await confirm();
    const position = scenes.length;
    scenes.push(await frame(page, heading, after, 4700));
    rows.push({ scene: heading, control: label || selector, state: 'Interacción demostrada', position });
}

async function recordCase(browser, entry, scenes, rows, failures) {
    const [chapter, key, title, , , , options = {}] = entry;
    const widths = options.onlyMobile ? [390] : options.mobile ? [1440, 390] : [1440];
    for (const width of widths) {
        const session = await pageFor(browser, width, entry);
        const { page } = session;
        const heading = title + (width < 600 ? ' · Celular' : '');
        try {
            await session.go(entry);
            const caption = explanations[chapter + '-' + key] ||
                (chapter === '01' ? 'Revisa los filtros activos y lee los indicadores con su unidad y periodo. Usa Volver a Inicio para regresar cuando aparezca.' :
                    'Comprueba el título de la pantalla, los datos de la cuenta y la información visible para su rol de demostración.');
            scenes.push(await frame(page, heading, caption, 6500));
            const scope = options.body || (await page.locator('main').count() ? 'main' : 'body');
            await showControls(page, scope, heading, scenes, rows);
            for (const variant of options.variants || []) {
                const actionTitle = variant.caption || heading + ' · ' + variant.name;
                try {
                    const selector = variant.within ? variant.within + ' >> ' + variant.selector : variant.selector;
                    await showAction(page, selector, actionTitle,
                        'Ubica el control resaltado. El siguiente plano muestra lo que abre en esta pantalla.',
                        variant.caption || 'Revisa la sección que se abrió y los controles que quedan disponibles.',
                        async () => {
                            if (variant.focus) await page.locator(variant.focus).first().waitFor({ state: 'visible', timeout: 3000 });
                            if (variant.scroll) await page.locator(variant.focus).first().scrollIntoViewIfNeeded();
                            await page.waitForTimeout(260);
                        }, scenes, rows);
                    const focus = variant.focus && await page.locator(variant.focus).count() ? variant.focus : scope;
                    await showControls(page, focus, actionTitle, scenes, rows);
                } catch (error) {
                    failures.push({ case: chapter + '-' + key, control: variant.name, reason: String(error.message).split('\n')[0] });
                }
            }
        } catch (error) {
            failures.push({ case: chapter + '-' + key, reason: String(error.message).split('\n')[0] });
        } finally {
            await page.close();
        }
    }
}

const casesFor = chapter => allCases.filter(item => item[0] === chapter);
const byKey = key => allCases.find(item => item[1] === key);
const titleVisible = (page, selector) => page.locator(selector).first().waitFor({ state: 'visible', timeout: 6500 });

async function recordNavigation(browser, scenes, rows) {
    const home = byKey('inicio');
    const desktop = await pageFor(browser, 1440, home);
    try {
        const { page } = desktop;
        await desktop.go(home);
        await showAction(page, '#sidebarCollapseToggle', 'Plegar el menú lateral', 'Pulsa la flecha para ganar espacio.',
            'El contenido ocupa el espacio que dejó el menú lateral.', () => titleVisible(page, '.app-layout.sidebar-hidden'), scenes, rows);
        await showAction(page, '#menuToggle', 'Volver a abrir el menú', 'Pulsa el botón de tres líneas del encabezado.',
            'El menú vuelve a mostrar las secciones de tu cuenta.', async () => {
                await page.locator('.app-layout.sidebar-hidden').waitFor({ state: 'detached' });
            }, scenes, rows);
        await page.route('**/personal**', async route => {
            const request = route.request();
            const url = new URL(request.url());
            if (url.origin !== site || url.pathname !== '/personal' || request.method() !== 'GET') return route.fallback();
            const lookup = url.pathname + url.search;
            try {
                if (request.isNavigationRequest()) {
                    const body = render('fixture.php', ['personal-video'], lookup, {});
                    return route.fulfill({ contentType: 'text/html; charset=utf-8', body });
                }
                const result = render('fixture.php', ['personal-video-resultados'], lookup, { payload: true });
                return route.fulfill({ json: result });
            } catch (error) {
                console.error('Escenario de búsqueda: ' + error.message);
                return route.abort();
            }
        });
        await page.addInitScript(() => { window.personalSkipBootLoading = true; });
        await showAction(page, '#sidebar a[href$="/personal"]', 'Entrar al módulo desde el menú',
            'En el menú pulsa Personal.', 'Comprueba el título de Personal antes de buscar a un trabajador.',
            () => page.waitForURL('**/personal'), scenes, rows);
        await showAction(page, '#accionesBtn', 'Abrir el menú de acciones',
            'Pulsa Acciones para ver los accesos a otras tareas del módulo.', 'El menú muestra las acciones habilitadas. Puedes pulsar Acciones de nuevo para cerrarlo.',
            () => titleVisible(page, '#accionesMenu'), scenes, rows);
        await page.locator('#accionesBtn').click();
        const search = page.locator('#personal-search');
        const countIs = number => page.waitForFunction(count => document.querySelector('#personalCount')?.textContent.trim() === count + ' trabajadores',
            number, { timeout: 6500 });
        await search.fill('00000001');
        await countIs(1);
        scenes.push(await frame(page, 'Buscar por documento', 'Escribe el DNI de demostración. El contador cambia a un trabajador y la tabla muestra esa coincidencia.', 5400, [await search.boundingBox()]));
        rows.push({ scene: 'Buscar por documento', control: 'Buscar por nombre o documento', state: 'Interacción demostrada', position: scenes.length - 1 });
        await search.clear();
        await countIs(26);
        scenes.push(await frame(page, 'Limpiar la búsqueda', 'Borra el texto del buscador. El contador vuelve a mostrar los 26 trabajadores ficticios.', 5400, [await search.boundingBox()]));
        rows.push({ scene: 'Limpiar la búsqueda', control: 'Campo de búsqueda', state: 'Interacción demostrada', position: scenes.length - 1 });
        await showAction(page, '#personalPagination button[data-page="2"]', 'Abrir la segunda página',
            'Usa el número 2 en el pie del listado.', 'El indicador muestra la fila 26. La búsqueda permanece en la misma pantalla.',
            () => page.waitForFunction(() => document.querySelector('#personalPaginationInfo')?.textContent.includes('26-26')), scenes, rows);
    } finally {
        await desktop.page.close();
    }
    const mobile = await pageFor(browser, 390, home);
    try {
        const { page } = mobile;
        await mobile.go(home);
        await showAction(page, '#menuToggleBtn', 'Abrir Más en el celular', 'Toca Más en la barra de abajo.',
            'El lateral muestra los módulos permitidos para tu cuenta.', () => titleVisible(page, '#sidebar.open'), scenes, rows);
        const overlay = page.locator('#sidebarOverlay.visible');
        assert.ok(await overlay.isVisible());
        await page.mouse.click(371, 302);
        await page.locator('#sidebar.open').waitFor({ state: 'detached' });
        scenes.push(await frame(page, 'Cerrar el menú en el celular', 'Toca la zona oscura fuera del menú para cerrarlo. Sigues en la misma pantalla.', 5300));
        rows.push({ scene: 'Cerrar el menú en el celular', control: 'Zona fuera del menú', state: 'Interacción demostrada', position: scenes.length - 1 });
    } finally {
        await mobile.page.close();
    }
}

async function openProfile(browser, scenes, rows) {
    const entry = byKey('inicio');
    const { page, go } = await pageFor(browser, 1440, entry);
    try {
        await go(entry);
        await showAction(page, '#headerUserMenuToggle', 'Abrir las opciones de usuario', 'Pulsa tus iniciales en el encabezado.',
            'Se abre el menú de tu cuenta. Elige Ver perfil.', () => titleVisible(page, '#headerUserMenuDropdown'), scenes, rows);
        await showAction(page, '#headerUserMenuDropdown a[href$="/perfil"]', 'Consultar Mi Perfil', 'Pulsa Ver perfil.',
            'Confirma que aparezca Mi Perfil. Comprueba el nombre y el alcance por mina de tu cuenta.',
            () => page.waitForURL('**/perfil'), scenes, rows);
        await go(entry);
        await showAction(page, '#sidebar a.user-card', 'Entrar desde la tarjeta de usuario',
            'Usa la tarjeta con tu nombre en la parte superior del menú lateral.', 'La tarjeta también abre Mi Perfil.',
            () => page.waitForURL('**/perfil'), scenes, rows);
    } finally {
        await page.close();
    }
}

async function openDashboard(browser, scenes, rows) {
    const entry = byKey('inicio');
    const { page, go } = await pageFor(browser, 1440, entry);
    try {
        await go(entry);
        await showAction(page, '.home-dashboard-card[href$="/logistica"]', 'Abrir un tablero desde Inicio',
            'Busca la tarjeta de Logística. Pulsa Abrir dashboard.',
            'Comprueba que estés en el tablero de Logística y revisa los filtros antes de leer la cobertura.',
            () => page.waitForURL('**/inicio/dashboards/logistica'), scenes, rows);
        await showAction(page, '.dashboard-return a', 'Volver a Inicio',
            'Usa el enlace Volver a Inicio encima del tablero.',
            'Regresas a tus tarjetas. Puedes elegir otra sin cerrar sesión.',
            () => page.waitForURL('**/inicio'), scenes, rows);
    } finally {
        await page.close();
    }
}

async function recordTechnical(browser, chapter, scenes) {
    const page = await browser.newPage({ viewport: { width: 1360, height: 735 } });
    const show = async (heading, body, caption) => {
        await page.setContent('<style>body{background:#e9f1f7;font:24px Arial;color:#142f46;padding:55px;margin:0}'
            + 'h1{font-size:42px;margin:0 0 35px}small{display:block;color:#075e79;margin-bottom:15px}'
            + 'pre{background:#10233b;color:#e0f3fa;border-radius:12px;padding:28px;font:21px/1.6 Consolas,monospace;white-space:pre-wrap;overflow-wrap:anywhere}</style>'
            + '<small>PROSERGE · REFERENCIA PARA SOPORTE</small><h1></h1><pre></pre>');
        await page.locator('h1').evaluate((node, value) => { node.textContent = value; }, heading);
        await page.locator('pre').evaluate((node, value) => { node.textContent = value; }, body);
        scenes.push(await frame(page, heading, caption, 9000));
    };
    try {
        if (chapter === '27') {
            const routes = await fs.readFile(path.join(root, 'routes/web.php'), 'utf8');
            const route = routes.split('\n').find(line => line.includes('LogisticaPageController::class') && line.includes("'index'"));
            assert.ok(route, 'No se encontró la ruta de Logística.');
            await show('Seguir una acción en el código', 'Pantalla Blade\n  ↓ Ruta web\n  ↓ Sesión y permiso\n  ↓ Controlador de pantalla\n  ↓ Servicio y datos',
                'Parte del botón y su pantalla. Identifica la ruta, comprueba el permiso y sigue la operación hasta su servicio.');
            await show('Ejemplo real de ruta web', 'routes/web.php\n\n' + route.trim(),
                'Busca la ruta por su nombre. El controlador de Logística prepara la vista con el alcance y las pestañas permitidas.');
            await show('Separar tablero y permiso operativo', 'Consulta de indicadores     → permiso del tablero\nRegistro o modificación     → permiso de la acción\nAlcance por mina             → registros que ve la cuenta',
                'Reproduce la misma operación con un rol de consulta y uno operativo. Anota el estado observado con datos ficticios.');
        } else if (chapter === '28') {
            for (const [endpoint, expected, title, note] of [
                ['/api/v1/health', 200, 'Consultar la salud de la API', 'Comprueba el código HEALTH_OK. Esta consulta pública permite confirmar que la API está disponible.'],
                ['/api/v1/auth/me', 401, 'Interpretar una respuesta de acceso', 'El endpoint de identidad requiere autenticación. En capacitación verifica el token y luego los permisos del recurso.'],
            ]) {
                const reply = render('fixture.php', ['api-video'], endpoint, { payload: true });
                assert.equal(reply.status, expected, endpoint);
                await show(title, 'GET ' + endpoint + '\nHTTP ' + reply.status + '\n\n' + JSON.stringify(reply.body, null, 2), note);
            }
            await show('Dónde leer el contrato', 'routes/api.php\nRequest → valida campos y filtros\nController / Service → ejecuta la acción\nResource / ApiResponse → define la respuesta',
                'Antes de integrar una operación, consulta el método, el estado HTTP, el contrato y el alcance que exige el recurso.');
        } else {
            const php = execFileSync(process.env.PHP_BINARY || 'php', ['-l', 'bootstrap/app.php'], { cwd: root, encoding: 'utf8' }).trim();
            const manifest = JSON.parse(await fs.readFile(path.join(root, 'public/build/manifest.json'), 'utf8'));
            const files = [manifest['resources/css/app.css'].file, manifest['resources/js/app.js'].file];
            await Promise.all(files.map(file => fs.access(path.join(root, 'public/build', file))));
            await show('Verificar sintaxis en el entorno local', '> php -l bootstrap/app.php\n' + php,
                'Comprueba primero los archivos PHP del flujo afectado. Para cambios en la interfaz, revisa también las vistas y el navegador.');
            await show('Comprobar los recursos compilados', 'public/build/manifest.json\n  ↳ ' + files.join('\n  ↳ '),
                'Verifica que los archivos que indica el manifiesto existan antes de validar el despliegue. Mantén el directorio compilado como unidad.');
            await show('Actualizar la capacitación tras un cambio', 'Revisión de código → ruta y permiso → caso de demostración\n→ prueba en escritorio y celular → actualización del video y del manual',
                'Si cambió una pantalla, compara etiquetas, estados y permisos. Actualiza la toma y su marca de tiempo junto con el manual.');
        }
    } finally {
        await page.close();
    }
}

const timecode = ms => new Date(ms).toISOString().slice(11, 23);
const episode = chapter => chapter === '00' ? '00-02' : chapter;
const slug = value => value.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');

async function writeEpisode(browser, chapter, scenes, rows, failures) {
    const heading = headings[Number(chapter)];
    const base = episode(chapter) + '-' + slug(heading);
    const clips = await montage(browser, 'EPISODIO ' + chapter, scenes);
    const offsets = [];
    const subtitles = ['WEBVTT', ''];
    const chapters = [];
    let duration = 0;
    for (const scene of scenes) {
        offsets.push(duration);
        if (!chapters.length || chapters.at(-1).scene !== scene.heading) chapters.push({ scene: scene.heading, time: timecode(duration) });
        subtitles.push(timecode(duration) + ' --> ' + timecode(duration + scene.duration), scene.caption, '');
        duration += scene.duration;
    }
    await Promise.all([
        fs.writeFile(path.join(out, base + '.mp4'), clips),
        fs.writeFile(path.join(out, base + '.vtt'), subtitles.join('\n') + '\n'),
        fs.writeFile(path.join(out, '_trabajo', base + '.json'), JSON.stringify({
            chapter, heading, base, duration, chapters, failures, rows: rows.map(row => ({
                scene: row.scene, control: row.control, state: row.state, time: row.position === undefined ? '' : timecode(offsets[row.position]),
            })),
        }, null, 2) + '\n'),
    ]);
    console.log(base + ' · ' + timecode(duration) + ' · ' + rows.length + ' controles y ' + failures.length + ' pendientes');
}

async function main() {
    const filter = new RegExp(process.argv[2] || '^[012][0-9]$');
    assert.ok(headings.some((_, index) => filter.test(String(index).padStart(2, '0'))), 'El filtro no selecciona episodios.');
    await fs.mkdir(path.join(out, '_trabajo'), { recursive: true });
    const browser = await chromium.launch({ channel: 'chrome', headless: true });
    const failed = [];
    try {
        for (const [index, heading] of headings.entries()) {
            const chapter = String(index).padStart(2, '0');
            if (!filter.test(chapter)) continue;
            const scenes = [{ heading, caption: 'Recorre las pantallas y reconoce el resultado de cada interacción demostrada.', duration: 3500 }];
            const rows = [];
            const notes = [];
            try {
                if (chapter === '00') await recordNavigation(browser, scenes, rows).catch(error => {
                    notes.push({ case: '00-navegacion', reason: String(error.message).split('\n')[0] });
                });
                if (chapter === '01') await openDashboard(browser, scenes, rows).catch(error => {
                    notes.push({ case: '01-abrir-tablero', reason: String(error.message).split('\n')[0] });
                });
                if (chapter === '02') await openProfile(browser, scenes, rows).catch(error => {
                    notes.push({ case: '02-abrir-perfil', reason: String(error.message).split('\n')[0] });
                });
                if (index >= 27) await recordTechnical(browser, chapter, scenes);
                if (index > 0 && index < 27) {
                    const entries = casesFor(chapter);
                    if (chapter === '18') entries.sort((a, b) => Number(b[1] === 'logistica-dashboard') - Number(a[1] === 'logistica-dashboard'));
                    for (const entry of entries) await recordCase(browser, entry, scenes, rows, notes);
                }
                assert.ok(scenes.length > 1, JSON.stringify(notes));
                scenes.push({ heading: headings[index + 1] || 'Fin del recorrido', caption: 'Consulta el índice de la capacitación para continuar.', duration: 3500 });
                await writeEpisode(browser, chapter, scenes, rows, notes);
            } catch (error) {
                failed.push(chapter);
                console.error('PENDIENTE ' + chapter + ': ' + error.message);
            }
        }
    } finally {
        await browser.close();
    }
    assert.deepEqual(failed, [], 'Episodios sin exportar.');
}

main().catch(error => { console.error(error); process.exitCode = 1; });
