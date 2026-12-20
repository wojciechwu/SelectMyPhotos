<?php
declare(strict_types=1);

/*
 * Znak wodny jest jeden dla całej strony, a włącza się go dla galerii albo dla osoby.
 * Przeglądarka administratora zamienia napis lub plik SVG na PNG, więc serwer zna tylko PNG.
 * Czyste pliki zostają nietknięte; wersje ze znakiem powstają przy pierwszym wyświetleniu.
 */

const WATERMARK_FILE = STORAGE . '/watermark.png';

/** @return array{type: string, text: string, color: string, x: int, y: int, size: int, opacity: int, downloads: bool, version: string}|null */
function watermark(): ?array
{
    $json = setting('watermark');
    return $json !== null && is_file(WATERMARK_FILE) ? json_decode($json, true) : null;
}

/** Znak, który ma widzieć dana osoba, albo null. */
function watermark_for(array $person): ?array
{
    $on = $person['watermark'] || q('SELECT watermark FROM galleries WHERE id = ?', [$person['gallery_id']])->fetchColumn();
    return $on ? watermark() : null;
}

function stamp(GdImage $img, array $wm): void
{
    $mark = imagecreatefrompng(WATERMARK_FILE);
    if (!$mark) {
        throw new RuntimeException('Nie można odczytać znaku wodnego.');
    }
    $W = imagesx($img);
    $H = imagesy($img);
    $margin = 0.03 * min($W, $H);
    $ratio = imagesy($mark) / imagesx($mark);
    // te same zasady co w assets/watermark.js, żeby podgląd zgadzał się z wynikiem
    $w = min($W * $wm['size'] / 100, $W - 2 * $margin, ($H - 2 * $margin) / $ratio);
    $h = $w * $ratio;
    $x = (int) round($margin + ($W - 2 * $margin - $w) * $wm['x'] / 100);
    $y = (int) round($margin + ($H - 2 * $margin - $h) * $wm['y'] / 100);
    $w = max(1, (int) round($w));
    $h = max(1, (int) round($h));

    $layer = imagecreatetruecolor($w, $h);
    imagealphablending($layer, false);
    imagecopyresampled($layer, $mark, 0, 0, 0, 0, $w, $h, imagesx($mark), imagesy($mark));
    if ($wm['opacity'] < 100) {
        for ($py = 0; $py < $h; $py++) {
            for ($px = 0; $px < $w; $px++) {
                $c = imagecolorat($layer, $px, $py);
                $alpha = 127 - (int) round((127 - ($c >> 24)) * $wm['opacity'] / 100);
                imagesetpixel($layer, $px, $py, ($c & 0xFFFFFF) | ($alpha << 24));
            }
        }
    }
    imagealphablending($img, true);
    imagecopy($img, $layer, $x, $y, 0, 0, $w, $h);
}

/** Ścieżka miniatury lub podglądu ze znakiem; tworzy plik, jeśli go jeszcze nie ma. */
function watermarked_path(array $photo, string $kind, array $wm): string
{
    $path = photo_dir((int) $photo['gallery_id']) . "/{$photo['file']}_{$kind}_wm-{$wm['version']}.jpg";
    if (is_file($path)) {
        return $path;
    }
    $img = imagecreatefromjpeg(photo_path($photo, $kind));
    if (!$img) {
        throw new RuntimeException('Nie można odczytać zdjęcia.');
    }
    stamp($img, $wm);
    imageinterlace($img, true);
    $tmp = $path . '.' . bin2hex(random_bytes(4));
    if (!imagejpeg($img, $tmp, $kind === 'thumb' ? 80 : 86)) {
        throw new RuntimeException('Nie udało się zapisać zdjęcia ze znakiem wodnym.');
    }
    if (!@rename($tmp, $path)) {
        @unlink($tmp); // równoległe żądanie zdążyło pierwsze
    }
    return $path;
}

