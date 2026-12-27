<main>
    <p><?= e($message) ?></p>
<?php if (!empty($adminLink)): ?>
    <p><a href="<?= e(url('/admin')) ?>">Panel administratora</a></p>
<?php endif ?>
</main>
