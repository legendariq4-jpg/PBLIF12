<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$user = api_user();
$uid = (int) $user['id'];
if (!is_post()) {
    json_error('Metode tidak didukung.', 405);
}

switch (input('action')) {
    case 'profile':
        $name = input('name');
        $email = mb_strtolower(input('email'));
        $city = input('city');
        $errors = [];
        if (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
            $errors['name'] = 'Nama 3–100 karakter.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Format email belum benar.';
        } elseif (value('SELECT id FROM users WHERE email = ? AND id <> ?', [$email, $uid])) {
            $errors['email'] = 'Email sudah dipakai akun lain.';
        }
        if ($errors) {
            json_error('Periksa kembali data profil.', 422, $errors);
        }
        q('UPDATE users SET name = ?, email = ?, city = ?, updated_at = NOW() WHERE id = ?', [$name, $email, $city ?: null, $uid]);
        json_out(['ok' => true, 'message' => 'Profil diperbarui.']);

    case 'preferences':
        $time = input('reminder_time', '07:00');
        if (!valid_time($time)) {
            json_error('Jam pengingat belum benar.', 422, ['reminder_time' => 'Jam belum benar.']);
        }
        q('UPDATE users SET notify_reminder = ?, reminder_time = ?, updated_at = NOW() WHERE id = ?', [empty($_POST['notify_reminder']) ? 0 : 1, substr($time, 0, 5) . ':00', $uid]);
        json_out(['ok' => true, 'message' => 'Preferensi pengingat disimpan.']);

    case 'password':
        $current = (string) ($_POST['current'] ?? '');
        $new = (string) ($_POST['new'] ?? '');
        $confirm = (string) ($_POST['confirm'] ?? '');
        $errors = [];
        if (!password_verify($current, $user['password_hash'])) {
            $errors['current'] = 'Kata sandi saat ini salah.';
        }
        if (strlen($new) < 8) {
            $errors['new'] = 'Minimal 8 karakter.';
        } elseif ($new === $current) {
            $errors['new'] = 'Gunakan kata sandi yang berbeda.';
        }
        if ($new !== $confirm) {
            $errors['confirm'] = 'Konfirmasi tidak sama.';
        }
        if ($errors) {
            json_error('Kata sandi belum bisa diganti.', 422, $errors);
        }
        q('UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $uid]);
        log_activity($uid, null, 'akun', 'Mengganti kata sandi');
        json_out(['ok' => true, 'message' => 'Kata sandi berhasil diganti.']);
}

json_error('Aksi tidak dikenal.', 400);
