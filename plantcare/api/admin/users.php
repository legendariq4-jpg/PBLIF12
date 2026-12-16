<?php
require dirname(__DIR__, 2) . '/includes/bootstrap.php';

$admin = api_user('admin');
if (!is_post()) {
    json_error('Metode tidak didukung.', 405);
}
$action = input('action');
$id = int_param('id', 0, $_POST);

if ($action === 'delete') {
    if ($id === (int) $admin['id']) {
        json_error('Kamu tidak bisa menghapus akunmu sendiri.');
    }
    $u = row('SELECT * FROM users WHERE id = ?', [$id]);
    if (!$u) {
        json_error('Pengguna tidak ditemukan.', 404);
    }
    if ($u['role'] === 'admin' && (int) value("SELECT COUNT(*) FROM users WHERE role = 'admin'") <= 1) {
        json_error('Minimal harus ada satu administrator.');
    }
    $photos = array_merge(
        array_column(rows('SELECT photo FROM plants WHERE user_id = ? AND photo IS NOT NULL', [$id]), 'photo'),
        array_column(rows('SELECT photo FROM growth_notes WHERE user_id = ? AND photo IS NOT NULL', [$id]), 'photo')
    );
    q('DELETE FROM users WHERE id = ?', [$id]);
    array_map('delete_upload', $photos);
    json_out(['ok' => true, 'message' => 'Akun ' . $u['name'] . ' dihapus.']);
}

if ($action !== 'save') {
    json_error('Aksi tidak dikenal.', 400);
}

$existing = $id ? row('SELECT * FROM users WHERE id = ?', [$id]) : null;
if ($id && !$existing) {
    json_error('Pengguna tidak ditemukan.', 404);
}
$name = input('name');
$email = mb_strtolower(input('email'));
$city = input('city');
$role = input('role') === 'admin' ? 'admin' : 'user';
$status = input('status') === 'nonaktif' ? 'nonaktif' : 'aktif';
$password = (string) ($_POST['password'] ?? '');

$errors = [];
if (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
    $errors['name'] = 'Nama 3–100 karakter.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Format email belum benar.';
} elseif (value('SELECT id FROM users WHERE email = ? AND id <> ?', [$email, $id])) {
    $errors['email'] = 'Email sudah dipakai akun lain.';
}
if (!$existing && strlen($password) < 8) {
    $errors['password'] = 'Kata sandi minimal 8 karakter.';
} elseif ($existing && $password !== '' && strlen($password) < 8) {
    $errors['password'] = 'Kata sandi minimal 8 karakter.';
}
if ($existing && $id === (int) $admin['id']) {
    if ($role !== 'admin') {
        $errors['role'] = 'Kamu tidak bisa menurunkan peran akunmu sendiri.';
    }
    if ($status !== 'aktif') {
        $errors['status'] = 'Kamu tidak bisa menonaktifkan akunmu sendiri.';
    }
}
if ($errors) {
    json_error('Periksa kembali data pengguna.', 422, $errors);
}

if ($existing) {
    q('UPDATE users SET name = ?, email = ?, city = ?, role = ?, status = ?, updated_at = NOW() WHERE id = ?', [$name, $email, $city ?: null, $role, $status, $id]);
    if ($password !== '') {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
    }
    if ($existing['status'] !== $status) {
        // Tugas mendatang pengguna nonaktif tidak lagi dihitung.
        if ($status === 'nonaktif') {
            q("DELETE FROM care_tasks WHERE user_id = ? AND status = 'pending' AND due_date >= ?", [$id, today()]);
        } else {
            ensure_user_window($id);
        }
    }
    json_out(['ok' => true, 'message' => 'Data ' . $name . ' diperbarui.']);
}

q('INSERT INTO users (name, email, password_hash, role, status, city) VALUES (?, ?, ?, ?, ?, ?)',
    [$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $status, $city ?: null]);
$newId = (int) db()->lastInsertId();
log_activity($newId, null, 'akun', 'Akun dibuat oleh administrator');
notify($newId, 'sistem', 'Selamat datang di PlantCare', 'Akunmu dibuat oleh administrator. Mulai dengan menambahkan tanaman pertamamu.', 'user/tanaman-form.php');
json_out(['ok' => true, 'message' => 'Akun ' . $name . ' berhasil dibuat.']);
