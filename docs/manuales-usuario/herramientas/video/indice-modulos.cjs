const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const path = require('node:path');
const { chromium } = require('playwright');

const out = path.resolve(__dirname, '../../../../outputs/manuales-usuario/videos');
const quote = value => '"' + String(value).replaceAll('"', '""') + '"';
const videoHost = 'https://verificacion.proserge.test';

async function verify(browser, entry) {
    const page = await browser.newPage({ viewport: { width: 1200, height: 675 } });
    try {
        const file = entry.base + '.mp4';
        await page.route(videoHost + '/**', route => new URL(route.request().url()).pathname === '/clip'
            ? route.fulfill({ path: path.join(out, file), contentType: 'video/mp4' })
            : route.fulfill({ contentType: 'text/html', body: '<style>body{margin:0}video{width:100vw;height:100vh}</style><video muted></video>' }));
        await page.goto(videoHost);
        const metadata = await page.evaluate(async () => {
            const video = document.querySelector('video');
            const loaded = new Promise((resolve, reject) => {
                video.onloadeddata = resolve;
                video.onerror = () => reject(new Error(video.error?.message || 'Error de reproducción'));
            });
            video.src = URL.createObjectURL(await (await fetch('/clip')).blob());
            await loaded;
            const points = [Math.min(1, video.duration / 8), video.duration * 0.53, video.duration - 1];
            for (const point of points) {
                await new Promise((resolve, reject) => {
                    video.onseeked = resolve;
                    video.onerror = () => reject(new Error(video.error?.message || 'La marca no se puede abrir'));
                    video.currentTime = point;
                    if (!video.seeking) resolve();
                });
                if (video.readyState < 2) throw new Error('La marca no tiene fotograma.');
            }
            return [video.videoWidth, video.videoHeight, video.duration];
        });
        assert.deepEqual(metadata.slice(0, 2), [1920, 1080], file);
        assert.ok(Math.abs(metadata[2] * 1000 - entry.duration) < 250, file);
        const subtitle = await fs.readFile(path.join(out, entry.base + '.vtt'), 'utf8');
        assert.ok(subtitle.startsWith('WEBVTT') && subtitle.includes(' --> '), file);
        if (['00', '01', '02', '18'].includes(entry.chapter)) {
            const marks = entry.chapters.slice(1, 3);
            for (const [index, mark] of marks.entries()) {
                const elapsed = (new Date('1970-01-01T' + mark.time + 'Z')).getTime() / 1000;
                await page.evaluate(time => new Promise(resolve => {
                    const video = document.querySelector('video');
                    video.onseeked = resolve;
                    video.currentTime = time;
                    if (!video.seeking) resolve();
                }), elapsed + 0.75);
                await page.screenshot({ path: path.join(out, '_trabajo', 'revision-' + entry.chapter + '-' + index + '.jpg'), type: 'jpeg' });
            }
        }
    } finally {
        await page.close();
    }
}