/** Wysyła zdjęcie w pełnej rozdzielczości ze znakiem, w tym samym formacie co oryginał. */
function output_watermarked_original(array $photo, array $wm): void
{
    $img = load_image(photo_path($photo, 'original'));
    stamp($img, $wm);
    if ($photo['ext'] === 'png') {
        imagesavealpha($img, true);
        imagepng($img);
    } elseif ($photo['ext'] === 'webp') {
        imagewebp($img, null, 92);
    } else {
        imagejpeg($img, null, 93);
    }
}

function clear_watermarked(): void
{
    foreach (glob(STORAGE . '/photos/*/*_wm-*') ?: [] as $file) {
        @unlink($file);
    }
}

/* ---------- panel ---------- */

function admin_watermark(): void
{
    require_admin();
    $gallery = row('SELECT * FROM galleries WHERE id = ?', [(int) ($_GET['galeria'] ?? 0)]);
    $sample = $gallery
        ? row('SELECT * FROM photos WHERE gallery_id = ? ORDER BY id LIMIT 1', [$gallery['id']])
        : row('SELECT * FROM photos ORDER BY id DESC LIMIT 1');
    view('admin_watermark', ['wm' => watermark(), 'gallery' => $gallery, 'sample' => $sample], 'Znak wodny', 'watermark.js');
}

function admin_watermark_image(): void
{
    require_admin();
    if (!is_file(WATERMARK_FILE)) {
        not_found();
    }
    header('Content-Type: image/png');
    header('Cache-Control: no-store');
    readfile(WATERMARK_FILE);
}

function admin_watermark_save(): void
{
    require_admin();
    $type = input('type') === 'file' ? 'file' : 'text';
    $text = input('text', 100);
    if ($type === 'text' && $text === '') {
        json(['error' => 'Wpisz tekst znaku wodnego.'], 422);
    }
    $file = $_FILES['image'] ?? null;
    if ($file) {
        $info = $file['error'] === UPLOAD_ERR_OK ? @getimagesize($file['tmp_name']) : false;
        if (!$info || $info[2] !== IMAGETYPE_PNG || max($info[0], $info[1]) > 2500 || !@imagecreatefrompng($file['tmp_name'])) {
            json(['error' => 'Nie udało się odczytać znaku wodnego.'], 422);
        }
        if (!move_uploaded_file($file['tmp_name'], WATERMARK_FILE)) {
            throw new RuntimeException('Nie udało się zapisać znaku wodnego.');
        }
    } elseif (!is_file(WATERMARK_FILE)) {
        json(['error' => 'Najpierw wskaż plik SVG lub PNG.'], 422);
    }
    $number = fn (string $name, int $min, int $max) => max($min, min($max, (int) round((float) input($name))));
    set_setting('watermark', json_encode([
        'type' => $type,
        'text' => $text,
        'color' => input('color') === 'black' ? 'black' : 'white',
        'x' => $number('x', 0, 100),
        'y' => $number('y', 0, 100),
        'size' => $number('size', 5, 100),
        'opacity' => $number('opacity', 10, 100),
        'downloads' => isset($_POST['downloads']),
        'version' => random_text(8),
    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    clear_watermarked();
    flash('Zapisano znak wodny.');
    json(['ok' => true]);
}

function admin_gallery_watermark(string $id): void
{
    find_gallery($id);
    $all = isset($_POST['all']);
    q('UPDATE galleries SET watermark = ? WHERE id = ?', [(int) $all, $id]);
    if (!$all) { // przy „dla wszystkich” lista osób jest nieaktywna i zostaje bez zmian
        $chosen = array_map('intval', is_array($_POST['people'] ?? null) ? $_POST['people'] : []);
        foreach (q('SELECT id FROM people WHERE gallery_id = ?', [$id])->fetchAll() as $p) {
            q('UPDATE people SET watermark = ? WHERE id = ?', [(int) in_array((int) $p['id'], $chosen, true), $p['id']]);
        }
    }
    flash('Zapisano ustawienia znaku wodnego w tej galerii.');
    redirect("/admin/gallery/$id");
}
