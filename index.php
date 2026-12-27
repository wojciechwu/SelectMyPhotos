<?php
declare(strict_types=1);

// Wbudowany serwer PHP (php -S): pliki statyczne oddaje sam.
if (PHP_SAPI === 'cli-server' && preg_match('~^/assets/[\w.-]+$~', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/images.php';
require __DIR__ . '/app/client.php';
require __DIR__ . '/app/admin.php';

// Baza z innej wersji skryptu może mieć ustawienia (np. znak wodny), których ta wersja nie zna, więc jej nie otwieramy.
if ((int) db()->query('PRAGMA user_version')->fetchColumn() > 1) {
    fail(503, 'Folder storage pochodzi z innej wersji skryptu. Przywróć poprzednie pliki albo zainstaluj tę wersję w osobnym folderze.');
}

$routes = [
    ['GET',  '/', 'home'],
    ['GET',  '/photo/(\d+)/(thumb)', 'photo_file'],

    ['GET',  '/g/([a-z0-9]+)', 'client_gallery'],
    ['POST', '/g/([a-z0-9]+)/login', 'client_login'],
    ['POST', '/g/([a-z0-9]+)/logout', 'client_logout'],
    ['POST', '/g/([a-z0-9]+)/toggle', 'client_toggle'],
    ['POST', '/g/([a-z0-9]+)/submit', 'client_submit'],

    ['GET',  '/admin', 'admin_index'],
    ['GET',  '/admin/login', 'admin_login_form'],
    ['POST', '/admin/login', 'admin_login'],
    ['POST', '/admin/logout', 'admin_logout'],
    ['POST', '/admin/galleries', 'admin_gallery_create'],
    ['GET',  '/admin/gallery/(\d+)', 'admin_gallery'],
    ['POST', '/admin/gallery/(\d+)/delete', 'admin_gallery_delete'],
    ['POST', '/admin/gallery/(\d+)/upload', 'admin_upload'],
    ['POST', '/admin/gallery/(\d+)/people', 'admin_person_create'],
    ['POST', '/admin/person/(\d+)/delete', 'admin_person_delete'],
    ['POST', '/admin/photo/(\d+)/delete', 'admin_photo_delete'],
];

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
if (BASE !== '' && str_starts_with($path, BASE)) {
    $path = substr($path, strlen(BASE));
}
$path = '/' . trim($path, '/');
$method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];

foreach ($routes as [$verb, $pattern, $handler]) {
    if ($verb === $method && preg_match("~^$pattern$~D", $path, $m)) {
        if ($method === 'POST') {
            check_csrf();
        }
        $handler(...array_slice($m, 1));
        exit;
    }
}
not_found();
