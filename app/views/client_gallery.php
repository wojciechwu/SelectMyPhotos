<?php
$count = count($selected);
$limit = (int) $person['max_photos'];
$acting = $person['acting']; // administrator działa w imieniu tej osoby
$done = $person['submitted_at'] && !$acting;
$hasStars = (bool) array_filter(array_column($selected, 'by_admin'));
$canComment = (bool) $person['can_comment'];
$canDownload = (bool) $person['can_download'];
$base = url("/g/{$gallery['slug']}");
?>
<header class="bar <?= $acting ? 'bar-acting' : '' ?>" id="bar">
    <div class="bar-who">
<?php if ($acting): ?>
        <span>Działasz jako klient</span>
        <strong><?= e($person['name']) ?></strong>
<?php else: ?>
        <strong><?= e($person['name']) ?></strong>
        <span><?= e($gallery['title']) ?></span>
<?php endif ?>
    </div>
    <div class="counter" id="counter" data-count="<?= $count ?>" data-limit="<?= $limit ?>" aria-live="polite">
<?php if ($done): ?>
        <b><?= $count ?></b> <span>Wybór wysłany</span>
<?php else: ?>
        <b id="left"><?= max(0, $limit - $count) ?></b>
        <span id="left-label">zostało do wybrania z&nbsp;<?= $limit ?></span>
<?php endif ?>
    </div>
    <div class="bar-actions">
        <button class="btn" id="filter" type="button" aria-pressed="false">Tylko wybrane (<span id="picked"><?= $count ?></span>)</button>
<?php if (!$person['submitted_at']): ?>
        <form method="post" action="<?= e("$base/submit") ?>" id="submit-form">
            <?= csrf_field() ?>
            <input type="hidden" name="person" value="<?= $person['id'] ?>">
            <button class="btn btn-main" id="submit" <?= $count ? '' : 'disabled' ?>>Wyślij wybór</button>
        </form>
<?php endif ?>
        <form method="post" action="<?= e("$base/logout") ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="person" value="<?= $person['id'] ?>">
            <button class="btn <?= $acting ? '' : 'btn-quiet' ?>"><?= $acting ? 'Wróć do panelu' : 'Wyloguj' ?></button>
        </form>
    </div>
</header>

<main class="client">
<?php if ($acting): ?>
    <p class="note note-edit">
        <strong>Zmieniasz wybór w imieniu: <?= e($person['name']) ?>.</strong> Zmiany zapisują się od razu.
        Zdjęcia, które tu zaznaczysz, dostaną gwiazdkę <span class="star" aria-hidden="true"></span>, żeby było wiadomo, że to Twój wybór.
        <?= $person['submitted_at'] ? 'Wybór jest już wysłany i taki pozostanie.' : 'Przycisku „Wyślij wybór” użyj tylko wtedy, gdy klient zatwierdził wybór, np. przez telefon.' ?>
    </p>
<?php elseif ($done): ?>
    <p class="note">Twój wybór (<?= photos_count($count) ?>) jest już u fotografa. Jeśli chcesz coś zmienić, poproś o odblokowanie wyboru.</p>
<?php else: ?>
    <p class="note">
        <?php if ($gallery['description'] !== ''): ?><?= nl2br(e($gallery['description'])) ?><br><?php endif ?>
        Kliknij zdjęcie, aby je wybrać. Drugie kliknięcie cofa wybór. Wszystko zapisuje się od razu, więc możesz wrócić tu później. Na koniec kliknij „Wyślij wybór”.
    </p>
<?php if ($hasStars): ?>
    <p class="note note-edit"><span class="star" aria-hidden="true"></span> <strong>Zdjęcia z gwiazdką zostały zaznaczone przeze mnie.</strong> Możesz je zostawić albo odznaczyć i wybrać inne.</p>
<?php endif ?>
<?php if ($canComment): ?>
    <p class="note note-edit"><strong>Do każdego wybranego zdjęcia możesz dopisać, jakiej chcesz obróbki.</strong> Jeśli nic nie wpiszesz, zdajesz się na mój gust i moje pomysły.</p>
<?php endif ?>
<?php endif ?>
<?php if (!$photos): ?>
    <p class="empty">W tej galerii nie ma jeszcze zdjęć. Zajrzyj tu później.</p>
