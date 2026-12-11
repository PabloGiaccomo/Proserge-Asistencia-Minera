const assert = require('node:assert/strict');

const word = (...values) => {
    const data = Buffer.alloc(values.length * 4);
    values.forEach((value, index) => data.writeUInt32BE(value, index * 4));
    return data;
};

const short = (...values) => {
    const data = Buffer.alloc(values.length * 2);
    values.forEach((value, index) => data.writeUInt16BE(value, index * 2));
    return data;
};

function box(type, ...payload) {
    const size = 8 + payload.reduce((sum, part) => sum + part.length, 0);
    return Buffer.concat([word(size), Buffer.from(type, 'ascii'), ...payload], size);
}

function fullBox(type, flags, ...payload) {
    return box(type, word(flags), ...payload);
}

// Each instructional frame is encoded as an independent AVC picture. Durations in
// stts keep a view readable without encoding duplicate frames while it is held.
function mp4(width, height, entries, configuration, chapters = []) {
    const duration = entries.reduce((sum, entry) => sum + entry.duration, 0);
    const matrix = word(65536, 0, 0, 0, 65536, 0, 0, 0, 0x40000000);
    const fileType = box('ftyp', Buffer.from('isom'), word(512), Buffer.from('isomiso2avc1mp41'));
    const media = box('mdat', ...entries.map(entry => entry.data));
    const movie = fullBox('mvhd', 0, word(0, 0, 1000, duration, 65536), short(0x100, 0),
        Buffer.alloc(8), matrix, Buffer.alloc(24), word(2));
    const track = fullBox('tkhd', 7, word(0, 0, 1, 0, duration), Buffer.alloc(16), matrix, word(width * 65536, height * 65536));
    const mediaHeader = fullBox('mdhd', 0, word(0, 0, 1000, duration), short(0x55c4, 0));
    const handler = fullBox('hdlr', 0, word(0), Buffer.from('vide'), Buffer.alloc(12), Buffer.from('Video\0'));
    const visualHeader = fullBox('vmhd', 1, Buffer.alloc(8));
    const data = box('dinf', fullBox('dref', 0, word(1), fullBox('url ', 1)));
    const configurations = Array.isArray(configuration) ? configuration : [configuration];
    const samples = configurations.map(config => box('avc1', Buffer.alloc(6), short(1), Buffer.alloc(16), short(width, height),
        word(0x480000, 0x480000, 0), short(1), Buffer.alloc(32), short(24, 65535), box('avcC', config)));
    const chunks = [];
    let offset = fileType.length + 8;
    for (const entry of entries) {
        const description = entry.description || 1;
        if (chunks.at(-1)?.description !== description) chunks.push({ description, offset, count: 0 });
        chunks.at(-1).count++;
        offset += entry.data.length;
    }
    const sampleTable = shift => box('stbl',
        fullBox('stsd', 0, word(samples.length), ...samples),
        fullBox('stts', 0, word(entries.length), ...entries.map(entry => word(1, entry.duration))),
        fullBox('stsc', 0, word(chunks.length), ...chunks.map((chunk, index) => word(index + 1, chunk.count, chunk.description))),
        fullBox('stsz', 0, word(0, entries.length), ...entries.map(entry => word(entry.data.length))),
        fullBox('stco', 0, word(chunks.length), ...chunks.map(chunk => word(chunk.offset + shift))),
    );
    const bookmarks = chapters.map(chapter => {
        const name = Buffer.from(chapter.name, 'utf8');
        assert.ok(name.length <= 255);
        const timestamp = Buffer.alloc(8);
        timestamp.writeBigUInt64BE(BigInt(chapter.time) * 10000n);
        return Buffer.concat([timestamp, Buffer.from([name.length]), name]);
    });
    const userData = bookmarks.length ? [box('udta', fullBox('chpl', 0x01000000, word(0),
        Buffer.from([bookmarks.length]), ...bookmarks))] : [];
    const movieBox = shift => box('moov', movie,
        box('trak', track, box('mdia', mediaHeader, handler, box('minf', visualHeader, data, sampleTable(shift)))), ...userData);
    if (bookmarks.length) return Buffer.concat([fileType, movieBox(movieBox(0).length), media]);
    return Buffer.concat([fileType, media, movieBox(0)]);
}

