'use strict';

const $ = (id) => document.getElementById(id);
const form = $('wm');
const stage = $('stage');
const mark = $('mark');
const MAX = 2000; // najdłuższy bok znaku w pikselach
let fileCanvas = null; // znak z nowo wskazanego pliku
let canvas = null; // znak do wysłania; null oznacza „zostaw zapisany”

const type = () => form.elements.type.value;
const showError = (text) => { $('wm-error').textContent = text; };

function makeCanvas(w, h) {
    const c = document.createElement('canvas');
    c.width = Math.max(1, Math.ceil(w));
    c.height = Math.max(1, Math.ceil(h));
    return c;
}

/** Obcina przezroczyste brzegi, żeby „w rogu” znaczyło naprawdę w rogu. */
function trim(src) {
    const { width, height } = src;
    const data = src.getContext('2d').getImageData(0, 0, width, height).data;
    let [left, top, right, bottom] = [width, height, -1, -1];
    for (let y = 0; y < height; y++) {
        for (let x = 0; x < width; x++) {
            if (data[(y * width + x) * 4 + 3] > 4) {
                if (x < left) left = x;
                if (x > right) right = x;
                if (y < top) top = y;
                if (y > bottom) bottom = y;
            }
        }
    }
    if (right < 0) return null;
    const out = makeCanvas(right - left + 1, bottom - top + 1);
    out.getContext('2d').drawImage(src, -left, -top);
    return out;
}

function drawText(text, color) {
    const font = '600 160px "Segoe UI", system-ui, sans-serif';
    const probe = makeCanvas(1, 1).getContext('2d');
    probe.font = font;
    const width = probe.measureText(text).width + 80;
    const scale = Math.min(1, MAX / width);
    const c = makeCanvas(width * scale, 280 * scale);
    const ctx = c.getContext('2d');
    ctx.scale(scale, scale);
    ctx.font = font;
    ctx.textBaseline = 'middle';
    // delikatny cień w przeciwnym kolorze: napis jest czytelny na jasnym i ciemnym tle
    ctx.shadowColor = color === 'white' ? 'rgb(0 0 0 / .55)' : 'rgb(255 255 255 / .55)';
    ctx.shadowBlur = 10 * scale;
    ctx.fillStyle = color;
    ctx.fillText(text, 40, 140);
    return trim(c);
}

async function loadImage(url) {
    const img = new Image();
    img.src = url;
    await img.decode();
    return img;
}

const dataUrl = (file) => new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onload = () => resolve(reader.result);
    reader.onerror = () => reject(reader.error);
    reader.readAsDataURL(file);
});

/** SVG bywa bez wymiarów; nadajemy mu duże, żeby znak był ostry także na pełnej rozdzielczości. */
function sizedSvg(source) {
    const svg = new DOMParser().parseFromString(source, 'image/svg+xml').documentElement;
    if (svg.localName !== 'svg') throw new Error('svg');
    const box = (svg.getAttribute('viewBox') || '').trim().split(/[\s,]+/).map(Number);
    const hasBox = box.length === 4 && box[2] > 0 && box[3] > 0;
    const w = hasBox ? box[2] : parseFloat(svg.getAttribute('width')) || 300;
    const h = hasBox ? box[3] : parseFloat(svg.getAttribute('height')) || 150;
    if (!hasBox) svg.setAttribute('viewBox', `0 0 ${w} ${h}`);
    const scale = MAX / Math.max(w, h);
    svg.setAttribute('width', w * scale);
    svg.setAttribute('height', h * scale);
    return `data:image/svg+xml;charset=utf-8,${encodeURIComponent(new XMLSerializer().serializeToString(svg))}`;
}

async function readFile(file) {
    const isSvg = file.type === 'image/svg+xml' || /\.svg$/i.test(file.name);
    if (!isSvg && file.type !== 'image/png') throw new Error('type');
    const img = await loadImage(isSvg ? sizedSvg(await file.text()) : await dataUrl(file));
    const scale = Math.min(1, MAX / Math.max(img.naturalWidth, img.naturalHeight));
    const c = makeCanvas(img.naturalWidth * scale, img.naturalHeight * scale);
    c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
    const out = trim(c);
    if (!out) throw new Error('empty');
    return out;
}

