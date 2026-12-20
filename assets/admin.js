'use strict';

const csrf = document.body.dataset.csrf;

async function copy(text) {
    if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(text);
    // Schowek przeglądarki działa tylko na https, a Laragon zwykle otwiera http
    const area = document.createElement('textarea');
    area.value = text;
    area.style.position = 'fixed';
    area.style.opacity = '0';
    document.body.append(area);
    area.select();
    const ok = document.execCommand('copy');
    area.remove();
    if (!ok) throw new Error('copy');
}

document.addEventListener('click', async (ev) => {
    const copyBtn = ev.target.closest('[data-copy]');
    if (copyBtn) {
        const label = copyBtn.dataset.label ??= copyBtn.textContent;
        try {
            await copy(copyBtn.dataset.copy);
            copyBtn.textContent = 'Skopiowano';
        } catch {
            copyBtn.textContent = 'Nie udało się skopiować';
        }
        setTimeout(() => { copyBtn.textContent = label; }, 2000);
    }

    const del = ev.target.closest('[data-delete]');
    if (del && confirm(del.dataset.question)) {
        try {
            const res = await fetch(del.dataset.delete, { method: 'POST', headers: { 'X-CSRF': csrf } });
            if (!res.ok) throw new Error((await res.json()).error);
            del.closest('.frame').remove();
        } catch (err) {
            alert(`Nie udało się usunąć zdjęcia. ${err.message}`);
        }
    }
});

document.getElementById('wm-all')?.addEventListener('change', (ev) => {
    const people = document.getElementById('wm-people');
    if (people) people.disabled = ev.target.checked;
});

document.addEventListener('submit', (ev) => {
    const question = ev.target.dataset.confirm;
    if (question && !confirm(question)) ev.preventDefault();
});

/* wgrywanie: po dwa pliki naraz, każdy osobnym żądaniem, więc 200 zdjęć nie przekroczy limitów serwera */
const drop = document.getElementById('drop');
if (drop) {
    const input = document.getElementById('files');
    const bar = document.getElementById('upload-bar');
    const text = document.getElementById('upload-text');
    const errors = document.getElementById('upload-errors');
    let running = false;

    const send = async (file) => {
        const body = new FormData();
        body.append('photo', file);
        const res = await fetch(drop.dataset.upload, { method: 'POST', headers: { 'X-CSRF': csrf }, body });
        const data = await res.json().catch(() => ({ error: `Błąd serwera (${res.status}).` }));
        if (!res.ok) throw new Error(data.error);
        return data.status;
    };

    const upload = async (files) => {
        if (running || !files.length) return;
        running = true;
        input.disabled = true;
        errors.replaceChildren();
        document.getElementById('upload').hidden = false;
        const total = files.length;
        const stats = { added: 0, duplicate: 0, failed: 0 };
        const queue = [...files];
        let finished = 0;
        const progress = () => {
            bar.max = total;
            bar.value = finished;
            text.textContent = `Wgrywam: ${finished} z ${total}. Nie zamykaj tej strony.`;
        };
        progress();
        const worker = async () => {
            for (let file; (file = queue.shift());) {
                try {
                    stats[await send(file)]++;
                } catch (err) {
                    stats.failed++;
                    const li = document.createElement('li');
                    li.textContent = `${file.name}: ${err.message}`;
                    errors.append(li);
                }
                finished++;
                progress();
            }
        };
        await Promise.all([worker(), worker()]);
        running = false;
        input.disabled = false;
        input.value = '';
        if (!stats.failed && !stats.duplicate) return location.reload();
        text.textContent = `Dodane: ${stats.added}. Pominięte, bo już są w galerii: ${stats.duplicate}. Błędy: ${stats.failed}. `;
        const again = document.createElement('a');
        again.href = '';
        again.textContent = 'Odśwież listę zdjęć';
        text.append(again);
    };

    input.addEventListener('change', () => upload(input.files));
    for (const type of ['dragenter', 'dragover']) drop.addEventListener(type, (ev) => { ev.preventDefault(); drop.classList.add('is-over'); });
    for (const type of ['dragleave', 'drop']) drop.addEventListener(type, (ev) => { ev.preventDefault(); drop.classList.remove('is-over'); });
    drop.addEventListener('drop', (ev) => upload(ev.dataTransfer.files));
    window.addEventListener('beforeunload', (ev) => { if (running) ev.preventDefault(); });
}
