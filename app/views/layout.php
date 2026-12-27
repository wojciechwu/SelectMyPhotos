<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e($title) ?></title>
    <link rel="icon" href="<?= e(asset('icon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('style.css')) ?>">
<?php if ($script): ?>
    <script src="<?= e(asset($script)) ?>" defer></script>
<?php endif ?>
</head>
<body data-csrf="<?= e($_SESSION['csrf']) ?>">
<?php if ($flash): ?>
    <p class="flash <?= $flash[1] ? 'flash-error' : '' ?>" role="<?= $flash[1] ? 'alert' : 'status' ?>"><?= e($flash[0]) ?></p>
<?php endif ?>
<?= $content ?>
<footer class="credit">Wykonanie galerii: <a href="https://netidea.pl" target="_blank" rel="noopener">Wojciech Wendt</a></footer>
</body>
</html>
