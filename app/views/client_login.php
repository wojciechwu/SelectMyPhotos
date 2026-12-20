<main class="gate">
    <h1><?= e($gallery['title']) ?></h1>
    <form method="post" action="<?= e(url("/g/{$gallery['slug']}/login")) ?>">
        <?= csrf_field() ?>
        <label for="password">Twoje hasło do galerii</label>
        <input id="password" name="password" type="password" required autofocus autocomplete="current-password" autocapitalize="none">
        <button class="btn btn-main">Zobacz zdjęcia</button>
    </form>
</main>
