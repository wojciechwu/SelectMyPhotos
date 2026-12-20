<?php
declare(strict_types=1);

// Wbudowany serwer PHP (php -S): pliki statyczne oddaje sam.
if (PHP_SAPI === 'cli-server' && preg_match('~^/assets/[\w.-]+$~', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/images.php';
require __DIR__ . '/app/watermark.php';
require __DIR__ . '/app/client.php';
require __DIR__ . '/app/admin.php';

$routes = [
    ['GET',  '/', 'home'],
    ['GET',  '/photo/(\d+)/(thumb|preview)', 'photo_file'],

    ['GET',  '/g/([a-z0-9]+)', 'client_gallery'],
    ['POST', '/g/([a-z0-9]+)/login', 'client_login'],
    ['POST', '/g/([a-z0-9]+)/logout', 'client_logout'],
    ['POST', '/g/([a-z0-9]+)/toggle', 'client_toggle'],
    ['POST', '/g/([a-z0-9]+)/comment', 'client_comment'],
    ['GET',  '/g/([a-z0-9]+)/download/(\d+)', 'client_download'],
    ['POST', '/g/([a-z0-9]+)/submit', 'client_submit'],

    ['GET',  '/admin', 'admin_index'],
    ['GET',  '/admin/login', 'admin_login_form'],
    ['POST', '/admin/login', 'admin_login'],
    ['POST', '/admin/logout', 'admin_logout'],
    ['POST', '/admin/password', 'admin_password'],
    ['POST', '/admin/galleries', 'admin_gallery_create'],
    ['GET',  '/admin/gallery/(\d+)', 'admin_gallery'],
    ['POST', '/admin/gallery/(\d+)/update', 'admin_gallery_update'],
    ['POST', '/admin/gallery/(\d+)/delete', 'admin_gallery_delete'],
    ['POST', '/admin/gallery/(\d+)/upload', 'admin_upload'],
    ['POST', '/admin/gallery/(\d+)/people', 'admin_person_create'],
    ['GET',  '/admin/person/(\d+)', 'admin_person'],
    ['POST', '/admin/person/(\d+)/update', 'admin_person_update'],
    ['POST', '/admin/person/(\d+)/enter', 'admin_person_enter'],
    ['POST', '/admin/person/(\d+)/unlock', 'admin_person_unlock'],
    ['POST', '/admin/person/(\d+)/delete', 'admin_person_delete'],
    ['GET',  '/admin/person/(\d+)/csv', 'admin_person_csv'],
    ['GET',  '/admin/person/(\d+)/zip', 'admin_person_zip'],
    ['GET',  '/admin/watermark', 'admin_watermark'],
    ['POST', '/admin/watermark', 'admin_watermark_save'],
    ['GET',  '/admin/watermark/image', 'admin_watermark_image'],
    ['POST', '/admin/gallery/(\d+)/watermark', 'admin_gallery_watermark'],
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
