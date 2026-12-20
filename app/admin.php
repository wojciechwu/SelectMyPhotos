<?php
declare(strict_types=1);

function is_admin(): bool
{
    $hash = isset($_SESSION['admin']) ? setting('admin_hash') : null;
    return $hash !== null && hash_equals($hash, $_SESSION['admin']);
}

function require_admin(): void
{
    if (is_admin()) {
        return;
    }
    if (isset($_SERVER['HTTP_X_CSRF'])) {
        fail(403, 'Sesja wygasła. Zaloguj się ponownie.');
    }
    redirect('/admin/login');
}

function admin_login_form(): void
{
    if (is_admin()) {
        redirect('/admin');
    }
    view('admin_login', ['setup' => setting('admin_hash') === null], 'Panel administratora');
}

function admin_login(): void
{
    $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $hash = setting('admin_hash');
    if ($hash === null) {
        if ($error = new_password_error($pass)) {
            flash($error, true);
            redirect('/admin/login');
        }
        // INSERT bez nadpisywania: hasło można ustawić tylko raz
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        if (!q("INSERT OR IGNORE INTO settings (name, value) VALUES ('admin_hash', ?)", [$hash])->rowCount()) {
            redirect('/admin/login');
        }
    } else {
        if (too_many_attempts('admin')) {
            flash('Za dużo błędnych prób. Spróbuj ponownie za 15 minut.', true);
            redirect('/admin/login');
        }
        if (!password_verify($pass, $hash)) {
            failed_attempt('admin');
            flash('Nieprawidłowe hasło.', true);
            redirect('/admin/login');
        }
    }
    session_regenerate_id(true);
    $_SESSION['admin'] = $hash;
    redirect('/admin');
}

function new_password_error(string $pass): ?string
{
    if (mb_strlen($pass) < 10) {
        return 'Hasło administratora musi mieć co najmniej 10 znaków.';
    }
    if ($pass !== ($_POST['password2'] ?? null)) {
        return 'Hasła nie są takie same.';
    }
    return null;
}

function admin_logout(): void
{
    unset($_SESSION['admin'], $_SESSION['acting']);
    redirect('/admin/login');
}

function admin_password(): void
{
    require_admin();
    $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $current = is_string($_POST['current'] ?? null) ? $_POST['current'] : '';
    if (!password_verify($current, (string) setting('admin_hash'))) {
        flash('Obecne hasło jest nieprawidłowe.', true);
    } elseif ($error = new_password_error($pass)) {
        flash($error, true);
    } else {
        $_SESSION['admin'] = password_hash($pass, PASSWORD_DEFAULT);
        set_setting('admin_hash', $_SESSION['admin']);
        flash('Hasło administratora zostało zmienione.');
    }
    redirect('/admin');
}

