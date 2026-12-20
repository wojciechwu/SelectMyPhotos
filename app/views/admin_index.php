<header class="bar">
    <div class="bar-who"><strong>Galerie</strong></div>
    <a class="btn" href="<?= e(url('/admin/watermark')) ?>">Znak wodny</a>
    <form method="post" action="<?= e(url('/admin/logout')) ?>"><?= csrf_field() ?><button class="btn btn-quiet">Wyloguj</button></form>
</header>
<main class="admin">
    <form class="card inline-form" method="post" action="<?= e(url('/admin/galleries')) ?>">
        <?= csrf_field() ?>
        <div class="field grow">
            <label for="title">Nazwa nowej galerii</label>
            <input id="title" name="title" required maxlength="120" placeholder="np. Grill u Janka, lipiec">
        </div>
        <button class="btn btn-main">Utwórz galerię</button>
    </form>

<?php if (!$galleries): ?>
    <p class="empty">Nie masz jeszcze żadnej galerii. Wpisz nazwę powyżej, a potem dodaj zdjęcia i osoby.</p>
<?php endif ?>
    <ul class="galleries">
<?php foreach ($galleries as $g): ?>
        <li>
            <a href="<?= e(url("/admin/gallery/{$g['id']}")) ?>">
                <span class="cover"><?php if ($g['cover']): ?><img src="<?= e(url("/photo/{$g['cover']}/thumb")) ?>" alt="" loading="lazy"><?php endif ?></span>
                <strong><?= e($g['title']) ?></strong>
                <span class="meta"><?= photos_count((int) $g['photos']) ?><?= $g['active'] ? '' : ' · zamknięta' ?></span>
                <span class="meta"><?= $g['people'] ? "Wybór wysłany: {$g['submitted']} z {$g['people']}" : 'Brak osób' ?></span>
            </a>
        </li>
<?php endforeach ?>
    </ul>

    <details class="box-edit">
        <summary><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 11h12v9H6z M8.5 11V8a3.5 3.5 0 0 1 7 0v3"/></svg><span><strong>Hasło administratora</strong><small class="when-closed">Kliknij, aby zmienić</small><small class="when-open">Kliknij, aby zwinąć</small></span></summary>
        <form class="stack" method="post" action="<?= e(url('/admin/password')) ?>">
            <?= csrf_field() ?>
            <label>Obecne hasło <input name="current" type="password" required autocomplete="current-password"></label>
            <label>Nowe hasło (co najmniej 10 znaków) <input name="password" type="password" required minlength="10" autocomplete="new-password"></label>
            <label>Powtórz nowe hasło <input name="password2" type="password" required minlength="10" autocomplete="new-password"></label>
            <button class="btn">Zmień hasło</button>
        </form>
    </details>
</main>
