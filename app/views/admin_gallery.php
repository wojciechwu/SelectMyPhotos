<?php $link = full_url("/g/{$gallery['slug']}"); ?>
<header class="bar">
    <a class="btn bar-back" href="<?= e(url('/admin')) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12H5M11 6l-6 6 6 6"/></svg>Wszystkie galerie</a>
    <div class="bar-who">
        <strong><?= e($gallery['title']) ?></strong>
    </div>
<?php if (!$gallery['active']): ?>
    <span class="status">Zamknięta, nikt nie może wejść</span>
<?php endif ?>
</header>
<main class="admin">
    <section class="card">
        <h2>Osoby i ich wybór</h2>
<?php if ($people): ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Osoba</th><th>Hasło</th><th>Wybrane</th><th>Może też</th><th>Stan</th><th><span class="sr">Działania</span></th></tr></thead>
            <tbody>
<?php foreach ($people as $p): $pass = decrypt($p['pass_enc']); ?>
                <tr>
                    <td><a href="<?= e(url("/admin/person/{$p['id']}")) ?>"><strong><?= e($p['name']) ?></strong></a></td>
                    <td><code><?= e($pass) ?></code></td>
                    <td class="num"><progress max="<?= $p['max_photos'] ?>" value="<?= min($p['picked'], $p['max_photos']) ?>" aria-hidden="true"></progress> <?= $p['picked'] ?> z <?= $p['max_photos'] ?></td>
                    <td><?= implode('<br>', array_keys(array_filter(['komentować' => $p['can_comment'], 'pobierać' => $p['can_download']]))) ?: '<span class="meta">tylko wybierać</span>' ?></td>
                    <td><?php
                        if ($p['submitted_at']) {
                            echo '<span class="status status-done">Wysłany</span> <span class="meta">' . when($p['submitted_at']) . '</span>';
                        } elseif ($p['last_seen']) {
                            echo 'W trakcie <span class="meta">ostatnio ' . when($p['last_seen']) . '</span>';
                        } else {
                            echo '<span class="meta">Jeszcze bez wizyty</span>';
                        }
                    ?></td>
                    <td><div class="row-actions">
                        <button class="btn" type="button" data-copy="<?= e("Cześć! Tu są zdjęcia „{$gallery['title']}”:\n$link\nHasło: $pass\nLimit do wybrania: " . photos_count((int) $p['max_photos']) . '.') ?>">Kopiuj zaproszenie</button>
                        <a class="btn" href="<?= e(url("/admin/person/{$p['id']}")) ?>">Lista zdjęć</a>
                        <form method="post" action="<?= e(url("/admin/person/{$p['id']}/enter")) ?>"><?= csrf_field() ?><button class="btn" title="Otwórz galerię jako ta osoba i zmień jej wybór">Wejdź jako klient</button></form>
                    </div></td>
                </tr>
<?php endforeach ?>
            </tbody>
        </table>
        </div>
<?php else: ?>
        <p class="empty">Dodaj pierwszą osobę. Każda dostaje własne hasło i własny limit zdjęć.</p>
<?php endif ?>
        <p class="meta">Link do galerii, ten sam dla wszystkich: <code><?= e($link) ?></code> <button class="btn btn-quiet" type="button" data-copy="<?= e($link) ?>">Kopiuj link</button></p>
    </section>

    <section class="card">
        <h2>Dodawanie osoby do galerii</h2>
        <form class="inline-form" method="post" action="<?= e(url("/admin/gallery/{$gallery['id']}/people")) ?>">
            <?= csrf_field() ?>
            <div class="field grow"><label for="p-name">Imię</label><input id="p-name" name="name" required maxlength="80" autocomplete="off"></div>
            <div class="field small"><label for="p-limit">Limit zdjęć</label><input id="p-limit" name="limit" type="number" min="1" required value="10"></div>
            <div class="field"><label for="p-pass">Hasło (puste = wylosuj)</label><input id="p-pass" name="password" minlength="6" maxlength="100" autocomplete="off"></div>
            <button class="btn btn-main">Dodaj osobę</button>
            <div class="checks">
                <label class="check"><input type="checkbox" name="can_comment"> Może komentować wybrane zdjęcia</label>
                <label class="check"><input type="checkbox" name="can_download"> Może pobierać wszystkie zdjęcia w pełnej rozdzielczości</label>
<?php if ($wm && !$gallery['watermark']): ?>
                <label class="check"><input type="checkbox" name="watermark"> Widzi zdjęcia ze znakiem wodnym</label>
<?php endif ?>
            </div>
        </form>
    </section>

    <section class="card">
        <h2>Znak wodny</h2>
<?php if (!$wm): ?>
        <p class="note-row">
            <span>Może to być Twoje logo z pliku SVG lub PNG albo napis.</span>
            <a class="btn" href="<?= e(url("/admin/watermark?galeria={$gallery['id']}")) ?>">Przygotuj znak wodny</a>
        </p>