<?php endif ?>
    <p class="empty" id="none-picked" hidden>Nie masz jeszcze wybranych zdjęć.</p>
    <ul class="sheet <?= $canComment ? 'can-comment' : '' ?>" id="sheet" data-comment="<?= $canComment && !$done ? e("$base/comment") : '' ?>" data-toggle="<?= e("$base/toggle") ?>" data-done="<?= $done ? 1 : 0 ?>" data-person="<?= $person['id'] ?>" data-acting="<?= $acting ? 1 : 0 ?>">
<?php foreach ($photos as $photo): $on = isset($selected[$photo['id']]); $comment = $selected[$photo['id']]['comment'] ?? ''; $star = !$done && !empty($selected[$photo['id']]['by_admin']); $ratio = round($photo['width'] / $photo['height'], 4); ?>
        <li class="frame <?= $on ? 'is-on' : '' ?> <?= $star ? 'is-star' : '' ?>" style="--r:<?= $ratio ?>" data-id="<?= $photo['id'] ?>" data-preview="<?= e(url("/photo/{$photo['id']}/preview") . "?k=$version") ?>" data-name="<?= e($photo['name']) ?>">
            <button class="pick" type="button" aria-pressed="<?= $on ? 'true' : 'false' ?>" aria-label="Wybierz <?= e($photo['name']) ?>" <?= $star ? 'title="Zaznaczone przez fotografa"' : '' ?> <?= $done ? 'disabled' : '' ?>>
                <img src="<?= e(url("/photo/{$photo['id']}/thumb") . "?k=$version") ?>" alt="" loading="lazy" width="<?= $photo['width'] ?>" height="<?= $photo['height'] ?>">
            </button>
            <button class="zoom" type="button" aria-label="Powiększ <?= e($photo['name']) ?>" title="Powiększ">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 4H4v5M15 4h5v5M9 20H4v-5M15 20h5v-5"/></svg>
            </button>
<?php if ($canDownload): ?>
            <a class="zoom download" href="<?= e("$base/download/{$photo['id']}") ?>" download aria-label="Pobierz <?= e($photo['name']) ?>" title="Pobierz w pełnej rozdzielczości">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11M7 10.5l5 5 5-5M5 20h14"/></svg>
            </a>
<?php endif ?>
<?php if ($canComment && !$done): ?>
            <button class="wish" type="button">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v11h-9l-5 4v-4H4z"/></svg>
                <span>Dopisz, jaka obróbka</span>
            </button>
            <div class="bubble">
                <textarea rows="2" maxlength="500" placeholder="Jaka obróbka? Np. ciepła, chłodna, mroczna" aria-label="Komentarz do <?= e($photo['name']) ?>"><?= e($comment) ?></textarea>
                <span class="bubble-state" role="status"></span>
            </div>
<?php elseif ($comment !== ''): ?>
            <p class="bubble bubble-read"><?= nl2br(e($comment)) ?></p>
<?php endif ?>
        </li>
<?php endforeach ?>
    </ul>
</main>

<dialog class="viewer" id="viewer" aria-label="Podgląd zdjęcia">
    <img id="viewer-img" alt="">
    <button class="viewer-btn viewer-prev" id="prev" type="button" aria-label="Poprzednie zdjęcie"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
    <button class="viewer-btn viewer-next" id="next" type="button" aria-label="Następne zdjęcie"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
    <button class="viewer-btn viewer-close" id="close" type="button" aria-label="Zamknij podgląd"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
<?php if ($canDownload): ?>
    <a class="viewer-btn viewer-download" id="viewer-download" download aria-label="Pobierz w pełnej rozdzielczości" title="Pobierz w pełnej rozdzielczości"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11M7 10.5l5 5 5-5M5 20h14"/></svg></a>
<?php endif ?>
<?php if ($canComment && !$done): ?>
    <div class="viewer-comment">
        <textarea id="viewer-comment" rows="2" maxlength="500" placeholder="Jaka obróbka? Np. ciepła, chłodna, mroczna" aria-label="Komentarz do zdjęcia"></textarea>
        <span class="bubble-state" id="viewer-state" role="status"></span>
    </div>
<?php endif ?>
    <div class="viewer-foot">
        <span id="viewer-name"></span>
        <button class="btn" id="viewer-pick" type="button">Wybierz</button>
        <span id="viewer-left"></span>
    </div>
</dialog>
<p class="toast" id="toast" role="alert" hidden></p>
