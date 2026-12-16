<?php
declare(strict_types=1);

/* ---------------------------------------------------------------------
 * URL
 * ------------------------------------------------------------------- */

/**
 * Prefix URL aplikasi, dihitung otomatis sehingga jalan baik di
 * http://plantcare.test maupun http://localhost/plantcare.
 */
function base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $script = str_replace('\\', '/', (string) (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: ''));
    $root   = str_replace('\\', '/', (string) realpath(APP_ROOT));
    $rel    = ($script !== '' && stripos($script, $root) === 0) ? substr($script, strlen($root)) : '';
    $name   = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $base   = '';
    if ($rel !== '' && strlen($name) >= strlen($rel) && strcasecmp(substr($name, -strlen($rel)), $rel) === 0) {
        $base = substr($name, 0, -strlen($rel));
    }
    $base = rtrim($base, '/');
    return $base;
}

function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = APP_ROOT . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? (string) filemtime($file) : APP_VERSION;
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

/** URL file yang tersimpan sebagai path relatif (uploads/..., assets/...). */
function media_url(?string $path, string $fallback = 'assets/img/ui/plant-placeholder.svg'): string
{
    $path = $path ?: $fallback;
    if (preg_match('~^https?://~', $path)) {
        return $path;
    }
    return url($path);
}