<?php else: ?>
        <div class="wm-scope">
            <a class="wm-thumb" href="<?= e(url("/admin/watermark?galeria={$gallery['id']}")) ?>">
                <img src="<?= e(url('/admin/watermark/image') . '?v=' . $wm['version']) ?>" alt="Obecny znak wodny">
                <span>Zmień znak lub jego miejsce</span>
            </a>
            <form method="post" action="<?= e(url("/admin/gallery/{$gallery['id']}/watermark")) ?>">
                <?= csrf_field() ?>
                <p class="meta">Kto ma widzieć zdjęcia ze znakiem wodnym?</p>
                <label class="check"><input type="checkbox" name="all" id="wm-all" <?= $gallery['watermark'] ? 'checked' : '' ?>> <strong>Wszyscy w tej galerii</strong></label>
<?php if ($people): ?>
                <fieldset id="wm-people" <?= $gallery['watermark'] ? 'disabled' : '' ?>>
                    <legend class="meta">albo tylko wybrane osoby:</legend>
                    <div class="checks">
<?php foreach ($people as $p): ?>
                        <label class="check"><input type="checkbox" name="people[]" value="<?= $p['id'] ?>" <?= $p['watermark'] ? 'checked' : '' ?>> <?= e($p['name']) ?></label>
<?php endforeach ?>
                    </div>
                </fieldset>
<?php endif ?>
                <button class="btn btn-main">Zapisz</button>
            </form>
        </div>
<?php endif ?>
    </section>

    <section>
        <h2>Zdjęcia <span class="meta"><?= count($photos) ?></span></h2>
        <label class="drop" id="drop" data-upload="<?= e(url("/admin/gallery/{$gallery['id']}/upload")) ?>">
            <input type="file" id="files" multiple accept="image/jpeg,image/png,image/webp">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V5M7 9.5l5-5 5 5M5 20h14"/></svg>
            <strong>Przeciągnij tu zdjęcia lub kliknij, aby je wskazać</strong>
            <span class="meta">JPG, PNG lub WebP, dowolna liczba naraz</span>
        </label>
        <div id="upload" hidden>
            <progress id="upload-bar" value="0" max="1"></progress>
            <p id="upload-text" role="status"></p>
            <ul id="upload-errors" class="errors"></ul>
        </div>
        <ul class="sheet sheet-small">
<?php foreach ($photos as $photo): $who = $pickedBy[$photo['id']] ?? []; ?>
            <li class="frame <?= $who ? 'is-on' : '' ?>" style="--r:<?= round($photo['width'] / $photo['height'], 4) ?>">
                <a class="pick" href="<?= e(url("/photo/{$photo['id']}/preview")) ?>" target="_blank"><img src="<?= e(url("/photo/{$photo['id']}/thumb")) ?>" alt="<?= e($photo['name']) ?>" loading="lazy" width="<?= $photo['width'] ?>" height="<?= $photo['height'] ?>"></a>
                <button class="zoom" type="button" title="Usuń zdjęcie" aria-label="Usuń <?= e($photo['name']) ?>" data-delete="<?= e(url("/admin/photo/{$photo['id']}/delete")) ?>" data-question="<?= e("Usunąć zdjęcie {$photo['name']}?" . ($who ? ' Wybrane przez: ' . implode(', ', array_column($who, 'name')) . '.' : '')) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
                <span class="caption"><?= e($photo['name']) ?><?php foreach ($who as $w): ?><b><?= e($w['name']) ?></b><?php if ($w['comment'] !== ''): ?><q><?= e($w['comment']) ?></q><?php endif ?><?php endforeach ?></span>
            </li>
<?php endforeach ?>
        </ul>
    </section>

    <details class="box-edit">
        <summary><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20l1-4.5L16.5 4 20 7.5 8.5 19z M14 6.5l3.5 3.5"/></svg><span><strong>Ustawienia galerii</strong><small class="when-closed">Kliknij, aby zmienić</small><small class="when-open">Kliknij, aby zwinąć</small></span></summary>
        <form class="stack" method="post" action="<?= e(url("/admin/gallery/{$gallery['id']}/update")) ?>">
            <?= csrf_field() ?>
            <label>Nazwa <input name="title" required maxlength="120" value="<?= e($gallery['title']) ?>"></label>
            <label>Wiadomość nad zdjęciami (opcjonalnie) <textarea name="description" rows="3" maxlength="1000"><?= e($gallery['description']) ?></textarea></label>
            <label class="check"><input type="checkbox" name="active" <?= $gallery['active'] ? 'checked' : '' ?>> Galeria otwarta dla osób z hasłem</label>
            <button class="btn">Zapisz ustawienia</button>
        </form>
        <form method="post" action="<?= e(url("/admin/gallery/{$gallery['id']}/delete")) ?>" data-confirm="Usunąć całą galerię „<?= e($gallery['title']) ?>” razem ze zdjęciami i wyborami? Tego nie da się cofnąć.">
            <?= csrf_field() ?>
            <button class="btn btn-danger">Usuń galerię</button>
        </form>
    </details>
</main>
