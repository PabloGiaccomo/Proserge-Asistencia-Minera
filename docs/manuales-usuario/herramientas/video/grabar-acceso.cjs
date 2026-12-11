const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const { randomBytes } = require('node:crypto');
const fs = require('node:fs/promises');
const path = require('node:path');
const { setTimeout: wait } = require('node:timers/promises');
const { chromium } = require('playwright');

const root = path.resolve(__dirname, '../../../..');
const output = path.join(root, 'outputs/manuales-usuario/videos');
const filename = '00-01-iniciar-y-cerrar-sesion';
const dimensions = { width: 1280, height: 720 };
const headings = [
    'Presentación', 'El formulario de acceso', 'Mostrar u ocultar la contraseña',
    'Credenciales incorrectas', 'Confirmar el ingreso', 'Cerrar desde el encabezado',
    'Cerrar desde el menú lateral', 'Volver a entrar si se pierde la sesión', 'Siguiente episodio',
];
const demoEmail = 'capacitacion@example.test';
const demoPassword = randomBytes(12).toString('hex');

async function accessRequests(work) {
    const origin = 'http://acceso.proserge.test';
    await Promise.all(['blade', 'sessions', 'cache', 'private'].map(dir => fs.mkdir(path.join(work, dir))));
    const baseEnv = {
        ...process.env, PROSERGE_VIDEO_WORK: work, PROSERGE_VIDEO_PASSWORD: demoPassword,
        APP_ENV: 'testing', APP_DEBUG: 'false', APP_URL: origin,
        APP_KEY: 'base64:' + randomBytes(32).toString('base64'),
        APP_CONFIG_CACHE: path.join(work, 'config-inexistente.php'),
        APP_ROUTES_CACHE: path.join(work, 'rutas-inexistentes.php'),
        REDIRECT_STATUS: '200', REMOTE_ADDR: '127.0.0.1', SERVER_SOFTWARE: 'proserge-video',
        SERVER_NAME: 'acceso.proserge.test', SERVER_PORT: '80', SCRIPT_NAME: '/index.php',
        SCRIPT_FILENAME: path.join(__dirname, 'servidor-acceso.php'),
    };
    const failures = [];
    const assetTypes = { '.png': 'image/png', '.svg': 'image/svg+xml', '.css': 'text/css', '.js': 'application/javascript' };
    const routeRequest = async route => {
        const request = route.request();
        const url = new URL(request.url());
        if (url.origin !== origin) return route.abort();
        const assetPath = {
            '/proserge-app.css': '/css/proserge-app.css',
            '/logo-proserge': '/img/LogoProserge.png',
        }[url.pathname] || url.pathname;
        if (/^\/(?:img|css|build\/assets)\/[a-zA-Z0-9_.\/-]+$/.test(assetPath) && !assetPath.includes('..')) {
            const asset = path.join(root, 'public', assetPath);
            return route.fulfill({ contentType: assetTypes[path.extname(asset)], path: asset }).catch(() => route.abort());
        }
        if (!['/login', '/inicio', '/logout'].includes(url.pathname)) return route.abort();
        try {
            const headers = await request.allHeaders();
            const form = request.postDataBuffer() || Buffer.alloc(0);
            const response = spawnSync(process.env.PHP_CGI_BINARY || 'php-cgi', [], {
                cwd: root, windowsHide: true, input: form, timeout: 15000, maxBuffer: 4_000_000,
                env: {
                    ...baseEnv, REQUEST_URI: url.pathname + url.search, REQUEST_METHOD: request.method(),
                    QUERY_STRING: url.search.slice(1), CONTENT_LENGTH: String(form.length),
                    CONTENT_TYPE: headers['content-type'] || '', HTTP_HOST: url.host,
                    HTTP_COOKIE: headers.cookie || '', HTTP_REFERER: headers.referer || '',
                    HTTP_USER_AGENT: headers['user-agent'] || '',
                },
            });
            assert.equal(response.status, 0, String(response.error || response.stderr));
            const separator = Buffer.from('\r\n\r\n');
            const end = response.stdout.indexOf(separator);
            assert.ok(end > 0, 'El servidor CGI no devolvió cabeceras HTTP');
            const sent = {};
            for (const line of response.stdout.subarray(0, end).toString('utf8').split('\r\n')) {
                const colon = line.indexOf(':');
                if (colon < 0) continue;
                const name = line.slice(0, colon).toLowerCase();
                const value = line.slice(colon + 1).trim();
                sent[name] = sent[name] ? sent[name] + '\n' + value : value;
            }
            const status = Number(sent.status?.split(' ')[0] || (sent.location ? 302 : 200));
            delete sent.status;
            if (status >= 500) throw new Error('Laravel respondió con estado ' + status + ' para ' + url.pathname);
            return route.fulfill({ status, headers: sent, body: response.stdout.subarray(end + separator.length) });
        } catch (error) {
            failures.push(error);
            return route.abort();
        }
    };
    return { origin, routeRequest, failures };
}