function redirect(string $path): never
{
    $target = preg_match('~^(https?:)?//~', $path) || str_starts_with($path, '/') ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

function current_path(): string
{
    return (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
}

/** Bangun query string baru dari query saat ini. */
function query_with(array $changes): string
{
    $q = array_merge($_GET, $changes);
    $q = array_filter($q, static fn($v) => $v !== null && $v !== '');
    return $q ? '?' . http_build_query($q) : '?';
}

/* ---------------------------------------------------------------------
 * Output & input
 * ------------------------------------------------------------------- */

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function query_param(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function int_param(string $key, int $default = 0, ?array $source = null): int
{
    $source ??= $_GET;
    $v = $source[$key] ?? null;
    return is_numeric($v) ? (int) $v : $default;
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_error(string $message, int $status = 422, array $errors = []): never
{
    json_out(['ok' => false, 'message' => $message, 'errors' => (object) $errors], $status);
}

/* ---------------------------------------------------------------------
 * Flash message & CSRF
 * ------------------------------------------------------------------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($sent) && $sent !== '' && hash_equals(csrf_token(), $sent);
}

/* ---------------------------------------------------------------------
 * Tanggal & angka (Bahasa Indonesia)
 * ------------------------------------------------------------------- */

const ID_DAYS        = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const ID_DAYS_SHORT  = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
const ID_MONTHS      = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const ID_MONTHS_SHORT = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

function today(): string
{
    return date('Y-m-d');
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function ts(?string $value): int
{
    return $value ? (int) strtotime($value) : time();
}

/** "Sabtu, 28 November 2026" */
function date_long(?string $value, bool $withDay = true): string
{
    $t = ts($value);
    $s = date('j', $t) . ' ' . ID_MONTHS[(int) date('n', $t)] . ' ' . date('Y', $t);
    return $withDay ? ID_DAYS[(int) date('w', $t)] . ', ' . $s : $s;
}

/** "28 Nov 2026" */
function date_short(?string $value, bool $withYear = true): string
{
    $t = ts($value);
    return date('j', $t) . ' ' . ID_MONTHS_SHORT[(int) date('n', $t)] . ($withYear ? ' ' . date('Y', $t) : '');
}

/** "28 Nov 2026, 09.05" */
function datetime_short(?string $value): string
{
    return date_short($value) . ', ' . time_dot($value);
}

/** "09.05" */
function time_dot(?string $value): string
{
    if ($value !== null && preg_match('/^\d{2}:\d{2}/', $value)) {
        return str_replace(':', '.', substr($value, 0, 5));
    }
    return date('H.i', ts($value));
}

/** "Hari ini", "Kemarin", "Besok", atau "Senin, 30 Nov". */
function day_relative(string $date): string
{
    $diff = days_between(today(), $date);
    return match ($diff) {
        0 => 'Hari ini',
        -1 => 'Kemarin',
        1 => 'Besok',
        2 => 'Lusa',
        default => ID_DAYS[(int) date('w', ts($date))] . ', ' . date_short($date, false),
    };
}

/** "hari ini", "besok", "lusa", "Kamis", atau "10 Des" — untuk disisipkan di tengah kalimat. */
function due_phrase(string $date): string
{
    $diff = days_between(today(), $date);
    return match (true) {
        $diff === 0 => 'hari ini',
        $diff === 1 => 'besok',
        $diff === 2 => 'lusa',
        $diff === -1 => 'kemarin',
        $diff > 2 && $diff < 7 => ID_DAYS[(int) date('w', ts($date))],
        default => date_short($date, false),
    };
}

function time_ago(?string $value): string
{
    $diff = time() - ts($value);
    if ($diff < 60) {
        return 'Baru saja';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . ' menit lalu';
    }
    if ($diff < 86400 && date('Y-m-d', ts($value)) === today()) {
        return floor($diff / 3600) . ' jam lalu';
    }
    if (date('Y-m-d', ts($value)) === date('Y-m-d', strtotime('-1 day'))) {
        return 'Kemarin, ' . time_dot($value);
    }
    return datetime_short($value);
}

function days_between(string $from, string $to): int
{
    return (int) round((strtotime(substr($to, 0, 10)) - strtotime(substr($from, 0, 10))) / 86400);
}

function add_days(string $date, int $days): string
{
    return date('Y-m-d', strtotime(substr($date, 0, 10) . ' ' . ($days >= 0 ? '+' : '') . $days . ' day'));
}

function valid_date(string $value): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $value);
    return $d !== false && $d->format('Y-m-d') === $value;
}

function valid_time(string $value): bool
{
    return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', substr($value, 0, 5));
}

function num(int|float $n): string
{
    return number_format($n, 0, ',', '.');
}

function percent(int $part, int $total): int
{
    return $total > 0 ? (int) round($part * 100 / $total) : 0;
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $s = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $s .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $s ?: 'P';
}

function lcfirst_mb(string $s): string
{
    return mb_strtolower(mb_substr($s, 0, 1)) . mb_substr($s, 1);
}

/* ---------------------------------------------------------------------
 * Unggah foto
 * ------------------------------------------------------------------- */

/**
 * Simpan foto dari $_FILES[$field] ke uploads/$folder.
 * Mengembalikan path relatif, null bila tidak ada file, atau melempar
 * RuntimeException dengan pesan yang ramah pengguna.
 */
function store_upload(string $field, string $folder): ?string
{
    $file = $_FILES[$field] ?? null;
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Foto gagal diunggah. Coba ulangi dengan file lain.');
    }
    if ($file['size'] > UPLOAD_MAX_BYTES) {
        throw new RuntimeException('Ukuran foto maksimal ' . (UPLOAD_MAX_BYTES / 1024 / 1024) . ' MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if ($ext === null) {
        throw new RuntimeException('Format foto harus JPG, PNG, atau WEBP.');
    }
    $folder = preg_replace('/[^a-z0-9_-]/', '', $folder);
    $dir = APP_ROOT . '/uploads/' . $folder;
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('Folder unggahan tidak dapat dibuat.');
    }
    $name = date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('Foto gagal disimpan di server.');
    }
    return 'uploads/' . $folder . '/' . $name;
}

/** Hapus file unggahan lama (hanya di dalam folder uploads/). */
function delete_upload(?string $path): void
{
    if ($path && str_starts_with($path, 'uploads/')) {
        $full = APP_ROOT . '/' . $path;
        if (is_file($full)) {
            @unlink($full);
        }
    }
}

/** "82 cm" / "80,5 cm" */
function format_cm(mixed $value): string
{
    $n = (float) $value;
    return (floor($n) == $n ? number_format($n, 0, ',', '.') : number_format($n, 1, ',', '.')) . ' cm';
}
