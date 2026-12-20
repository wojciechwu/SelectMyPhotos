'use strict';

const $ = (id) => document.getElementById(id);
const sheet = $('sheet');
const frames = [...sheet.children];
const viewer = $('viewer');
const counter = $('counter');
const done = sheet.dataset.done === '1';
const acting = sheet.dataset.acting === '1'; // administrator działa w imieniu klienta
const person = sheet.dataset.person;
const limit = { value: Number(counter.dataset.limit) };
let count = Number(counter.dataset.count);
let current = null;
let toastTimer;
const viewerComment = $('viewer-comment');

function toast(text) {
    const el = $('toast');
    // okno <dialog> przykrywa całą stronę, więc komunikat musi trafić do jego środka
    (viewer.open ? viewer : document.body).append(el);
    el.textContent = text;
    el.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { el.hidden = true; }, 4500);
}

function render() {
    const left = limit.value - count;
    $('picked').textContent = count;
    if (!done) {
        $('left').textContent = Math.abs(left);
        $('left-label').textContent = left < 0 ? 'za dużo, odznacz nadmiar' : left === 0 ? `masz komplet: ${count} z ${limit.value}` : `zostało do wybrania z\u00a0${limit.value}`;
        counter.classList.toggle('is-full', left <= 0);
        $('submit').disabled = count === 0;
    }
    $('none-picked').hidden = !(sheet.classList.contains('only-picked') && count === 0);
    if (current) {
        const on = current.classList.contains('is-on');
        viewer.classList.toggle('is-on', on);
        $('viewer-pick').textContent = on ? 'Wybrane, cofnij' : 'Wybierz';
        $('viewer-pick').hidden = done;
        viewer.classList.toggle('has-comment', on && !!viewerComment);
        $('viewer-left').textContent = done ? '' : `Zostało: ${Math.max(0, left)}`;
    }
}

/* komentarze: zapisują się same chwilę po przerwaniu pisania */
const comments = new Map(); // kadr -> { saved, timer, job }
const commentUrl = sheet.dataset.comment;
const field = (frame) => frame.querySelector('.bubble textarea');

if (commentUrl) {
    for (const frame of frames) {
        comments.set(frame, { saved: field(frame).value, timer: 0, job: Promise.resolve(true) });
        labelWish(frame);
    }
}

/** Przycisk na zdjęciu zachęca do wpisania życzenia, a gdy już jest, pokazuje jego początek. */
function labelWish(frame) {
    const text = field(frame).value.trim();
    frame.classList.toggle('has-wish', text !== '');
    frame.querySelector('.wish span').textContent = text || 'Dopisz, jaka obróbka';
    frame.querySelector('.wish').setAttribute('aria-label', `${text ? 'Zmień opis obróbki' : 'Dopisz, jaka obróbka'}: ${frame.dataset.name}`);
}

function setState(frame, text) {
    frame.querySelector('.bubble-state').textContent = text;
    if (frame === current) $('viewer-state').textContent = text;
}

const isDirty = (frame) => frame.classList.contains('is-on') && field(frame).value !== comments.get(frame).saved;

/** Zapisy jednego zdjęcia idą po kolei, żeby starszy tekst nie nadpisał nowszego. Wynik: czy się udało. */
function saveComment(frame) {
    const c = comments.get(frame);
    clearTimeout(c.timer);
    c.job = c.job.then(async () => {
        if (!isDirty(frame)) return true;
        const text = field(frame).value;
        setState(frame, 'Zapisuję');
        try {
            const res = await fetch(commentUrl, {
                method: 'POST',
                keepalive: true, // zapis dokończy się nawet po zamknięciu karty
                headers: { 'X-CSRF': document.body.dataset.csrf },
                body: new URLSearchParams({ person, photo: frame.dataset.id, comment: text }),
            });
            if (!res.ok) throw new Error((await res.json()).error);
            c.saved = text;
            setState(frame, field(frame).value === text ? 'Zapisano' : '');
            return true;
        } catch (err) {
            setState(frame, 'Nie zapisano');
            toast(err instanceof TypeError || err instanceof SyntaxError ? 'Nie udało się zapisać komentarza. Sprawdź połączenie z internetem.' : err.message);
            return false;
        }
    });
    return c.job;
}

function typed(frame) {
    const c = comments.get(frame);
    setState(frame, '');
    labelWish(frame);
    clearTimeout(c.timer);
    c.timer = setTimeout(() => saveComment(frame), 800);
}

if (commentUrl) {
    sheet.addEventListener('input', (ev) => typed(ev.target.closest('.frame')));
    sheet.addEventListener('change', (ev) => saveComment(ev.target.closest('.frame')));
    sheet.addEventListener('focusout', (ev) => {
        if (ev.target.matches('.bubble textarea')) ev.target.closest('.frame').classList.remove('is-writing');
    });
    sheet.addEventListener('keydown', (ev) => {
        if (ev.key !== 'Escape' || !ev.target.matches('.bubble textarea')) return;
        ev.target.closest('.frame').querySelector('.wish').focus();
    });
    viewerComment.addEventListener('input', () => { field(current).value = viewerComment.value; typed(current); });
    viewerComment.addEventListener('change', () => { if (current) saveComment(current); });
    window.addEventListener('pagehide', () => frames.filter(isDirty).forEach(saveComment));
}