async function main() {
    const files = (await fs.readdir(path.join(out, '_trabajo'))).filter(file => /^\d{2}-.*\.json$/.test(file));
    const entries = await Promise.all(files.map(async file => JSON.parse(await fs.readFile(path.join(out, '_trabajo', file), 'utf8'))));
    entries.sort((a, b) => a.base.localeCompare(b.base));
    assert.ok(entries.length);
    const browser = await chromium.launch({ channel: 'chrome', headless: true });
    try {
        for (const entry of entries) {
            await verify(browser, entry);
            console.log('Verificado ' + entry.base);
        }
    } finally {
        await browser.close();
    }
    const render = duration => new Date(duration).toISOString().slice(11, 19);
    const coverage = [
        ['Episodio', 'Escena', 'Control', 'Estado', 'Tiempo'],
        ...entries.flatMap(entry => entry.rows.map(row => [entry.chapter, row.scene, row.control, row.state, row.time])),
    ];
    const integral = await fs.readFile(path.join(out, 'MARCAS_VIDEO_INTEGRAL.md'), 'utf8')
        .then(text => /\[Video integral\]\(([\w.-]+\.mp4)\)/.exec(text)?.[1], () => null);
    const index = [
        '# Videos de capacitación de Proserge', '',
        'Recorridos de la interfaz con datos ficticios, instrucciones en pantalla y subtítulos. La columna de controles cuenta apariciones por escena. Consulta el CSV para buscar por botón y comprobar cómo se mostró.', '',
        '[Plan de videos](../../../docs/manuales-usuario/PLAN_VIDEOS.md) · [Control por control](COBERTURA_DE_CONTROLES.csv) · [Índice del primer corte de acceso](INDICE.md)', '',
        ...(integral ? ['[Video integral](' + integral + ') · [Capítulos del video integral](MARCAS_VIDEO_INTEGRAL.md)', ''] : []),
        '| Episodio | Video | Duración | Subtítulos | Controles |', '|---|---|---:|---|---:|',
        '| 00.01 | [Iniciar y cerrar sesión](00-01-iniciar-y-cerrar-sesion.mp4) | 00:01:15 | [VTT](00-01-iniciar-y-cerrar-sesion.vtt) | [Ver índice](INDICE.md) |',
        ...entries.map(entry => '| ' + (entry.chapter === '00' ? '00.02' : entry.chapter) + ' | [' + entry.heading + ']('
            + entry.base + '.mp4) | ' + render(entry.duration) + ' | [VTT](' + entry.base + '.vtt) | ' + entry.rows.length + ' |'),
    ];
    const pending = entries.flatMap(entry => entry.failures.map(failure => [entry.chapter, failure]));
    const complete = new Set(entries.map(entry => Number(entry.chapter)));
    const missing = Array.from({ length: 30 }, (_, index) => index).filter(number => !complete.has(number));
    index.push('', '## Alcance verificado', '',
        '“Interacción demostrada” corresponde a un clic con un resultado visible en Playwright. “Ubicado en pantalla” identifica un control y su posición. La segunda categoría requiere una toma adicional cuando deba mostrar un guardado, descarga, firma, filtro u otro efecto en servidor.',
        '', 'Las pruebas por rol, mina y estado, los controles sin rótulo identificable y las rutas sin evidencia de ejecución se revisan antes de certificar una cobertura botón por botón.');
    if (missing.length) index.push('', 'Episodios aún sin exportar: ' + missing.map(number => String(number).padStart(2, '0')).join(', ') + '.');
    if (pending.length) {
        index.push('', '## Tomas que requieren revisión', '',
            ...pending.map(([chapter, item]) => '- ' + chapter + ' · ' + item.case + (item.control ? ' · ' + item.control : '') + '. ' + item.reason));
    }
    for (const entry of entries) {
        index.push('', '## ' + (entry.chapter === '00' ? '00.02' : entry.chapter) + ' · ' + entry.heading, '',
            '| Minuto | Escena |', '|---|---|',
            ...entry.chapters.map(item => {
                const seconds = Date.parse('1970-01-01T' + item.time + 'Z') / 1000;
                return '| [' + item.time.split('.')[0] + '](' + entry.base + '.mp4#t=' + seconds.toFixed(3)
                    + ') | ' + item.scene.replaceAll('|', '&#124;') + ' |';
            }));
    }
    await Promise.all([
        fs.writeFile(path.join(out, 'INDICE_GENERAL.md'), index.join('\n') + '\n'),
        fs.writeFile(path.join(out, 'COBERTURA_DE_CONTROLES.csv'), '\uFEFF' + coverage.map(row => row.map(quote).join(',')).join('\r\n') + '\r\n'),
    ]);
    const counts = entries.flatMap(entry => entry.rows).reduce((result, row) => {
        result[row.state] = (result[row.state] || 0) + 1;
        return result;
    }, {});
    console.log(JSON.stringify({ recorridos: entries.length, controles: counts, tomasPendientes: pending.length }));
}

main().catch(error => { console.error(error); process.exitCode = 1; });