/* te same zasady co w stamp() w app/watermark.php */
function geometry() {
    const W = stage.clientWidth;
    const H = stage.clientHeight;
    const margin = 0.03 * Math.min(W, H);
    const ratio = mark.naturalHeight / mark.naturalWidth;
    const w = Math.min(W * $('size').value / 100, W - 2 * margin, (H - 2 * margin) / ratio);
    const h = w * ratio;
    return { margin, w, h, freeX: W - 2 * margin - w, freeY: H - 2 * margin - h };
}

function layout() {
    $('size-out').textContent = `${$('size').value}% szerokości zdjęcia`;
    $('opacity-out').textContent = `${$('opacity').value}%`;
    for (const b of $('grid').children) {
        b.setAttribute('aria-pressed', b.dataset.x === $('x').value && b.dataset.y === $('y').value);
    }
    if (mark.hidden || !mark.naturalWidth) return;
    const g = geometry();
    mark.style.width = `${g.w}px`;
    mark.style.left = `${g.margin + g.freeX * $('x').value / 100}px`;
    mark.style.top = `${g.margin + g.freeY * $('y').value / 100}px`;
    mark.style.opacity = $('opacity').value / 100;
}

function refresh() {
    const isText = type() === 'text';
    $('for-text').hidden = !isText;
    $('for-file').hidden = isText;
    const text = $('text').value.trim();
    canvas = isText ? (text ? drawText(text, $('color').value) : null) : fileCanvas;
    const saved = !isText && form.dataset.savedType === 'file' ? form.dataset.image : '';
    const src = canvas ? canvas.toDataURL('image/png') : saved;
    mark.hidden = !src;
    if (src) mark.src = src;
    layout();
}

mark.addEventListener('load', layout);
new ResizeObserver(layout).observe(stage);
for (const id of ['size', 'opacity']) $(id).addEventListener('input', layout);
for (const id of ['text', 'color']) $(id).addEventListener('input', refresh);
for (const radio of form.elements.type) radio.addEventListener('change', () => { showError(''); refresh(); });

$('file').addEventListener('change', async () => {
    const file = $('file').files[0];
    if (!file) return;
    showError('');
    try {
        fileCanvas = await readFile(file);
    } catch (err) {
        fileCanvas = null;
        $('file').value = '';
        showError(err.message === 'empty' ? 'Ten plik jest całkiem przezroczysty.' : 'Nie udało się odczytać pliku. Wskaż plik SVG lub PNG.');
    }
    refresh();
});

/* położenie */
$('grid').addEventListener('click', (ev) => {
    const b = ev.target.closest('button');
    if (!b) return;
    $('x').value = b.dataset.x;
    $('y').value = b.dataset.y;
    layout();
});

function moveTo(ev) {
    if (mark.hidden) return;
    const box = stage.getBoundingClientRect();
    const g = geometry();
    const part = (pos, size, free) => (free < 1 ? 50 : Math.round(Math.max(0, Math.min(1, (pos - g.margin - size / 2) / free)) * 100));
    $('x').value = part(ev.clientX - box.left, g.w, g.freeX);
    $('y').value = part(ev.clientY - box.top, g.h, g.freeY);
    layout();
}
stage.addEventListener('pointerdown', (ev) => {
    if (ev.button !== 0) return;
    ev.preventDefault();
    stage.setPointerCapture(ev.pointerId);
    moveTo(ev);
});
stage.addEventListener('pointermove', (ev) => { if (stage.hasPointerCapture(ev.pointerId)) moveTo(ev); });

form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    showError('');
    if (mark.hidden) {
        showError(type() === 'text' ? 'Wpisz tekst znaku wodnego.' : 'Najpierw wskaż plik SVG lub PNG.');
        return;
    }
    $('wm-save').disabled = true;
    try {
        const body = new FormData(form);
        if (canvas) body.append('image', await new Promise((done) => { canvas.toBlob(done, 'image/png'); }), 'znak.png');
        const res = await fetch(form.action, { method: 'POST', headers: { 'X-CSRF': document.body.dataset.csrf }, body });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error);
        history.scrollRestoration = 'manual'; // po odświeżeniu widać komunikat na górze
        location.reload();
    } catch (err) {
        showError(err instanceof TypeError || err instanceof SyntaxError ? 'Nie udało się zapisać. Spróbuj ponownie.' : err.message);
        $('wm-save').disabled = false;
    }
});

refresh();
