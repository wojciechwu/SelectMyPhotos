'use strict';

const list = document.getElementById('photos');

list.addEventListener('click', async (ev) => {
    const button = ev.target.closest('.pick');
    if (!button || button.dataset.busy) return;
    const want = button.getAttribute('aria-pressed') !== 'true';
    button.dataset.busy = '1';
    try {
        const res = await fetch(list.dataset.toggle, {
            method: 'POST',
            headers: { 'X-CSRF': document.body.dataset.csrf },
            body: new URLSearchParams({ person: list.dataset.person, photo: button.dataset.id, selected: want ? '1' : '0' }),
        });
        const data = await res.json();
        if (data.count !== undefined) {
            document.getElementById('count').textContent = data.count;
            document.getElementById('send').disabled = data.count === 0;
        }
        if (res.ok) {
            button.setAttribute('aria-pressed', want);
            button.closest('li').classList.toggle('is-on', want);
        } else {
            alert(data.error);
        }
    } catch {
        alert('Nie udało się zapisać wyboru. Sprawdź połączenie z internetem i spróbuj ponownie.');
    } finally {
        delete button.dataset.busy;
    }
});

document.addEventListener('submit', (ev) => {
    const question = ev.target.dataset.confirm;
    if (question && !confirm(question)) ev.preventDefault();
});

// Powrót przyciskiem „wstecz” mógłby pokazać nieaktualny licznik
window.addEventListener('pageshow', (ev) => { if (ev.persisted) location.reload(); });
