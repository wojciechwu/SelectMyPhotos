<?php $files = implode("\n", array_column($photos, 'name'));
$withComments = comments_text($photos); ?>
<header class="bar">
    <a class="btn bar-back" href="<?= e(url("/admin/gallery/{$gallery['id']}")) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12H5M11 6l-6 6 6 6"/></svg>Wróć do galerii</a>
    <div class="bar-who">
        <span>Galeria „<?= e($gallery['title']) ?>”</span>
        <strong>Edytujesz klienta: <?= e($person['name']) ?></strong>
    </div>
    <div class="counter"><b><?= count($photos) ?></b> <span>wybrane z <?= $person['max_photos'] ?></span></div>
</header>
<main class="admin">
    <form class="note note-row" method="post" action="<?= e(url("/admin/person/{$person['id']}/enter")) ?>">
        <?= csrf_field() ?>
        <button class="btn btn-main">Wejdź jako klient</button>
        <span>Zobaczysz galerię tak jak ta osoba i możesz zmienić jej wybór lub zaproponować zdjęcia.</span>
    </form>
    <details class="box-edit">
        <summary><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20l1-4.5L16.5 4 20 7.5 8.5 19z M14 6.5l3.5 3.5"/></svg><span><strong>Uprawnienia, limit i hasło</strong><small class="when-closed">Kliknij, aby zmienić</small><small class="when-open">Kliknij, aby zwinąć</small></span></summary>
        <form class="stack" method="post" action="<?= e(url("/admin/person/{$person['id']}/update")) ?>">
            <?= csrf_field() ?>
            <label>Imię <input name="name" required maxlength="80" value="<?= e($person['name']) ?>"></label>
            <label>Limit zdjęć <input name="limit" type="number" min="1" required value="<?= $person['max_photos'] ?>"></label>
            <label>Hasło <input name="password" required minlength="6" maxlength="100" autocomplete="off" value="<?= e(decrypt($person['pass_enc'])) ?>"></label>
            <label class="check"><input type="checkbox" name="can_comment" <?= $person['can_comment'] ? 'checked' : '' ?>> Może komentować wybrane zdjęcia</label>
            <label class="check"><input type="checkbox" name="can_download" <?= $person['can_download'] ? 'checked' : '' ?>> Może pobierać wszystkie zdjęcia w pełnej rozdzielczości</label>
<?php if ($wm && $gallery['watermark']): ?>
            <p class="meta">Znak wodny jest włączony dla wszystkich osób w tej galerii.</p>
<?php elseif ($wm): ?>
            <input type="hidden" name="watermark_shown" value="1">
            <label class="check"><input type="checkbox" name="watermark" <?= $person['watermark'] ? 'checked' : '' ?>> Widzi zdjęcia ze znakiem wodnym</label>
<?php endif ?>
            <button class="btn">Zapisz zmiany</button>
        </form>
        <form method="post" action="<?= e(url("/admin/person/{$person['id']}/delete")) ?>" data-confirm="Usunąć osobę <?= e($person['name']) ?> razem z jej wyborem?">
            <?= csrf_field() ?>
            <button class="btn btn-danger">Usuń osobę</button>
        </form>
    </details>

<?php if ($person['submitted_at']): ?>
    <form class="note note-row" method="post" action="<?= e(url("/admin/person/{$person['id']}/unlock")) ?>">
        <?= csrf_field() ?>
        <span><span class="status status-done">Wybór wysłany</span> <?= when($person['submitted_at']) ?></span>
        <button class="btn">Odblokuj wybór</button>
    </form>
<?php else: ?>
    <p class="note">Wybór jeszcze trwa, więc ta lista może się zmienić.</p>
<?php endif ?>

<?php if ($photos): ?>
    <section class="card">
        <h2>Lista plików</h2>
        <textarea class="files" readonly rows="<?= min(12, count($photos)) ?>" aria-label="Nazwy wybranych plików"><?= e($files) ?></textarea>
        <div class="row-actions">
            <button class="btn" type="button" data-copy="<?= e($files) ?>">Kopiuj listę</button>
<?php if ($withComments !== ''): ?>
            <button class="btn" type="button" data-copy="<?= e($withComments) ?>">Kopiuj z komentarzami</button>
<?php endif ?>
            <a class="btn" href="<?= e(url("/admin/person/{$person['id']}/zip")) ?>">Pobierz oryginały (ZIP)</a>
            <a class="btn" href="<?= e(url("/admin/person/{$person['id']}/csv")) ?>">Pobierz listę (CSV)</a>
        </div>
    </section>
    <section>
        <h2>Wybrane zdjęcia</h2>
        <ul class="sheet sheet-small">
<?php foreach ($photos as $photo): ?>
            <li class="frame" style="--r:<?= round($photo['width'] / $photo['height'], 4) ?>">
                <a class="pick" href="<?= e(url("/photo/{$photo['id']}/preview")) ?>" target="_blank"><img src="<?= e(url("/photo/{$photo['id']}/thumb")) ?>" alt="<?= e($photo['name']) ?>" loading="lazy" width="<?= $photo['width'] ?>" height="<?= $photo['height'] ?>"></a>
                <span class="caption"><?= e($photo['name']) ?><?php if ($photo['by_admin']): ?> <span class="star" role="img" aria-label="Zaznaczone przez Ciebie" title="Zaznaczone przez Ciebie"></span><?php endif ?><?php if ($photo['comment'] !== ''): ?><q><?= e($photo['comment']) ?></q><?php endif ?></span>
            </li>
<?php endforeach ?>
        </ul>
    </section>
<?php else: ?>
    <p class="empty">Brak wybranych zdjęć.</p>
<?php endif ?>
</main>
