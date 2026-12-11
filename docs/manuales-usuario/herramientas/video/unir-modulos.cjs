const assert = require('node:assert/strict');
const { createHash } = require('node:crypto');
const fs = require('node:fs/promises');
const path = require('node:path');
const { chromium } = require('playwright');
const { montage, mp4 } = require('./montar.cjs');

const out = path.resolve(__dirname, '../../../../outputs/manuales-usuario/videos');
const first = '00-01-iniciar-y-cerrar-sesion';
const target = 'Manual_en_video_Proserge_con_indice';
const origin = 'https://montaje.proserge.test';
const timecode = ms => new Date(ms).toISOString().slice(11, 23);
const toMs = value => new Date('1970-01-01T' + value + 'Z').getTime();
const partDuration = part => part.entries.reduce((sum, entry) => sum + entry.duration, 0);

function opening(parts) {
    const titleDuration = 5000;
    const pageDuration = 12000;
    const rowsPerPage = 8;
    const pageCount = Math.ceil(parts.length / rowsPerPage);
    let time = titleDuration + pageCount * pageDuration;
    const rows = parts.map(part => {
        const row = { name: part.name, stamp: timecode(time).split('.')[0], time };
        time += partDuration(part);
        return row;
    });
    const scenes = [{
        heading: 'Manual integral de Proserge',
        caption: 'Guía en video de los 20 módulos, desde el inicio de sesión hasta el soporte técnico.',
        duration: titleDuration,
    }];
    for (let index = 0; index < pageCount; index++) {
        scenes.push({
            heading: 'Índice de episodios',
            page: (index + 1) + ' de ' + pageCount,
            indexRows: rows.slice(index * rowsPerPage, (index + 1) * rowsPerPage),
            caption: 'Cada tiempo indica dónde empieza el episodio en este video.',
            duration: pageDuration,
        });
    }
    return { scenes, rows };
}

function children(input, start = 0) {
    const boxes = new Map();
    while (start < input.length) {
        const length = input.readUInt32BE(start);
        assert.ok(length >= 8 && start + length <= input.length, 'Caja MP4 truncada.');
        boxes.set(input.toString('ascii', start + 4, start + 8), input.subarray(start + 8, start + length));
        start += length;
    }
    return boxes;
}

function extract(input) {
    const top = children(input);
    const track = children(children(top.get('moov')).get('trak')).get('mdia');
    const table = children(children(children(track).get('minf')).get('stbl'));
    const avc1 = children(table.get('stsd'), 8).get('avc1');
    const config = children(avc1, 78).get('avcC');
    assert.equal(avc1.readUInt16BE(24), 1920);
    assert.equal(avc1.readUInt16BE(26), 1080);
    const times = table.get('stts');
    const sizes = table.get('stsz');
    const payload = top.get('mdat');
    const count = times.readUInt32BE(4);
    assert.equal(count, sizes.readUInt32BE(8));
    let position = 0;
    const entries = [];
    for (let index = 0; index < count; index++) {
        assert.equal(times.readUInt32BE(8 + index * 8), 1);
        const duration = times.readUInt32BE(12 + index * 8);
        const size = sizes.readUInt32BE(12 + index * 4);
        entries.push({ duration, data: payload.subarray(position, position + size) });
        position += size;
    }
    assert.equal(position, payload.length);
    return { config, entries };
}

