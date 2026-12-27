<p><a href="<?= e(url('/admin')) ?>">Wszystkie galerie</a></p>
<h1><?= e($gallery['title']) ?></h1>

<h2>Klient</h2>
<?php if (!$person): ?>
<form method="post" action="<?= e(url("/admin/gallery/{$gallery['id']}/people")) ?>">
    <?= csrf_field() ?>
    <label>Imię <input name="name" required maxlength="80" autocomplete="off"></label>
    <label>Limit zdjęć <input name="limit" type="number" min="1" required value="10"></label>
    <button>Dodaj klienta</button>
</form>
<?php else: ?>
<table>
    <tr><th>Imię</th><td><?= e($person['name']) ?></td></tr>
    <tr><th>Link</th><td><?= e(full_url("/g/{$gallery['slug']}")) ?></td></tr>
    <tr><th>Hasło</th><td><?= e(decrypt($person['pass_enc'])) ?></td></tr>
    <tr><th>Wybrane</th><td><?= count($picked) ?> z <?= $person['max_photos'] ?></td></tr>
    <tr><th>Stan</th><td><?= $person['submitted_at'] ? 'Wybór wysłany ' . when((int) $person['submitted_at']) : 'Wybór jeszcze trwa' ?></td></tr>
</table>
<?php if ($picked): ?>
<label>Wybrane pliki <textarea readonly rows="<?= min(12, count($picked)) ?>"><?= e(implode("\n", array_column($picked, 'name'))) ?></textarea></label>
<?php endif ?>
<form method="post" action="<?= e(url("/admin/person/{$person['id']}/delete")) ?>" data-confirm="Usunąć klienta razem z jego wyborem?"><?= csrf_field() ?><button>Usuń klienta</button></form>
<?php endif ?>

<h2>Zdjęcia (<?= count($photos) ?>)</h2>
<div id="upload-form" data-upload="<?= e(url("/admin/gallery/{$gallery['id']}/upload")) ?>">
    <label>Dodaj zdjęcia (JPG) <input type="file" id="files" multiple accept="image/jpeg"></label>
</div>
<div id="upload" hidden>
    <progress id="upload-bar" value="0" max="1"></progress>
    <p id="upload-text" role="status"></p>
    <ul id="upload-errors"></ul>
</div>
<ul class="photos">
<?php foreach ($photos as $photo): ?>
    <li>
        <img src="<?= e(url("/photo/{$photo['id']}/thumb")) ?>" alt="" loading="lazy">
        <span><?= e($photo['name']) ?></span>
        <button type="button" data-delete="<?= e(url("/admin/photo/{$photo['id']}/delete")) ?>" data-question="<?= e("Usunąć zdjęcie {$photo['name']}?") ?>">Usuń</button>
    </li>
<?php endforeach ?>
</ul>

<h2>Usuwanie galerii</h2>
<form method="post" action="<?= e(url("/admin/gallery/{$gallery['id']}/delete")) ?>" data-confirm="Usunąć całą galerię razem ze zdjęciami i wyborem? Tego nie da się cofnąć.">
    <?= csrf_field() ?>
    <button>Usuń galerię</button>
</form>
