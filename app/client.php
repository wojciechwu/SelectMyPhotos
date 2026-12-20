<?php
declare(strict_types=1);

function home(): void
{
    if (is_admin()) {
        redirect('/admin');
    }
    view('message', ['message' => 'Aby obejrzeć zdjęcia, otwórz link do galerii, który dostałeś lub dostałaś razem z hasłem.', 'adminLink' => true]);
}

/** Osoba zalogowana do danej galerii albo ta, w której imieniu działa administrator (acting). Zmiana hasła lub zamknięcie galerii kończy dostęp od razu. */
function current_person(int $galleryId): ?array
{
    $actingId = $_SESSION['acting'][$galleryId] ?? null;
    if ($actingId && is_admin() && ($person = row('SELECT * FROM people WHERE id = ? AND gallery_id = ?', [$actingId, $galleryId]))) {
        return $person + ['acting' => true];
    }
    $login = $_SESSION['people'][$galleryId] ?? null;
    if (!$login) {
        return null;
    }
    $person = row('SELECT p.* FROM people p JOIN galleries g ON g.id = p.gallery_id
                WHERE p.id = ? AND p.gallery_id = ? AND p.pass_hash = ? AND g.active = 1', [$login[0], $galleryId, $login[1]]);
    return $person ? $person + ['acting' => false] : null;
}

function gallery_by_slug(string $slug): array
{
    return row('SELECT * FROM galleries WHERE slug = ?', [$slug]) ?? not_found();
}

function require_person(array $gallery): array
{
    $person = current_person((int) $gallery['id']) ?? fail(403, 'Zaloguj się do galerii ponownie.');
    // Dwie karty z różnymi osobami: zmiana nie może trafić do niewłaściwej
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && (int) input('person') !== (int) $person['id']) {
        fail(409, 'W innej karcie otwarto galerię jako inna osoba. Odśwież stronę.');
    }
    return $person;
}

function client_gallery(string $slug): void
{
    $gallery = gallery_by_slug($slug);
    $person = current_person((int) $gallery['id']);
    if (!$gallery['active'] && !$person) {
        view('message', ['message' => 'Ta galeria jest teraz zamknięta.'], $gallery['title']);
        return;
    }
    if (!$person) {
        view('client_login', compact('gallery'), $gallery['title']);
        return;
    }
    if (!$person['acting']) {
        q('UPDATE people SET last_seen = ? WHERE id = ?', [time(), $person['id']]);
    }
    $photos = sort_photos(q('SELECT * FROM photos WHERE gallery_id = ?', [$gallery['id']])->fetchAll());
    $selected = array_column(q('SELECT photo_id, comment, by_admin FROM selections WHERE person_id = ?', [$person['id']])->fetchAll(), null, 'photo_id');
    // zmiana znaku wodnego zmienia adresy zdjęć, więc przeglądarka nie pokaże starej wersji z pamięci
    $version = watermark_for($person)['version'] ?? '0';
    view('client_gallery', compact('gallery', 'person', 'photos', 'selected', 'version'), $gallery['title'], 'gallery.js');
}

function client_login(string $slug): void
{
    $gallery = gallery_by_slug($slug);
    $scope = 'g' . $gallery['id'];
    if (too_many_attempts($scope)) {
        flash('Za dużo błędnych prób. Spróbuj ponownie za 15 minut.', true);
        redirect("/g/$slug");
    }
    $person = row('SELECT * FROM people WHERE gallery_id = ? AND pass_hash = ?', [$gallery['id'], pass_hash(input('password'))]);
    if (!$person) {
        failed_attempt($scope);
        flash('To hasło nie pasuje do tej galerii. Sprawdź wielkość liter.', true);
        redirect("/g/$slug");
    }
    session_regenerate_id(true);
    $_SESSION['people'][$gallery['id']] = [$person['id'], $person['pass_hash']];
    redirect("/g/$slug");
}

function client_logout(string $slug): void
{
    $gallery = gallery_by_slug($slug);
    $person = current_person((int) $gallery['id']);
    if ($person && $person['acting']) {
        unset($_SESSION['acting'][$gallery['id']]);
        redirect('/admin/person/' . (input('person') !== '' ? (int) input('person') : $person['id']));
    }
    unset($_SESSION['people'][$gallery['id']]);
    redirect("/g/$slug");
}