async function recodeAccess(browser) {
    const page = await browser.newPage();
    try {
        await page.route(origin + '/**', route => {
            if (new URL(route.request().url()).pathname === '/acceso') {
                return route.fulfill({ contentType: 'video/mp4', path: path.join(out, first + '.mp4') });
            }
            return route.fulfill({ contentType: 'text/html', body: '<video muted preload="auto"></video>' });
        });
        await page.goto(origin);
        const result = await page.evaluate(async () => {
            const video = document.querySelector('video');
            const url = URL.createObjectURL(await (await fetch('/acceso')).blob());
            const loaded = new Promise((resolve, reject) => {
                video.onloadeddata = resolve;
                video.onerror = () => reject(new Error('El primer video no se pudo decodificar.'));
            });
            video.src = url;
            await loaded;
            const duration = Math.round(video.duration * 1000);
            const canvas = document.createElement('canvas');
            canvas.width = 1920;
            canvas.height = 1080;
            const context = canvas.getContext('2d', { alpha: false });
            const frames = [];
            let description;
            let failure;
            const encoder = new VideoEncoder({
                error: error => { failure = error; },
                output: (chunk, metadata) => {
                    if (metadata.decoderConfig?.description) description = [...new Uint8Array(metadata.decoderConfig.description)];
                    const bytes = new Uint8Array(chunk.byteLength);
                    chunk.copyTo(bytes);
                    let binary = '';
                    for (let offset = 0; offset < bytes.length; offset += 8192) binary += String.fromCharCode(...bytes.subarray(offset, offset + 8192));
                    if (chunk.type !== 'key') throw new Error('El montaje necesita fotogramas independientes.');
                    frames.push(btoa(binary));
                },
            });
            encoder.configure({ codec: 'avc1.420034', width: 1920, height: 1080, bitrate: 4_500_000, framerate: 30,
                latencyMode: 'realtime', avc: { format: 'avc' }, hardwareAcceleration: 'prefer-software' });
            for (let time = 0; time < duration; time += 167) {
                await new Promise((resolve, reject) => {
                    video.onseeked = resolve;
                    video.onerror = () => reject(new Error('No se pudo abrir una marca de acceso.'));
                    video.currentTime = time / 1000;
                    if (!video.seeking) resolve();
                });
                context.drawImage(video, 0, 0, 1920, 1080);
                const frame = new VideoFrame(canvas, { timestamp: time * 1000,
                    duration: Math.min(167, duration - time) * 1000 });
                encoder.encode(frame, { keyFrame: true });
                frame.close();
                if (encoder.encodeQueueSize > 6) await encoder.flush();
            }
            await encoder.flush();
            encoder.close();
            if (failure) throw failure;
            return { duration, frames, description };
        });
        assert.ok(result.description?.length);
        assert.equal(result.frames.length, Math.ceil(result.duration / 167));
        return {
            config: Buffer.from(result.description),
            entries: result.frames.map((frame, index) => ({
                duration: Math.min(167, result.duration - index * 167),
                data: Buffer.from(frame, 'base64'),
            })),
        };
    } finally {
        await page.close();
    }
}

async function check(browser, file, chapters, extent, previewTimes) {
    const page = await browser.newPage();
    await page.setViewportSize({ width: 1600, height: 900 });
    const media = await fs.open(file, 'r');
    try {
        const { size } = await media.stat();
        await page.route(origin + '/**', async route => {
            if (new URL(route.request().url()).pathname !== '/integral') {
                return route.fulfill({ contentType: 'text/html', body: '<style>body{margin:0}video{display:block;width:100vw;height:100vh}</style><video muted></video>' });
            }
            const range = await route.request().headerValue('range');
            const match = /^bytes=(\d+)-(\d*)$/.exec(range || '');
            const start = match ? Number(match[1]) : 0;
            const end = Math.min(match?.[2] ? Number(match[2]) : size - 1, start + 1_048_575, size - 1);
            if (start >= size || start > end) return route.fulfill({ status: 416, headers: { 'content-range': 'bytes */' + size } });
            const { buffer, bytesRead } = await media.read(Buffer.alloc(end - start + 1), 0, end - start + 1, start);
            return route.fulfill({ status: 206, contentType: 'video/mp4',
                headers: { 'accept-ranges': 'bytes', 'content-range': 'bytes ' + start + '-' + end + '/' + size },
                body: buffer.subarray(0, bytesRead) });
        });
        await page.goto(origin);
        const duration = await page.evaluate(async times => {
            const video = document.querySelector('video');
            const waitFor = (event, message) => new Promise((resolve, reject) => {
                const timer = setTimeout(() => reject(new Error(message)), 9000);
                video.addEventListener(event, () => { clearTimeout(timer); resolve(); }, { once: true });
                video.onerror = () => { clearTimeout(timer); reject(new Error(video.error?.message || message)); };
            });
            const loaded = waitFor('loadeddata', 'El video integral no se puede reproducir.');
            video.src = '/integral';
            await loaded;
            for (const time of times) {
                const seeking = waitFor('seeked', 'No se pudo reproducir la marca ' + time);
                video.currentTime = (time + 500) / 1000;
                await seeking;
            }
            return video.duration;
        }, chapters.map(item => item.time));
        assert.ok(Math.abs(extent - duration * 1000) < 250, String(duration));
        for (const [number, time] of previewTimes.entries()) {
            await page.evaluate(time => new Promise((resolve, reject) => {
                const video = document.querySelector('video');
                const timeout = setTimeout(() => reject(new Error('No se pudo abrir la placa de la introducción.')), 8000);
                video.addEventListener('seeked', () => {
                    clearTimeout(timeout);
                    requestAnimationFrame(() => requestAnimationFrame(resolve));
                }, { once: true });
                video.currentTime = (time + 500) / 1000;
            }), time);
            await page.screenshot({ path: path.join(out, '_trabajo', 'revision-intro-' + number + '.png') });
        }
    } finally {
        await page.close();
        await media.close();
    }
}

