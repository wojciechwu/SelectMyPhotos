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
    unset($_SESSION['admin']);
    redirect('/admin/login');
}

function admin_index(): void
{
    require_admin();
    $galleries = q('SELECT g.*,
            (SELECT COUNT(*) FROM photos WHERE gallery_id = g.id) AS photos,
            (SELECT COUNT(*) FROM people WHERE gallery_id = g.id AND submitted_at IS NOT NULL) AS submitted
        FROM galleries g ORDER BY g.id DESC')->fetchAll();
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
    $person = gallery_person($id);
    $photos = sort_photos(q('SELECT * FROM photos WHERE gallery_id = ?', [$id])->fetchAll());
    $picked = $person ? sort_photos(q('SELECT ph.name FROM selections s JOIN photos ph ON ph.id = s.photo_id WHERE s.person_id = ?', [$person['id']])->fetchAll()) : [];
    view('admin_gallery', compact('gallery', 'person', 'photos', 'picked'), $gallery['title'], 'admin.js');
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

/* ---------- klient: jeden na galerię ---------- */

function gallery_person(string $galleryId): ?array
{
    return row('SELECT * FROM people WHERE gallery_id = ? ORDER BY id LIMIT 1', [$galleryId]);
}

function find_person(string $id): array
{
    require_admin();
    return row('SELECT * FROM people WHERE id = ?', [$id]) ?? not_found();
}

function admin_person_create(string $galleryId): void
{
    find_gallery($galleryId);
    $name = input('name', 80);
    $limit = (int) input('limit');
    $error = match (true) {
        $name === '' => 'Podaj imię klienta.',
        $limit < 1 || $limit > 100000 => 'Limit zdjęć musi być liczbą większą od zera.',
        default => null,
    };
    $error ??= locked(function () use ($galleryId, $name, $limit) {
        if (gallery_person($galleryId)) {
            return 'Ta galeria ma już klienta.';
        }
        $pass = random_text(8);
        q('INSERT INTO people (gallery_id, name, pass_hash, pass_enc, max_photos) VALUES (?, ?, ?, ?, ?)',
            [$galleryId, $name, pass_hash($pass), encrypt($pass), $limit]);
        return null;
    });
    flash($error ?? 'Dodano klienta. Wyślij mu link i hasło.', $error !== null);
    redirect("/admin/gallery/$galleryId");
}

function admin_person_delete(string $id): void
{
    $person = find_person($id);
    q('DELETE FROM people WHERE id = ?', [$id]);
    flash('Usunięto klienta i jego wybór.');
    redirect('/admin/gallery/' . $person['gallery_id']);
}