function client_toggle(string $slug): void
{
    $gallery = gallery_by_slug($slug);
    ['id' => $personId, 'acting' => $acting] = require_person($gallery);
    $photoId = (int) input('photo');
    $select = input('selected') === '1';

    [$status, $result] = locked(function () use ($gallery, $personId, $acting, $photoId, $select) {
        $person = row('SELECT * FROM people WHERE id = ?', [$personId]);
        if (!$person || ($person['submitted_at'] && !$acting)) {
            return [409, ['error' => 'Wybór został już wysłany i nie można go zmienić.']];
        }
        if (!row('SELECT id FROM photos WHERE id = ? AND gallery_id = ?', [$photoId, $gallery['id']])) {
            return [404, ['error' => 'Tego zdjęcia nie ma już w galerii. Odśwież stronę.']];
        }
        $count = fn () => (int) q('SELECT COUNT(*) FROM selections WHERE person_id = ?', [$personId])->fetchColumn();
        $error = null;
        if (!$select) {
            q('DELETE FROM selections WHERE person_id = ? AND photo_id = ?', [$personId, $photoId]);
        } elseif (!row('SELECT 1 FROM selections WHERE person_id = ? AND photo_id = ?', [$personId, $photoId])) {
            if ($count() >= $person['max_photos']) {
                $error = 'Masz już komplet zdjęć. Odznacz jedno, aby wybrać inne.';
            } else {
                q('INSERT INTO selections (person_id, photo_id, created_at, by_admin) VALUES (?, ?, ?, ?)', [$personId, $photoId, time(), (int) $acting]);
            }
        }
        $data = ['count' => $count(), 'limit' => (int) $person['max_photos']];
        return $error ? [409, $data + ['error' => $error]] : [200, $data];
    });
    json($result, $status);
}

function client_comment(string $slug): void
{
    ['id' => $personId, 'acting' => $acting] = require_person(gallery_by_slug($slug));
    $photoId = (int) input('photo');
    $comment = input('comment', 500);

    [$status, $result] = locked(function () use ($personId, $acting, $photoId, $comment) {
        $person = row('SELECT * FROM people WHERE id = ?', [$personId]);
        if (!$person || !$person['can_comment']) {
            return [403, ['error' => 'Komentowanie jest wyłączone.']];
        }
        if ($person['submitted_at'] && !$acting) {
            return [409, ['error' => 'Wybór został już wysłany i nie można go zmienić.']];
        }
        $saved = q('UPDATE selections SET comment = ? WHERE person_id = ? AND photo_id = ?', [$comment, $personId, $photoId])->rowCount();
        return $saved ? [200, ['ok' => true]] : [409, ['error' => 'Najpierw wybierz to zdjęcie, potem dodaj komentarz.']];
    });
    json($result, $status);
}

/** Oryginał w pełnej rozdzielczości: dowolne zdjęcie z galerii, ale tylko dla osób z tym uprawnieniem. */
function client_download(string $slug, string $photoId): void
{
    $gallery = gallery_by_slug($slug);
    $person = require_person($gallery);
    if (!$person['can_download']) {
        fail(403, 'Pobieranie zdjęć jest wyłączone.');
    }
    $photo = row('SELECT * FROM photos WHERE id = ? AND gallery_id = ?', [$photoId, $gallery['id']]) ?? not_found();
    $path = photo_path($photo, 'original');
    if (!is_file($path)) {
        not_found();
    }
    $wm = watermark_for($person);
    session_write_close();
    set_time_limit(0);
    download_headers(['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][$photo['ext']], $photo['name']);
    if ($wm && $wm['downloads']) {
        output_watermarked_original($photo, $wm);
        return;
    }
    header('Content-Length: ' . filesize($path));
    while (ob_get_level()) {
        ob_end_clean();
    }
    readfile($path);
}

function client_submit(string $slug): void
{
    $gallery = gallery_by_slug($slug);
    $personId = require_person($gallery)['id'];
    $error = locked(function () use ($personId) {
        $person = row('SELECT p.*, (SELECT COUNT(*) FROM selections WHERE person_id = p.id) AS picked FROM people p WHERE id = ?', [$personId]);
        if (!$person || $person['submitted_at']) {
            return null;
        }
        if (!$person['picked']) {
            return 'Najpierw wybierz przynajmniej jedno zdjęcie.';
        }
        if ($person['picked'] > $person['max_photos']) {
            return 'Masz wybranych za dużo zdjęć. Odznacz nadmiarowe i wyślij ponownie.';
        }
        q('UPDATE people SET submitted_at = ? WHERE id = ?', [time(), $personId]);
        return null;
    });
    if ($error) {
        flash($error, true);
    }
    redirect("/g/$slug");
}