async function montage(browser, title, scenes) {
    const stage = 'https://edicion.proserge.test';
    const width = 1920;
    const height = 1080;
    const page = await browser.newPage();
    try {
        await page.route(stage + '/**', async route => {
            const uri = new URL(route.request().url()).pathname;
            if (uri === '/') {
                return route.fulfill({ contentType: 'text/html', body: '<canvas width="1920" height="1080"></canvas>' });
            }
            const scene = scenes[Number(uri.slice(1))];
            return scene?.image ? route.fulfill({ contentType: 'image/jpeg', body: scene.image }) : route.abort();
        });
        await page.goto(stage);
        const result = await page.evaluate(async ({ title, list, width, height }) => {
            const canvas = document.querySelector('canvas');
            const ctx = canvas.getContext('2d', { alpha: false });
            const frames = [];
            let description;
            let failure;
            const encoder = new VideoEncoder({
                error: error => { failure = error; },
                output: (chunk, meta) => {
                    if (meta.decoderConfig?.description) description = [...new Uint8Array(meta.decoderConfig.description)];
                    const picture = new Uint8Array(chunk.byteLength);
                    chunk.copyTo(picture);
                    let binary = '';
                    for (let offset = 0; offset < picture.length; offset += 8192) {
                        binary += String.fromCharCode(...picture.subarray(offset, offset + 8192));
                    }
                    frames.push({ time: chunk.timestamp / 1000, data: btoa(binary), type: chunk.type });
                },
            });
            const config = { codec: 'avc1.420034', width, height, bitrate: 4_500_000, framerate: 30,
                latencyMode: 'realtime', avc: { format: 'avc' }, hardwareAcceleration: 'prefer-software' };
            const supported = await VideoEncoder.isConfigSupported(config);
            if (!supported.supported) delete config.hardwareAcceleration;
            encoder.configure(config);
            const text = (value, x, y, size, color, weight = 400) => {
                ctx.fillStyle = color;
                ctx.font = weight + ' ' + size + 'px Arial';
                ctx.fillText(value, x, y);
            };
            const wrap = (value, x, y, size, color, width, step, weight) => {
                const words = value.split(/\s+/);
                let line = '';
                ctx.font = (weight || 400) + ' ' + size + 'px Arial';
                for (const word of words) {
                    const candidate = line ? line + ' ' + word : word;
                    if (ctx.measureText(candidate).width <= width) line = candidate;
                    else {
                        text(line, x, y, size, color, weight);
                        y += step;
                        line = word;
                    }
                }
                if (line) text(line, x, y, size, color, weight);
            };
            async function draw(scene, index) {
                ctx.fillStyle = '#10233b';
                ctx.fillRect(0, 0, width, height);
                if (!scene.photo) {
                    const gradient = ctx.createLinearGradient(0, 0, width, height);
                    gradient.addColorStop(0, '#0d233b');
                    gradient.addColorStop(1, '#005987');
                    ctx.fillStyle = gradient;
                    ctx.fillRect(0, 0, width, height);
                    if (scene.indexRows) {
                        text('PROSERGE / CAPACITACIÓN', 130, 109, 30, '#bdf6ff', 700);
                        text(scene.page, 1607, 109, 29, '#bdf6ff', 700);
                        text(scene.heading, 130, 204, 65, '#fff', 700);
                        text('EPISODIO', 153, 284, 27, '#bdf6ff', 700);
                        text('INICIO', 1545, 284, 27, '#bdf6ff', 700);
                        scene.indexRows.forEach(({ name, stamp }, line) => {
                            const y = 305 + line * 78;
                            ctx.fillStyle = line % 2 === 0 ? '#163953' : '#194463';
                            ctx.fillRect(130, y, 1660, 70);
                            text(name, 156, y + 46, 34, '#fff');
                            text(stamp, 1545, y + 46, 34, '#bdf6ff', 700);
                        });
                        wrap(scene.caption, 130, 1010, 30, '#e2f0ff', 1660, 36);
                        return;
                    }
                    ctx.fillStyle = '#53d3de';
                    ctx.fillRect(126, 360, 105, 7);
                    text('PROSERGE   /   CAPACITACIÓN', 126, 320, 32, '#bdf6ff', 700);
                    text(title, 126, 440, 44, '#bdf6ff', 700);
                    wrap(scene.heading, 126, 560, 76, '#fff', 1650, 82, 700);
                    wrap(scene.caption, 130, 777, 35, '#e2f0ff', 1640, 42);
                    return;
                }
                ctx.fillStyle = '#53d3de';
                ctx.fillRect(85, 76, 60, 4);
                text(title, 85, 60, 25, '#bdf6ff', 700);
                text('Entorno de demostración', 1510, 61, 25, '#bdf6ff');
                const image = new Image();
                image.src = '/' + index;
                await image.decode();
                const scale = Math.min(1650 / image.naturalWidth, 834 / image.naturalHeight);
                const w = Math.round(image.naturalWidth * scale);
                const h = Math.round(image.naturalHeight * scale);
                ctx.drawImage(image, (width - w) / 2, 89 + (834 - h) / 2, w, h);
                ctx.fillStyle = '#18334f';
                ctx.fillRect(130, 930, 1660, 124);
                wrap(scene.heading, 161, 966, 28, '#bdf6ff', 1540, 31, 700);
                wrap(scene.caption, 161, 1001, 27, '#fff', 1570, 30);
            }
            let time = 0;
            for (const [index, scene] of list.entries()) {
                await draw(scene, index);
                const frame = new VideoFrame(canvas, { timestamp: time * 1000, duration: scene.duration * 1000 });
                encoder.encode(frame, { keyFrame: true });
                frame.close();
                if (encoder.encodeQueueSize > 6) await encoder.flush();
                time += scene.duration;
            }
            await encoder.flush();
            encoder.close();
            if (failure) throw failure;
            return { description, frames };
        }, { title, list: scenes.map(({ image, ...scene }) => ({ ...scene, photo: Boolean(image) })), width, height });
        assert.equal(result.frames.length, scenes.length, 'La codificación perdió una vista.');
        assert.ok(result.description?.length, 'El codificador no devolvió la configuración AVC.');
        const pictures = result.frames.map((frame, index) => {
            assert.equal(frame.type, 'key');
            return { data: Buffer.from(frame.data, 'base64'), duration: scenes[index].duration };
        });
        return mp4(width, height, pictures, Buffer.from(result.description));
    } finally {
        await page.close();
    }
}

module.exports = { montage, mp4 };