async function recordAccess(browser, { origin, routeRequest }) {
    const context = await browser.newContext({ viewport: dimensions });
    const frames = [];
    const cues = [];
    try {
        await context.route('**/*', routeRequest);
        // The pointer is added by the recording harness. It never receives input.
        await context.addInitScript(() => {
            let marker;
            addEventListener('pointermove', event => {
                if (!marker) {
                    marker = document.createElement('div');
                    marker.style.cssText = 'position:fixed;z-index:2147483647;width:22px;height:22px;pointer-events:none;display:none;border:2px solid #0074a4;border-radius:50%;background:#4cc9f044;transform:translate(-50%,-50%);box-shadow:0 0 0 2px white';
                    document.documentElement.append(marker);
                }
                marker.style.display = 'block';
                marker.style.left = event.clientX + 'px';
                marker.style.top = event.clientY + 'px';
            }, true);
            addEventListener('pointerdown', () => marker?.animate([
                { transform: 'translate(-50%,-50%) scale(.75)' },
                { transform: 'translate(-50%,-50%) scale(1.5)' },
                { transform: 'translate(-50%,-50%) scale(1)' },
            ], { duration: 300 }), true);
        });
        const page = await context.newPage();
        await page.goto(origin + '/login');
        await page.locator('.login-card').waitFor();
        await page.evaluate(() => document.fonts.ready);
        const client = await context.newCDPSession(page);
        const lead = 3500;
        const start = performance.now();
        const elapsed = () => Math.round(performance.now() - start + lead);
        let captureFrames = true;
        client.on('Page.screencastFrame', frame => {
            if (captureFrames) frames.push({ time: elapsed(), data: Buffer.from(frame.data, 'base64') });
            client.send('Page.screencastFrameAck', { sessionId: frame.sessionId }).catch(() => {});
        });
        await client.send('Page.startScreencast', {
            format: 'jpeg', quality: 84, maxWidth: dimensions.width, maxHeight: dimensions.height, everyNthFrame: 1,
        });
        let section = 1;
        const say = async (text, nextSection = section) => {
            section = nextSection;
            const time = elapsed();
            frames.push({ time, data: await page.screenshot({ type: 'jpeg', quality: 86 }) });
            cues.push({ time, section, text });
        };
        const point = async selector => {
            const control = page.locator(selector);
            const box = await control.boundingBox();
            assert.ok(box, `No se ve ${selector}`);
            await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2, { steps: 9 });
            return control;
        };
        const press = async selector => (await point(selector)).click();
        const submit = 'button[type=submit].btn-primary';
        const expectType = async expected => assert.equal(await page.locator('#password').getAttribute('type'), expected);
        const hasText = async (selector, text) => {
            await page.locator(selector).waitFor();
            assert.match(await page.locator(selector).innerText(), text);
        };
        const submitAndConfirm = async (selector, confirm) => {
            const button = await point(selector);
            frames.push({ time: elapsed(), data: await page.screenshot({ type: 'jpeg', quality: 86 }) });
            // Keep the last confirmed view during redirects between isolated HTTP steps.
            captureFrames = false;
            await button.click();
            await confirm();
            frames.push({ time: elapsed(), data: await page.screenshot({ type: 'jpeg', quality: 86 }) });
            captureFrames = true;
        };
        const confirmHome = async () => {
            await page.waitForURL('**/inicio');
            await hasText('.welcome-title', /Bienvenido, Cuenta/);
            await hasText('#sidebar .user-card', /Cuenta de demostración/i);
        };
        const enter = async () => {
            await page.locator('#email').fill(demoEmail);
            await page.locator('#password').fill(demoPassword);
            await submitAndConfirm(submit, confirmHome);
        };
        const confirmLogin = async () => {
            await page.waitForURL('**/login');
            await page.locator(submit).waitFor();
        };
        const logout = selector => submitAndConfirm(selector, confirmLogin);

        await say('Abre la dirección interna que te entrega tu empresa. Comprueba que la pantalla diga Proserge.');
        await wait(3900);
        await say('En Correo Electronico, escribe el correo de tu cuenta. Revisa el texto antes y después de la arroba.');
        await (await point('#email')).click();
        await page.locator('#email').pressSequentially(demoEmail, { delay: 34 });
        await wait(2300);
        await say('Escribe tu contraseña. Los puntos indican que el contenido del campo está oculto.');
        await (await point('#password')).click();
        await page.locator('#password').pressSequentially('Ejemplo-Ojo', { delay: 65 });
        await expectType('password');
        await wait(2300);

        await say('Pulsa el ojo para comprobar lo que escribiste. Aquí se muestra un texto ficticio.', 2);
        await press('#passwordToggle');
        await expectType('text');
        await wait(2600);
        await say('Pulsa el ojo de nuevo para ocultar el texto antes de iniciar sesión.');
        await press('#passwordToggle');
        await expectType('password');
        await wait(2700);

        await say('Pulsa Iniciar Sesion. Esta vez usamos un dato de prueba incorrecto para ver la respuesta.', 3);
        await submitAndConfirm(submit, () => hasText('.alert-error', /Credenciales incorrectas/));
        await wait(2900);
        await say('Si lees Credenciales incorrectas, revisa el correo, el teclado y la contraseña. Vuelve a escribirla.');
        await wait(3400);

        await say('Con el correo y la contraseña correctos, pulsa Iniciar Sesion.', 4);
        await (await point('#password')).click();
        await page.locator('#password').pressSequentially(demoPassword, { delay: 32 });
        await submitAndConfirm(submit, confirmHome);
        await wait(1600);
        await say('En Inicio, comprueba el nombre de la cuenta. El menú muestra los accesos habilitados para ese rol.');
        await wait(4100);

        await say('Al terminar, abre el círculo del usuario en la esquina superior derecha.', 5);
        await press('#headerUserMenuToggle');
        await page.locator('#headerUserMenuDropdown button[type=submit]').waitFor();
        await wait(2900);
        await say('Pulsa Cerrar sesión. La pantalla debe volver al formulario de acceso.');
        await logout('#headerUserMenuDropdown button[type=submit]');
        await wait(3000);

        await say('También puedes salir desde Cerrar Sesión, al pie del menú lateral.', 6);
        await enter();
        await point('#sidebar .logout-btn');
        await wait(2500);
        await logout('#sidebar .logout-btn');
        await wait(2000);

        await say('Si la sesión vence antes de enviar una acción, Proserge puede devolverte al formulario de acceso.', 7);
        await enter();
        await wait(800);
        await context.clearCookies();
        await submitAndConfirm('#sidebar .logout-btn', async () => {
            await confirmLogin();
            await hasText('.alert-warning', /Tu sesion caduco por inactividad/);
        });
        await wait(3200);
        await say('Vuelve a iniciar sesión y comprueba el estado del registro antes de enviar otra vez una operación.');
        await wait(3700);
        await client.send('Page.stopScreencast');
        const end = elapsed();
        cues.push({ time: 0, section: 0, text: '' });
        cues.push({ time: end, section: 8, text: '' });
        return { cues: cues.sort((a, b) => a.time - b.time), frames: frames.sort((a, b) => a.time - b.time), duration: end + 4000 };
    } finally {
        await context.close();
    }
}

