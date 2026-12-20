<?php
declare(strict_types=1);

define('STORAGE', getenv('GALERIA_STORAGE') ?: dirname(__DIR__) . '/storage');
define('BASE', PHP_SAPI === 'cli-server' || PHP_SAPI === 'cli' ? '' : rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'));

date_default_timezone_set('Europe/Warsaw');
mb_internal_encoding('UTF-8');
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE . '/error.log');

foreach ([STORAGE, STORAGE . '/sessions', STORAGE . '/photos'] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0770, true);
    }
}

if (PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('X-Robots-Tag: noindex, nofollow');
    header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; frame-ancestors 'none'; form-action 'self'");

    $week = 7 * 86400;
    session_save_path(STORAGE . '/sessions');
    ini_set('session.gc_maxlifetime', (string) $week);
    ini_set('session.gc_probability', '1');
    ini_set('session.gc_divisor', '100');
    ini_set('session.use_strict_mode', '1');
    session_name('galeria');
    session_set_cookie_params([
        'lifetime' => $week, 'path' => BASE . '/', 'httponly' => true, 'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(20));
}

/* ---------- baza ---------- */

function db(): PDO
{
    static $pdo;
    if ($pdo) {
        return $pdo;
    }
    $pdo = new PDO('sqlite:' . STORAGE . '/galeria.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 8000; PRAGMA foreign_keys = ON;');
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 1) {
        $pdo->exec('PRAGMA journal_mode = WAL');
        $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS settings (name TEXT PRIMARY KEY, value TEXT NOT NULL);
            CREATE TABLE IF NOT EXISTS galleries (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                slug TEXT NOT NULL UNIQUE,
                title TEXT NOT NULL,
                description TEXT NOT NULL DEFAULT '',
                active INTEGER NOT NULL DEFAULT 1,
                created_at INTEGER NOT NULL
            );
            CREATE TABLE IF NOT EXISTS photos (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                gallery_id INTEGER NOT NULL REFERENCES galleries(id) ON DELETE CASCADE,
                name TEXT NOT NULL,
                file TEXT NOT NULL,
                ext TEXT NOT NULL,
                hash TEXT NOT NULL,
                width INTEGER NOT NULL,
                height INTEGER NOT NULL,
                UNIQUE (gallery_id, name),
                UNIQUE (gallery_id, hash)
            );
            CREATE TABLE IF NOT EXISTS people (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                gallery_id INTEGER NOT NULL REFERENCES galleries(id) ON DELETE CASCADE,
                name TEXT NOT NULL,
                pass_hash TEXT NOT NULL,
                pass_enc TEXT NOT NULL,
                max_photos INTEGER NOT NULL,
                submitted_at INTEGER,
                last_seen INTEGER,
                UNIQUE (gallery_id, pass_hash)
            );
            CREATE TABLE IF NOT EXISTS selections (
                person_id INTEGER NOT NULL REFERENCES people(id) ON DELETE CASCADE,
                photo_id INTEGER NOT NULL REFERENCES photos(id) ON DELETE CASCADE,
                created_at INTEGER NOT NULL,
                PRIMARY KEY (person_id, photo_id)
            ) WITHOUT ROWID;
            CREATE INDEX IF NOT EXISTS selections_photo ON selections(photo_id);
            CREATE TABLE IF NOT EXISTS attempts (scope TEXT NOT NULL, at INTEGER NOT NULL);
            CREATE INDEX IF NOT EXISTS attempts_scope ON attempts(scope, at);
            PRAGMA user_version = 1;
            SQL);
    }
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 2) {
        $pdo->exec('BEGIN IMMEDIATE');
        if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 2) {
            $pdo->exec("ALTER TABLE people ADD COLUMN can_comment INTEGER NOT NULL DEFAULT 0;
                        ALTER TABLE people ADD COLUMN can_download INTEGER NOT NULL DEFAULT 0;
                        ALTER TABLE selections ADD COLUMN comment TEXT NOT NULL DEFAULT '';
                        PRAGMA user_version = 2;");
        }
        $pdo->exec('COMMIT');
    }
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 3) {
        $pdo->exec('BEGIN IMMEDIATE');
        if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 3) {
            $pdo->exec('ALTER TABLE selections ADD COLUMN by_admin INTEGER NOT NULL DEFAULT 0;
                        PRAGMA user_version = 3;');
        }
        $pdo->exec('COMMIT');
    }
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 4) {
        $pdo->exec('BEGIN IMMEDIATE');
        if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 4) {
            $pdo->exec('ALTER TABLE galleries ADD COLUMN watermark INTEGER NOT NULL DEFAULT 0;
                        ALTER TABLE people ADD COLUMN watermark INTEGER NOT NULL DEFAULT 0;
                        PRAGMA user_version = 4;');
        }
        $pdo->exec('COMMIT');
    }
    return $pdo;
}

function q(string $sql, array $args = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($args);
    return $st;
}

function row(string $sql, array $args = []): ?array
{
    return q($sql, $args)->fetch() ?: null;
}

/** Transakcja z natychmiastową blokadą zapisu, żeby limity były pewne przy równoległych kliknięciach. */
function locked(callable $fn): mixed
{
    db()->exec('BEGIN IMMEDIATE');
    try {
        $result = $fn();
        db()->exec('COMMIT');
        return $result;
    } catch (Throwable $e) {
        db()->exec('ROLLBACK');
        throw $e;
    }
}