async function toggle(frame) {
    if (done || frame.classList.contains('is-busy')) return;
    const want = !frame.classList.contains('is-on');
    frame.classList.add('is-busy');
    try {
        const res = await fetch(sheet.dataset.toggle, {
            method: 'POST',
            headers: { 'X-CSRF': document.body.dataset.csrf },
            body: new URLSearchParams({ person, photo: frame.dataset.id, selected: want ? '1' : '0' }),
        });
        const data = await res.json();
        if (data.limit !== undefined) {
            limit.value = data.limit;
            count = data.count;
        }
        if (res.ok) {
            frame.classList.toggle('is-on', want);
            frame.classList.toggle('is-star', want && acting);
            frame.querySelector('.pick').removeAttribute('title');
            frame.querySelector('.pick').setAttribute('aria-pressed', want);
            if (commentUrl) {
                // cofnięcie wyboru kasuje komentarz na serwerze; po ponownym wybraniu wraca tekst z pola
                comments.get(frame).saved = '';
                setState(frame, '');
                if (want) saveComment(frame);
            }
        } else {
            toast(data.error);
        }
    } catch {
        toast('Nie udało się zapisać wyboru. Sprawdź połączenie z internetem i spróbuj ponownie.');
    } finally {
        frame.classList.remove('is-busy');
        render();
    }
}

/* podgląd */
const visible = () => frames.filter((f) => !sheet.classList.contains('only-picked') || f.classList.contains('is-on') || f === current);

function show(frame) {
    if (commentUrl && current && current !== frame) saveComment(current);
    current = frame;
    $('viewer-img').src = frame.dataset.preview;
    $('viewer-img').alt = frame.dataset.name;
    $('viewer-name').textContent = frame.dataset.name;
    if ($('viewer-download')) $('viewer-download').href = frame.querySelector('.download').href;
    if (commentUrl) {
        viewerComment.value = field(frame).value;
        $('viewer-state').textContent = '';
    }
    if (!viewer.open) viewer.showModal();
    const list = visible();
    const next = list[list.indexOf(frame) + 1];
    if (next) new Image().src = next.dataset.preview;
    render();
}

function step(dir) {
    const list = visible();
    show(list[(list.indexOf(current) + dir + list.length) % list.length]);
}

// Kliknięcie w zdjęcie przy otwartym polu ma tylko zamknąć pole, a nie cofnąć wybór
let closing = null;
document.addEventListener('pointerdown', () => { closing = sheet.querySelector('.is-writing'); }, true);

sheet.addEventListener('click', (ev) => {
    const frame = ev.target.closest('.frame');
    if (!frame) return;
    if (ev.target.closest('.zoom')) show(frame);
    else if (ev.target.closest('.wish')) {
        frame.classList.add('is-writing');
        field(frame).focus();
    } else if (ev.target.closest('.pick') && frame !== closing) toggle(frame);
});
$('prev').addEventListener('click', () => step(-1));
$('next').addEventListener('click', () => step(1));
$('close').addEventListener('click', () => viewer.close());
$('viewer-pick').addEventListener('click', () => toggle(current));
viewer.addEventListener('close', () => {
    if (commentUrl) saveComment(current);
    document.body.append($('toast'));
    current.scrollIntoView({ block: 'nearest' });
    current = null;
});
viewer.addEventListener('keydown', (ev) => {
    if (ev.target === viewerComment) return; // strzałki przesuwają wtedy kursor w tekście
    if (ev.key === 'ArrowLeft') step(-1);
    if (ev.key === 'ArrowRight') step(1);
});
let touch = null;
viewer.addEventListener('touchstart', (ev) => { touch = ev.touches.length === 1 && ev.target !== viewerComment ? ev.touches[0] : null; }, { passive: true });
viewer.addEventListener('touchend', (ev) => {
    if (!touch || (window.visualViewport && window.visualViewport.scale > 1.05)) return;
    const dx = ev.changedTouches[0].clientX - touch.clientX;
    const dy = ev.changedTouches[0].clientY - touch.clientY;
    if (Math.abs(dx) > 50 && Math.abs(dx) > 2 * Math.abs(dy)) step(dx < 0 ? 1 : -1);
});

$('filter').addEventListener('click', () => {
    const on = sheet.classList.toggle('only-picked');
    $('filter').setAttribute('aria-pressed', on);
    render();
});

$('submit-form')?.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const form = ev.currentTarget;
    const left = limit.value - count;
    const info = left > 0 ? `Wybrane: ${count} z ${limit.value}, można jeszcze dobrać ${left}.\n` : '';
    if (!confirm(`${info}${acting ? 'Wysłać wybór za klienta? Klient nie zmieni go już samodzielnie.' : 'Wysłać wybór? Potem nie zmienisz go samodzielnie.'}`)) return;
    $('submit').disabled = true;
    const saved = await Promise.all([...comments.keys()].map(saveComment));
    if (saved.every(Boolean)) HTMLFormElement.prototype.submit.call(form); // form.submit to tutaj przycisk o id "submit"
    else $('submit').disabled = false;
});

// Powrót przyciskiem „wstecz” mógłby pokazać nieaktualny licznik
window.addEventListener('pageshow', (ev) => { if (ev.persisted) location.reload(); });
render();