async function exportVideo(browser, recording) {
    const { frames, cues, duration } = recording;
    const page = await browser.newPage();
    const stage = 'https://video.proserge.test';
    try {
        await page.route(stage + '/**', async route => {
            const uri = new URL(route.request().url()).pathname;
            if (uri === '/') return route.fulfill({ contentType: 'text/html', body: '<canvas width="1920" height="1080"></canvas>' });
            const frame = frames[Number(uri.slice(1))];
            return frame ? route.fulfill({ contentType: 'image/jpeg', body: frame.data }) : route.abort();
        });
        await page.goto(stage);
        const result = await page.evaluate(async ({ timeline, captions, duration, headings }) => {
            const canvas = document.querySelector('canvas');
            const ctx = canvas.getContext('2d', { alpha: false });
            const videoType = ['video/mp4', 'video/webm;codecs=vp9']
                .find(type => MediaRecorder.isTypeSupported(type));
            if (!videoType) throw new Error('No hay un codificador de video compatible');
            const stream = canvas.captureStream(30);
            const recorder = new MediaRecorder(stream, { mimeType: videoType, videoBitsPerSecond: 4_500_000 });
            const chunks = [];
            recorder.ondataavailable = event => { if (event.data.size) chunks.push(event.data); };
            const completed = new Promise((resolve, reject) => {
                recorder.onstop = () => resolve(new Blob(chunks, { type: videoType }));
                recorder.onerror = event => reject(event.error);
            });
            const images = [];
            const preload = index => {
                if (images[index]) return;
                const image = new Image();
                image.src = '/' + index;
                images[index] = image;
            };
            const text = (value, x, y, size, color, weight = 400) => {
                ctx.fillStyle = color;
                ctx.font = `${weight} ${size}px Arial`;
                ctx.fillText(value, x, y);
            };
            const wrap = (value, x, y, width) => {
                const words = value.split(' ');
                let line = '';
                for (const word of words) {
                    const candidate = line ? line + ' ' + word : word;
                    if (ctx.measureText(candidate).width <= width) {
                        line = candidate;
                    } else {
                        text(line, x, y, 27, '#fff');
                        y += 33;
                        line = word;
                    }
                }
                if (line) text(line, x, y, 27, '#fff');
            };
            const intro = (outro, delta) => {
                const gradient = ctx.createLinearGradient(0, 0, 1920, 1080);
                gradient.addColorStop(0, '#0d233b');
                gradient.addColorStop(1, '#005987');
                ctx.fillStyle = gradient;
                ctx.fillRect(0, 0, 1920, 1080);
                ctx.globalAlpha = Math.min(1, delta / 420);
                ctx.fillStyle = '#53d3de';
                ctx.fillRect(126, 360, 105, 7);
                text('PROSERGE   /   CAPACITACIÓN', 126, 320, 32, '#bdf6ff', 700);
                text(outro ? 'Siguiente · 01' : 'Episodio 00', 126, 460, 53, '#bdf6ff', 700);
                text(outro ? 'Inicio y tableros' : 'Iniciar y cerrar sesión', 126, 566, 92, '#fff', 700);
                text(outro ? 'Consulta el índice para continuar.' : 'Entrar, comprobar la cuenta y salir de forma segura.', 130, 670, 35, '#e2f0ff');
                ctx.globalAlpha = 1;
            };
            let frame = 0;
            let cue = 0;
            let readyImage = null;
            const render = time => {
                while (cue + 1 < captions.length && captions[cue + 1].time <= time) cue++;
                const current = captions[cue];
                if (current.section === 0 || current.section === headings.length - 1) {
                    intro(current.section !== 0, time - current.time);
                } else {
                    while (frame + 1 < timeline.length && timeline[frame + 1] <= time) frame++;
                    for (let index = frame; index < Math.min(frame + 32, timeline.length); index++) preload(index);
                    if (images[frame]?.complete && images[frame].naturalWidth) readyImage = images[frame];
                    ctx.fillStyle = '#10233b';
                    ctx.fillRect(0, 0, 1920, 1080);
                    ctx.fillStyle = '#53d3de';
                    ctx.fillRect(85, 76, 60, 4);
                    text('EPISODIO 00', 85, 60, 24, '#bdf6ff', 700);
                    text(headings[current.section], 265, 60, 33, '#fff', 700);
                    text('Entorno de demostración', 1520, 61, 25, '#bdf6ff');
                    if (readyImage) ctx.drawImage(readyImage, 220, 89, 1480, 832.5);
                    ctx.fillStyle = '#18334f';
                    ctx.fillRect(130, 944, 1660, 104);
                    text('Paso ' + current.section, 161, 989, 27, '#bdf6ff', 700);
                    ctx.font = '27px Arial';
                    wrap(current.text, 310, 989, 1420);
                }
            };
            for (let index = 0; index < Math.min(40, timeline.length); index++) preload(index);
            await images[0].decode();
            render(0);
            recorder.start();
            const start = performance.now();
            await new Promise(resolve => {
                const next = () => {
                    const time = performance.now() - start;
                    render(Math.min(time, duration));
                    if (time < duration) requestAnimationFrame(next);
                    else resolve();
                };
                requestAnimationFrame(next);
            });
            recorder.stop();
            const blob = await completed;
            stream.getTracks().forEach(track => track.stop());
            if (!blob.size) throw new Error('El codificador produjo un video vacío');
            const url = URL.createObjectURL(blob);
            const media = document.createElement('video');
            media.muted = true;
            await new Promise((resolve, reject) => {
                media.onloadeddata = resolve;
                media.onerror = () => reject(new Error('Chrome no pudo reproducir el video producido'));
                media.src = url;
            });
            await media.play();
            await new Promise(resolve => media.requestVideoFrameCallback(resolve));
            media.pause();
            const reader = new FileReader();
            const data = await new Promise((resolve, reject) => {
                reader.onload = () => resolve(reader.result.split(',')[1]);
                reader.onerror = reject;
                reader.readAsDataURL(blob);
            });
            return { data, width: media.videoWidth, height: media.videoHeight, mime: videoType, bytes: blob.size };
        }, { timeline: frames.map(frame => frame.time), captions: cues, duration, headings });
        assert.equal(result.width, 1920);
        assert.equal(result.height, 1080);
        assert.ok(result.bytes > 100_000);
        return result;
    } finally {
        await page.close();
    }
}

