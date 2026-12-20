<main class="gate">
    <h1><?= $setup ? 'Ustaw hasło administratora' : 'Panel administratora' ?></h1>
    <form method="post" action="<?= e(url('/admin/login')) ?>">
        <?= csrf_field() ?>
        <label for="password"><?= $setup ? 'Nowe hasło (co najmniej 10 znaków)' : 'Hasło' ?></label>
        <input id="password" name="password" type="password" required autofocus <?= $setup ? 'minlength="10" autocomplete="new-password"' : 'autocomplete="current-password"' ?>>
<?php if ($setup): ?>
        <label for="password2">Powtórz hasło</label>
        <input id="password2" name="password2" type="password" required minlength="10" autocomplete="new-password">
<?php endif ?>
        <button class="btn btn-main"><?= $setup ? 'Zapisz i wejdź' : 'Zaloguj' ?></button>
    </form>
</main>
