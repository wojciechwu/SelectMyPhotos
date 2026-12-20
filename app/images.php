<?php
declare(strict_types=1);

const IMAGE_TYPES = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
const THUMB_SIZE = 720;
const PREVIEW_SIZE = 1920;

function photo_dir(int $galleryId): string
{
    return STORAGE . "/photos/$galleryId";
}

function photo_path(array $photo, string $kind): string
{
    $dir = photo_dir((int) $photo['gallery_id']);
    return $kind === 'original' ? "$dir/{$photo['file']}.{$photo['ext']}" : "$dir/{$photo['file']}_$kind.jpg";
}

/** Zapisuje oryginał, miniaturę i podgląd. Zwraca 'added' albo 'duplicate'. */
function store_photo(int $galleryId, string $tmp, string $name): string
{
    $info = @getimagesize($tmp);
    if (!$info || !isset(IMAGE_TYPES[$info[2]])) {
        throw new DomainException('To nie jest plik JPG, PNG ani WebP.');
    }
    if ($info[0] * $info[1] > 120_000_000) {
        throw new DomainException('Zdjęcie ma ponad 120 megapikseli.');
    }
    $hash = hash_file('sha256', $tmp);
    $exists = fn () => row('SELECT id FROM photos WHERE gallery_id = ? AND hash = ?', [$galleryId, $hash]);
    if ($exists()) {
        return 'duplicate';
    }

    $image = read_image($tmp, $info[2]);
    $orientation = exif_orientation($tmp, $info[2]);

    $dir = photo_dir($galleryId);
    if (!is_dir($dir)) {
        @mkdir($dir, 0770, true);
    }
    $photo = ['gallery_id' => $galleryId, 'file' => bin2hex(random_bytes(12)), 'ext' => IMAGE_TYPES[$info[2]]];
    $saved = false;
    try {
        $preview = orient(shrink($image, PREVIEW_SIZE), $orientation);
        unset($image);
        $thumb = shrink($preview, THUMB_SIZE);
        if (!imagejpeg($preview, photo_path($photo, 'preview'), 86)
            || !imagejpeg($thumb, photo_path($photo, 'thumb'), 80)
            || !move_uploaded_file($tmp, photo_path($photo, 'original'))) {
            throw new RuntimeException('Nie udało się zapisać pliku na dysku.');
        }
        $saved = locked(function () use ($exists, $galleryId, $name, $photo, $hash, $preview) {
            if ($exists()) {
                return false;
            }
            q('INSERT INTO photos (gallery_id, name, file, ext, hash, width, height) VALUES (?, ?, ?, ?, ?, ?, ?)', [
                $galleryId, free_name($galleryId, $name), $photo['file'], $photo['ext'], $hash, imagesx($preview), imagesy($preview),
            ]);
            return true;
        });
    } finally {
        if (!$saved) {
            remove_files($photo);
        }
    }
    return $saved ? 'added' : 'duplicate';
}

function read_image(string $path, int $type): GdImage
{
    ini_set('memory_limit', '1G');
    set_time_limit(120);
    $image = match ($type) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
        IMAGETYPE_PNG => @imagecreatefrompng($path),
        IMAGETYPE_WEBP => @imagecreatefromwebp($path),
    };
    if (!$image) {
        throw new DomainException('Plik jest uszkodzony.');
    }
    return $image;
}

function exif_orientation(string $path, int $type): int
{
    return $type === IMAGETYPE_JPEG ? (int) ((@exif_read_data($path) ?: [])['Orientation'] ?? 1) : 1;
}

/** Cały obraz w pełnej rozdzielczości, już obrócony zgodnie z EXIF. */
function load_image(string $path): GdImage
{
    $type = getimagesize($path)[2];
    $image = read_image($path, $type);
    imagepalettetotruecolor($image);
    return orient($image, exif_orientation($path, $type));
}

function shrink(GdImage $src, int $max): GdImage
{
    $w = imagesx($src);
    $h = imagesy($src);
    $scale = min(1, $max / max($w, $h));
    $nw = max(1, (int) round($w * $scale));
    $nh = max(1, (int) round($h * $scale));
    $dst = imagecreatetruecolor($nw, $nh);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    imageinterlace($dst, true);
    return $dst;
}

/** Obraca zdjęcie zgodnie z EXIF (aparaty zapisują pionowe kadry „na leżąco”). */
function orient(GdImage $img, int $orientation): GdImage
{
    $angle = [3 => 180, 5 => 270, 6 => 270, 7 => 90, 8 => 90][$orientation] ?? 0;
    if ($angle) {
        $img = imagerotate($img, $angle, 0);
        imageinterlace($img, true);
    }
    if (in_array($orientation, [2, 5, 7], true)) {
        imageflip($img, IMG_FLIP_HORIZONTAL);
    } elseif ($orientation === 4) {
        imageflip($img, IMG_FLIP_VERTICAL);
    }
    return $img;
}

/** Dwa różne zdjęcia o tej samej nazwie: drugie dostaje dopisek (2). */
function free_name(int $galleryId, string $name): string
{
    $base = pathinfo($name, PATHINFO_FILENAME);
    $ext = pathinfo($name, PATHINFO_EXTENSION);
    $candidate = $name;
    for ($i = 2; row('SELECT id FROM photos WHERE gallery_id = ? AND name = ?', [$galleryId, $candidate]); $i++) {
        $candidate = "$base ($i)" . ($ext !== '' ? ".$ext" : '');
    }
    return $candidate;
}

function remove_files(array $photo): void
{
    foreach (['original', 'preview', 'thumb'] as $kind) {
        $path = photo_path($photo, $kind);
        if (is_file($path)) {
            @unlink($path);
        }
    }
    array_map(unlink(...), glob(photo_dir((int) $photo['gallery_id']) . "/{$photo['file']}_*_wm-*") ?: []);
}

function sort_photos(array $photos): array
{
    usort($photos, fn ($a, $b) => strnatcasecmp($a['name'], $b['name']));
    return $photos;
}

function photo_file(string $id, string $kind): void
{
    $photo = row('SELECT * FROM photos WHERE id = ?', [$id]);
    $admin = is_admin();
    $person = $photo ? current_person((int) $photo['gallery_id']) : null;
    $allowed = $photo && ($admin || $person);
    // Klient zawsze dostaje wersję według swoich ustawień. Administrator: czystą w panelu, a na stronie klienta (?k=) tę co klient.
    $wm = $person && (!$admin || isset($_GET['k'])) ? watermark_for($person) : null;
    session_write_close(); // bez tego miniatury ładowałyby się jedna po drugiej
    $path = $allowed ? ($wm ? watermarked_path($photo, $kind, $wm) : photo_path($photo, $kind)) : '';
    if (!$allowed || !is_file($path)) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: image/jpeg');
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, max-age=86400');
    header_remove('Pragma');
    header_remove('Expires');
    readfile($path);
}
