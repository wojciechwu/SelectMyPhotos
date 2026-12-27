<h1>Galerie</h1>
<form method="post" action="<?= e(url('/admin/galleries')) ?>">
    <?= csrf_field() ?>
    <label>Nazwa nowej galerii <input name="title" required maxlength="120"></label>
    <button>Utwórz galerię</button>
</form>
<?php if (!$galleries): ?>
<p>Nie masz jeszcze żadnej galerii.</p>
<?php endif ?>
<ul>
<?php foreach ($galleries as $g): ?>
    <li><a href="<?= e(url("/admin/gallery/{$g['id']}")) ?>"><?= e($g['title']) ?></a>, <?= photos_count((int) $g['photos']) ?><?= $g['submitted'] ? ', wybór wysłany' : '' ?></li>
<?php endforeach ?>
</ul>
<form method="post" action="<?= e(url('/admin/logout')) ?>"><?= csrf_field() ?><button>Wyloguj</button></form>
