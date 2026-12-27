<?php
$count = count($selected);
$limit = (int) $person['max_photos'];
$done = (bool) $person['submitted_at'];
$base = url("/g/{$gallery['slug']}");
?>
<h1><?= e($gallery['title']) ?></h1>
<?php if ($done): ?>
<p>Twój wybór (<?= photos_count($count) ?>) jest już u fotografa. Jeśli chcesz coś zmienić, skontaktuj się z nim.</p>
<?php else: ?>
<p>Kliknij zdjęcie, aby je wybrać. Drugie kliknięcie cofa wybór. Na koniec kliknij „Wyślij wybór”.</p>
<?php endif ?>
<div class="panel">
    <span aria-live="polite">Wybrane: <b id="count"><?= $count ?></b> z <?= $limit ?></span>
<?php if (!$done): ?>
    <form method="post" action="<?= e("$base/submit") ?>" data-confirm="Wysłać wybór? Potem nie zmienisz go samodzielnie.">
        <?= csrf_field() ?>
        <input type="hidden" name="person" value="<?= $person['id'] ?>">
        <button id="send" <?= $count ? '' : 'disabled' ?>>Wyślij wybór</button>
    </form>
<?php endif ?>
    <form method="post" action="<?= e("$base/logout") ?>"><?= csrf_field() ?><button>Wyloguj</button></form>
</div>
<?php if (!$photos): ?>
<p>W tej galerii nie ma jeszcze zdjęć.</p>
<?php endif ?>
<ul class="photos" id="photos" data-toggle="<?= e("$base/toggle") ?>" data-person="<?= $person['id'] ?>">
<?php foreach ($photos as $photo): $on = in_array($photo['id'], $selected); ?>
    <li class="<?= $on ? 'is-on' : '' ?>">
        <button class="pick" type="button" data-id="<?= $photo['id'] ?>" aria-pressed="<?= $on ? 'true' : 'false' ?>" aria-label="Wybierz <?= e($photo['name']) ?>" <?= $done ? 'disabled' : '' ?>><img src="<?= e(url("/photo/{$photo['id']}/thumb")) ?>" alt="" loading="lazy"></button>
        <span><?= e($photo['name']) ?></span>
    </li>
<?php endforeach ?>
</ul>