function timestamp(milliseconds) {
    const whole = Math.max(0, Math.floor(milliseconds));
    return new Date(whole).toISOString().slice(11, 23);
}

async function main() {
    await fs.mkdir(path.join(output, '_trabajo'), { recursive: true });
    const work = await fs.mkdtemp(path.join(output, '_trabajo', 'acceso-'));
    const service = await accessRequests(work);
    try {
        const browser = await chromium.launch({ channel: 'chrome' });
        try {
            const recording = await recordAccess(browser, service);
            console.log(`Recorrido validado. ${recording.frames.length} fotogramas. Exportando el video.`);
            const video = await exportVideo(browser, recording);
            const ext = video.mime.includes('mp4') ? 'mp4' : 'webm';
            const destination = path.join(output, filename + '.' + ext);
            await fs.writeFile(destination, Buffer.from(video.data, 'base64'));
            const subtitles = ['WEBVTT', ''];
            recording.cues.forEach(({ time, text }, index) => {
                if (text) subtitles.push(`${timestamp(time)} --> ${timestamp(recording.cues[index + 1].time)}`, text, '');
            });
            await fs.writeFile(path.join(output, filename + '.vtt'), subtitles.join('\n') + '\n');
            const chapters = headings.map((heading, index) => [heading, timestamp(recording.cues.find(cue => cue.section === index).time)]);
            const indexLines = [
                '# 00.01 · Iniciar y cerrar sesión', '',
                `Duración aproximada: ${timestamp(recording.duration).slice(3, 8)}. Video en español con subtítulos integrados y pista VTT.`, '',
                `[Abrir el video](${filename}.${ext}) · [Subtítulos](${filename}.vtt) · [Plan de videos](../../../docs/manuales-usuario/PLAN_VIDEOS.md)`, '',
                '| Minuto | Contenido |', '|---|---|',
                ...chapters.map(([heading, time]) => `| ${time.slice(3, 8)} | ${heading} |`),
            ];
            await fs.writeFile(path.join(output, 'INDICE.md'), indexLines.join('\n') + '\n');
            console.log(`${destination}: ${video.width}x${video.height}, ${video.bytes} bytes, ${timestamp(recording.duration)}`);
        } finally {
            await browser.close();
        }
    } catch (error) {
        for (const failure of service.failures) console.error(failure.message);
        throw error;
    }
}

main().catch(error => { console.error(error); process.exitCode = 1; });