function admin_index(): void
{
    require_admin();
    $galleries = q('SELECT g.*,
            (SELECT COUNT(*) FROM photos WHERE gallery_id = g.id) AS photos,
            (SELECT COUNT(*) FROM people WHERE gallery_id = g.id) AS people,
            (SELECT COUNT(*) FROM people WHERE gallery_id = g.id AND submitted_at IS NOT NULL) AS submitted,
            (SELECT MIN(id) FROM photos WHERE gallery_id = g.id) AS cover
        FROM galleries g ORDER BY g.created_at DESC, g.id DESC')->fetchAll();
    view('admin_index', compact('galleries'), 'Galerie', 'admin.js');
}

/* ---------- galerie ---------- */

function find_gallery(string $id): array
{
    require_admin();
    return row('SELECT * FROM galleries WHERE id = ?', [$id]) ?? not_found();
}

function admin_gallery_create(): void
{
    require_admin();
    $title = input('title', 120);
    if ($title === '') {
        flash('Podaj nazwę galerii.', true);
        redirect('/admin');
    }
    q('INSERT INTO galleries (slug, title, created_at) VALUES (?, ?, ?)', [random_text(10), $title, time()]);
    redirect('/admin/gallery/' . db()->lastInsertId());
}

function admin_gallery(string $id): void
{
    $gallery = find_gallery($id);
    $people = q('SELECT p.*, (SELECT COUNT(*) FROM selections WHERE person_id = p.id) AS picked
                 FROM people p WHERE gallery_id = ? ORDER BY p.id', [$id])->fetchAll();
    $photos = sort_photos(q('SELECT * FROM photos WHERE gallery_id = ?', [$id])->fetchAll());
    $pickedBy = [];
    foreach (q('SELECT s.photo_id, p.name, s.comment FROM selections s JOIN people p ON p.id = s.person_id WHERE p.gallery_id = ? ORDER BY p.id', [$id]) as $r) {
        $pickedBy[$r['photo_id']][] = $r;
    }
    view('admin_gallery', compact('gallery', 'people', 'photos', 'pickedBy') + ['wm' => watermark()], $gallery['title'], 'admin.js');
}

function admin_gallery_update(string $id): void
{
    $gallery = find_gallery($id);
    q('UPDATE galleries SET title = ?, description = ?, active = ? WHERE id = ?', [
        input('title', 120) ?: $gallery['title'], input('description', 1000), isset($_POST['active']) ? 1 : 0, $id,
    ]);
    flash('Zapisano ustawienia galerii.');
    redirect("/admin/gallery/$id");
}

function admin_gallery_delete(string $id): void
{
    $gallery = find_gallery($id);
    $photos = q('SELECT * FROM photos WHERE gallery_id = ?', [$id])->fetchAll();
    q('DELETE FROM galleries WHERE id = ?', [$id]);
    array_map(remove_files(...), $photos);
    @rmdir(photo_dir((int) $id));
    flash("Usunięto galerię „{$gallery['title']}”.");
    redirect('/admin');
}

function admin_upload(string $id): void
{
    find_gallery($id);
    session_write_close();
    $file = $_FILES['photo'] ?? null;
    if (!$file || !is_string($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
        $tooBig = !$file || in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
        json(['error' => $tooBig ? 'Plik przekracza limit serwera (' . ini_get('upload_max_filesize') . ').' : 'Przesyłanie zostało przerwane.'], 422);
    }
    $name = trim((string) preg_replace('/[\x00-\x1f\x7f<>:"|?*\\\\\/]+/u', '_', $file['name']));
    try {
        json(['status' => store_photo((int) $id, $file['tmp_name'], mb_substr($name, -150) ?: 'zdjecie.jpg')]);
    } catch (DomainException $e) {
        json(['error' => $e->getMessage()], 422);
    }
}

function admin_photo_delete(string $id): void
{
    require_admin();
    $photo = row('SELECT * FROM photos WHERE id = ?', [$id]) ?? not_found();
    q('DELETE FROM photos WHERE id = ?', [$id]);
    remove_files($photo);
    json(['ok' => true]);
}

/* ---------- osoby ---------- */

function find_person(string $id): array
{
    require_admin();
    return row('SELECT * FROM people WHERE id = ?', [$id]) ?? not_found();
}

/** @return array{string, int, string} imię, limit, hasło */
function person_input(int $galleryId, string $back, int $exceptId = 0): array
{
    $name = input('name', 80);
    $limit = (int) input('limit');
    $pass = input('password', 100);
    $error = match (true) {
        $name === '' => 'Podaj imię osoby.',
        $limit < 1 || $limit > 100000 => 'Limit zdjęć musi być liczbą większą od zera.',
        $pass !== '' && mb_strlen($pass) < 6 => 'Hasło osoby musi mieć co najmniej 6 znaków.',
        $pass !== '' && (bool) row('SELECT id FROM people WHERE gallery_id = ? AND pass_hash = ? AND id <> ?', [$galleryId, pass_hash($pass), $exceptId])
            => 'To hasło ma już inna osoba w tej galerii. Każda osoba potrzebuje własnego.',
        default => null,
    };
    if ($error) {
        flash($error, true);
        redirect($back);
    }
    return [$name, $limit, $pass];
}

function admin_person_create(string $galleryId): void
{
    find_gallery($galleryId);
    [$name, $limit, $pass] = person_input((int) $galleryId, "/admin/gallery/$galleryId");
    $pass = $pass !== '' ? $pass : random_text(8);
    q('INSERT INTO people (gallery_id, name, pass_hash, pass_enc, max_photos, can_comment, can_download, watermark) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$galleryId, $name, pass_hash($pass), encrypt($pass), $limit, (int) isset($_POST['can_comment']), (int) isset($_POST['can_download']), (int) isset($_POST['watermark'])]);
    flash("Dodano osobę: $name. Skopiuj zaproszenie i wyślij je.");
    redirect("/admin/gallery/$galleryId");
}

function admin_person_update(string $id): void
{
    $person = find_person($id);
    [$name, $limit, $pass] = person_input((int) $person['gallery_id'], "/admin/person/$id", (int) $id);
    q('UPDATE people SET name = ?, max_photos = ?, can_comment = ?, can_download = ? WHERE id = ?',
        [$name, $limit, (int) isset($_POST['can_comment']), (int) isset($_POST['can_download']), $id]);
    if (isset($_POST['watermark_shown'])) {
        q('UPDATE people SET watermark = ? WHERE id = ?', [(int) isset($_POST['watermark']), $id]);
    }
    if ($pass !== '') {
        q('UPDATE people SET pass_hash = ?, pass_enc = ? WHERE id = ?', [pass_hash($pass), encrypt($pass), $id]);
    }
    flash("Zapisano zmiany: $name.");
    redirect("/admin/person/$id");
}

/** Wejście na konto klienta: administrator widzi jego galerię i zmienia wybór w jego imieniu. */
function admin_person_enter(string $id): void
{
    $person = find_person($id);
    $gallery = find_gallery((string) $person['gallery_id']);
    $_SESSION['acting'][$gallery['id']] = $person['id'];
    redirect("/g/{$gallery['slug']}");
}

function admin_person_unlock(string $id): void
{
    $person = find_person($id);
    q('UPDATE people SET submitted_at = NULL WHERE id = ?', [$id]);
    flash("{$person['name']} może znowu zmieniać wybór.");
    redirect("/admin/person/$id");
}

function admin_person_delete(string $id): void
{
    $person = find_person($id);
    q('DELETE FROM people WHERE id = ?', [$id]);
    flash("Usunięto osobę: {$person['name']}.");
    redirect('/admin/gallery/' . $person['gallery_id']);
}

function picked_photos(string $personId): array
{
    return sort_photos(q('SELECT ph.*, s.comment, s.by_admin FROM selections s JOIN photos ph ON ph.id = s.photo_id WHERE s.person_id = ?', [$personId])->fetchAll());
}

/** „DSC_0001.jpg: ciepła obróbka”, po jednym zdjęciu w wierszu. Pusty tekst, gdy nikt nic nie napisał. */
function comments_text(array $photos): string
{
    if (!array_filter(array_column($photos, 'comment'), 'strlen')) {
        return '';
    }
    return implode("\n", array_map(
        fn ($p) => $p['name'] . ($p['comment'] !== '' ? ': ' . preg_replace('/\s+/u', ' ', $p['comment']) : ''), $photos));
}

function admin_person(string $id): void
{
    $person = find_person($id);
    $gallery = find_gallery((string) $person['gallery_id']);
    $photos = picked_photos($id);
    view('admin_person', compact('person', 'gallery', 'photos') + ['wm' => watermark()], $person['name'], 'admin.js');
}

function admin_person_csv(string $id): void
{
    $person = find_person($id);
    $gallery = find_gallery((string) $person['gallery_id']);
    download_headers('text/csv; charset=utf-8', "{$gallery['title']} - {$person['name']}.csv");
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // Excel rozpozna polskie znaki
    $cell = fn (string $v) => preg_match('/^[=+\-@\t]/', $v) ? "'$v" : $v; // nazwa pliku nie może udawać formuły
    fputcsv($out, ['Lp.', 'Plik', 'Komentarz', 'Osoba', 'Galeria'], ';', '"', '');
    foreach (picked_photos($id) as $i => $photo) {
        fputcsv($out, [$i + 1, $cell($photo['name']), $cell($photo['comment']), $cell($person['name']), $cell($gallery['title'])], ';', '"', '');
    }
}

function admin_person_zip(string $id): void
{
    $person = find_person($id);
    $gallery = find_gallery((string) $person['gallery_id']);
    $photos = picked_photos($id);
    if (!$photos) {
        fail(404, 'Ta osoba nie wybrała jeszcze żadnego zdjęcia.');
    }
    session_write_close();
    set_time_limit(0);
    $tmp = tempnam(STORAGE, 'zip');
    register_shutdown_function(fn () => @unlink($tmp));
    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Nie można utworzyć pliku ZIP.');
    }
    foreach ($photos as $photo) {
        $zip->addFile(photo_path($photo, 'original'), $photo['name']);
        $zip->setCompressionName($photo['name'], ZipArchive::CM_STORE);
    }
    if (($comments = comments_text($photos)) !== '') {
        $zip->addFromString('komentarze.txt', "\xEF\xBB\xBF" . str_replace("\n", "\r\n", $comments) . "\r\n");
    }
    if (!$zip->close()) {
        throw new RuntimeException('Nie można zapisać pliku ZIP.');
    }
    download_headers('application/zip', "{$gallery['title']} - {$person['name']}.zip");
    header('Content-Length: ' . filesize($tmp));
    while (ob_get_level()) {
        ob_end_clean();
    }
    readfile($tmp);
}
