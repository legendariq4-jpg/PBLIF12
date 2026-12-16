<?php
declare(strict_types=1);

function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $id = (int) ($_SESSION['user_id'] ?? 0);
    $user = $id ? row('SELECT * FROM users WHERE id = ?', [$id]) : null;
    if ($user && $user['status'] !== 'aktif') {
        logout_user();
        $user = null;
    }
    if ($user) {
        touch_last_active((int) $user['id']);
    }
    return $user;
}

function is_admin(?array $user = null): bool
{
    $user ??= current_user();
    return $user !== null && $user['role'] === 'admin';
}

function home_path(?array $user = null): string
{
    $user ??= current_user();
    if (!$user) {
        return 'login.php';
    }
    return $user['role'] === 'admin' ? 'admin/dashboard.php' : 'user/beranda.php';
}

/** Wajib login. $role: 'user', 'admin', atau null (keduanya boleh). */
function require_login(?string $role = null): array
{
    $user = current_user();
    if (!$user) {
        $next = $_SERVER['REQUEST_URI'] ?? '';
        redirect('login.php' . ($next ? '?next=' . rawurlencode($next) : ''));
    }
    if ($role !== null && $user['role'] !== $role) {
        flash('info', 'Halaman tersebut khusus ' . ($role === 'admin' ? 'administrator' : 'pengguna') . '.');
        redirect(home_path($user));
    }
    return $user;
}

/** Versi API: balas JSON 401/403 alih-alih redirect, sekaligus cek CSRF untuk POST. */
function api_user(?string $role = null): array
{
    $user = current_user();
    if (!$user) {
        json_error('Sesi berakhir. Silakan masuk kembali.', 401);
    }
    if ($role !== null && $user['role'] !== $role) {
        json_error('Kamu tidak punya akses untuk tindakan ini.', 403);
    }
    if (is_post() && !csrf_valid()) {
        json_error('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.', 419);
    }
    return $user;
}

function attempt_login(string $email, string $password): array
{
    $user = row('SELECT * FROM users WHERE email = ?', [mb_strtolower($email)]);
    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['ok' => false, 'message' => 'Email atau kata sandi tidak cocok.'];
    }
    if ($user['status'] !== 'aktif') {
        return ['ok' => false, 'message' => 'Akun ini sedang dinonaktifkan. Hubungi administrator.'];
    }
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }
    login_user($user);
    return ['ok' => true, 'user' => $user];
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    unset($_SESSION['last_touch']);
    q('UPDATE users SET last_active_at = NOW() WHERE id = ?', [$user['id']]);
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Catat "terakhir aktif" paling sering sekali per 5 menit. */
function touch_last_active(int $userId): void
{
    if (time() - (int) ($_SESSION['last_touch'] ?? 0) > 300) {
        q('UPDATE users SET last_active_at = NOW() WHERE id = ?', [$userId]);
        $_SESSION['last_touch'] = time();
    }
}