async function main() {
    const workspace = path.join(out, '_trabajo');
    const files = (await fs.readdir(workspace)).filter(file => /^\d{2}-.*\.json$/.test(file)).sort();
    assert.equal(files.length, 30, 'Se necesitan los 30 episodios para el montaje integral.');
    const browser = await chromium.launch({ channel: 'chrome', headless: true });
    try {
        const digest = createHash('sha256').update(await fs.readFile(path.join(out, first + '.mp4'))).digest('hex');
        const normalized = path.join(workspace, 'acceso-normalizado-' + digest + '.mp4');
        let access;
        try {
            access = extract(await fs.readFile(normalized));
        } catch (error) {
            if (error.code !== 'ENOENT') throw error;
            access = await recodeAccess(browser);
            await fs.writeFile(normalized, mp4(1920, 1080, access.entries, access.config));
        }
        const parts = [{ name: '00.01 · Iniciar y cerrar sesión', base: first, ...access }];
        for (const filename of files) {
            const episode = JSON.parse(await fs.readFile(path.join(workspace, filename), 'utf8'));
            const content = extract(await fs.readFile(path.join(out, episode.base + '.mp4')));
            parts.push({ name: (episode.chapter === '00' ? '00.02' : episode.chapter) + ' · ' + episode.heading,
                base: episode.base, ...content });
        }
        const intro = opening(parts);
        const front = extract(await montage(browser, 'Guía de usuario', intro.scenes));
        const captions = ['WEBVTT', ''];
        const sections = [];
        const entries = [...front.entries];
        const configurations = [front.config];
        const previewTimes = [];
        let extent = 0;
        sections.push({ name: 'Portada e índice', time: 0 });
        for (const scene of intro.scenes) {
            previewTimes.push(extent);
            captions.push(timecode(extent) + ' --> ' + timecode(extent + scene.duration), scene.heading + '. ' + scene.caption, '');
            extent += scene.duration;
        }
        for (const part of parts) {
            const duration = partDuration(part);
            sections.push({ name: part.name, time: extent });
            let description = configurations.findIndex(config => config.equals(part.config)) + 1;
            if (!description) description = configurations.push(part.config);
            entries.push(...part.entries.map(entry => ({ ...entry, description })));
            const subtitle = await fs.readFile(path.join(out, part.base + '.vtt'), 'utf8');
            captions.push(subtitle.replace(/^WEBVTT\s*/, '').trim()
                .replace(/(\d\d:\d\d:\d\d\.\d{3}) --> (\d\d:\d\d:\d\d\.\d{3})/g,
                    (_, start, end) => timecode(extent + toMs(start)) + ' --> ' + timecode(extent + Math.min(duration, toMs(end)))),
            '');
            extent += duration;
        }
        assert.deepEqual(sections.slice(1).map(section => section.time), intro.rows.map(row => row.time),
            'Las marcas del índice en pantalla deben coincidir con el montaje.');
        const destination = path.join(out, target + '.mp4');
        const candidate = path.join(workspace, 'integral-con-portada-verificar.mp4');
        await fs.writeFile(candidate, mp4(1920, 1080, entries, configurations, sections));
        await check(browser, candidate, sections, extent, previewTimes);
        await fs.copyFile(candidate, destination);
        await fs.writeFile(path.join(out, target + '.vtt'), captions.join('\n') + '\n');
        const markers = [
            '# Capítulos del video integral', '',
            'Duración: ' + timecode(extent).split('.')[0] + '. La portada y el índice ocupan los primeros ' + timecode(partDuration(front)).split('.')[0] + '.', '',
            '[Video integral](' + target + '.mp4) · [Subtítulos](' + target + '.vtt) · [Episodios individuales](INDICE_GENERAL.md)', '',
            '| Inicio | Episodio |', '|---|---|',
            ...sections.map(section => '| [' + timecode(section.time).split('.')[0]
                + '](' + target + '.mp4#t=' + (section.time / 1000).toFixed(3) + ') | ' + section.name + ' |'),
        ];
        await fs.writeFile(path.join(out, 'MARCAS_VIDEO_INTEGRAL.md'), markers.join('\n') + '\n');
        console.log(sections.length + ' marcas verificadas en el video integral. Duración ' + timecode(extent) + '.');
    } finally {
        await browser.close();
    }
}

main().catch(error => { console.error(error); process.exitCode = 1; });