function setting(string $name): ?string
{
    $v = q('SELECT value FROM settings WHERE name = ?', [$name])->fetchColumn();
    return $v === false ? null : $v;
}

function set_setting(string $name, string $value): void
{
    q('INSERT INTO settings (name, value) VALUES (?, ?) ON CONFLICT(name) DO UPDATE SET value = excluded.value', [$name, $value]);
}

/* ---------- hasła osób: skrót do logowania, szyfrogram do podglądu w panelu ---------- */

function secret(): string
{
    static $key;
    if ($key) {
        return $key;
    }
    $file = STORAGE . '/secret.key';
    if (!is_file($file) && ($h = @fopen($file, 'x'))) {
        fwrite($h, bin2hex(random_bytes(32)));
        fclose($h);
    }
    $key = (string) hex2bin(trim((string) file_get_contents($file)));
    if (strlen($key) !== 32) {
        throw new RuntimeException('Uszkodzony plik secret.key');
    }
    return $key;
}

function pass_hash(string $pass): string
{
    return hash_hmac('sha256', $pass, secret());
}

function encrypt(string $text): string
{
    $iv = random_bytes(12);
    $ct = openssl_encrypt($text, 'aes-256-gcm', secret(), OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $ct);
}

function decrypt(string $data): string
{
    $raw = base64_decode($data);
    return (string) openssl_decrypt(substr($raw, 28), 'aes-256-gcm', secret(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
}

function random_text(int $length): string
{
    $abc = 'abcdefghjkmnpqrstuvwxyz23456789'; // bez mylących znaków: i, l, o, 0, 1
    $out = '';
    while (strlen($out) < $length) {
        $out .= $abc[random_int(0, strlen($abc) - 1)];
    }
    return $out;
}

/* ---------- ochrona logowania ---------- */

function too_many_attempts(string $scope): bool
{
    q('DELETE FROM attempts WHERE at < ?', [time() - 900]);
    return (int) q('SELECT COUNT(*) FROM attempts WHERE scope = ?', [$scope . '|' . $_SERVER['REMOTE_ADDR']])->fetchColumn() >= 10;
}

function failed_attempt(string $scope): void
{
    q('INSERT INTO attempts (scope, at) VALUES (?, ?)', [$scope . '|' . $_SERVER['REMOTE_ADDR'], time()]);
}

function check_csrf(): void
{
    $token = $_SERVER['HTTP_X_CSRF'] ?? $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        fail(403, 'Sesja wygasła. Odśwież stronę i spróbuj ponownie.');
    }
}

/* ---------- odpowiedzi i widoki ---------- */

function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function url(string $path): string
{
    return BASE . $path;
}

function full_url(string $path): string
{
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    return ($https ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . url($path);
}

function asset(string $file): string
{
    return url("/assets/$file") . '?v=' . filemtime(dirname(__DIR__) . "/assets/$file");
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function redirect(string $path): never
{
    header('Location: ' . url($path), true, 303);
    exit;
}

function json(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function flash(string $text, bool $error = false): void
{
    $_SESSION['flash'] = [$text, $error];
}

function view(string $name, array $data = [], string $title = 'Galeria', string $script = ''): void
{
    header('Cache-Control: no-store');
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    extract($data);
    ob_start();
    require __DIR__ . "/views/$name.php";
    $content = ob_get_clean();
    require __DIR__ . '/views/layout.php';
}

function fail(int $status, string $message): never
{
    if (isset($_SERVER['HTTP_X_CSRF'])) {
        json(['error' => $message], $status);
    }
    http_response_code($status);
    view('message', ['message' => $message], 'Galeria');
    exit;
}

function not_found(): never
{
    fail(404, 'Nie ma takiej strony. Sprawdź, czy link został skopiowany w całości.');
}

function input(string $name, int $max = 200): string
{
    $v = $_POST[$name] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}

function download_headers(string $type, string $filename): void
{
    $ascii = trim((string) preg_replace('/[^\w.-]+/', '-', strtr($filename, [
        'ą' => 'a', 'ć' => 'c', 'ę' => 'e', 'ł' => 'l', 'ń' => 'n', 'ó' => 'o', 'ś' => 's', 'ź' => 'z', 'ż' => 'z',
        'Ą' => 'A', 'Ć' => 'C', 'Ę' => 'E', 'Ł' => 'L', 'Ń' => 'N', 'Ó' => 'O', 'Ś' => 'S', 'Ź' => 'Z', 'Ż' => 'Z',
    ])), '-');
    header("Content-Type: $type");
    header("Content-Disposition: attachment; filename=\"$ascii\"; filename*=UTF-8''" . rawurlencode($filename));
    header('Cache-Control: no-store');
}

/** 1 zdjęcie, 2 zdjęcia, 5 zdjęć */
function photos_count(int $n): string
{
    $few = $n % 10 >= 2 && $n % 10 <= 4 && !($n % 100 >= 12 && $n % 100 <= 14);
    return $n . ' ' . ($n === 1 ? 'zdjęcie' : ($few ? 'zdjęcia' : 'zdjęć'));
}

function when(?int $ts): string
{
    return $ts ? date('d.m.Y, H:i', $ts) : '';
}

set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    while (ob_get_level()) {
        ob_end_clean();
    }
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $e->getMessage() . "\n");
        exit(1);
    }
    fail(500, 'Coś poszło nie tak po stronie serwera. Szczegóły są w pliku storage/error.log.');
});
