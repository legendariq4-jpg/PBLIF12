<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth-layout.php';

if (current_user()) {
    redirect(home_path());
}

$errors = [];
$old = ['name' => '', 'email' => '', 'city' => ''];

if (is_post()) {
    $old = ['name' => input('name'), 'email' => mb_strtolower(input('email')), 'city' => input('city')];
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');

    if (!csrf_valid()) {
        $errors['_'] = 'Sesi formulir kedaluwarsa. Silakan coba lagi.';
    }
    if (mb_strlen($old['name']) < 3) {
        $errors['name'] = 'Nama minimal 3 karakter.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Format email belum benar.';
    } elseif (value('SELECT id FROM users WHERE email = ?', [$old['email']])) {
        $errors['email'] = 'Email ini sudah terdaftar. Coba masuk.';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Kata sandi minimal 8 karakter.';
    }
    if ($password !== $confirm) {
        $errors['password_confirm'] = 'Konfirmasi kata sandi tidak sama.';
    }
    if (empty($_POST['agree'])) {
        $errors['agree'] = 'Setujui ketentuan penggunaan untuk melanjutkan.';
    }

    if (!$errors) {
        q('INSERT INTO users (name, email, password_hash, role, status, city) VALUES (?, ?, ?, ?, ?, ?)',
            [$old['name'], $old['email'], password_hash($password, PASSWORD_DEFAULT), 'user', 'aktif', $old['city'] ?: null]);
        $id = (int) db()->lastInsertId();
        log_activity($id, null, 'akun', 'Bergabung dengan PlantCare');
        notify($id, 'sistem', 'Selamat datang di PlantCare', 'Mulai dengan menambahkan tanaman pertamamu. Jadwal perawatan dibuat otomatis.', 'user/tanaman-form.php');
        notify_admins('sistem', 'Pengguna baru mendaftar', $old['name'] . ' bergabung sebagai pengguna.', 'admin/pengguna.php?q=' . rawurlencode($old['email']));
        login_user(row('SELECT * FROM users WHERE id = ?', [$id]));
        flash('ok', 'Akun berhasil dibuat. Yuk, tambahkan tanaman pertamamu!');
        redirect('user/beranda.php');
    }
}

function reg_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<p class="field__error">' . e($errors[$key]) . '</p>' : '';
}

auth_start('Daftar');
?>
<p class="eyebrow">Mulai merawat</p>
<h1 class="page-title" style="margin-top:8px">Buat akun PlantCare</h1>
<p class="page-sub">Gratis. Catat tanamanmu dan biarkan jadwal perawatan tersusun otomatis.</p>

<form class="form" method="post" novalidate>
    <?= csrf_field() ?>
    <?php if (isset($errors['_'])): ?>
        <div class="form-alert" role="alert"><?= icon('circle-alert') ?><span><?= e($errors['_']) ?></span></div>
    <?php endif; ?>
    <div class="field">
        <label class="field__label" for="name">Nama lengkap</label>
        <input class="input<?= isset($errors['name']) ? ' is-invalid' : '' ?>" id="name" name="name" autocomplete="name" placeholder="Contoh: Sahabat Hijau" value="<?= e($old['name']) ?>" required>
        <?= reg_error($errors, 'name') ?>
    </div>
    <div class="form-grid">
        <div class="field">
            <label class="field__label" for="email">Email</label>
            <input class="input<?= isset($errors['email']) ? ' is-invalid' : '' ?>" id="email" name="email" type="email" autocomplete="email" placeholder="nama@email.com" value="<?= e($old['email']) ?>" required>
            <?= reg_error($errors, 'email') ?>
        </div>
        <div class="field">
            <label class="field__label" for="city">Kota <small>opsional</small></label>
            <input class="input" id="city" name="city" autocomplete="address-level2" placeholder="Batam" value="<?= e($old['city']) ?>">
        </div>
    </div>
    <div class="form-grid">
        <div class="field">
            <label class="field__label" for="password">Kata sandi</label>
            <div class="input-icon">
                <?= icon('lock') ?>
                <input class="input<?= isset($errors['password']) ? ' is-invalid' : '' ?>" id="password" name="password" type="password" autocomplete="new-password" placeholder="Min. 8 karakter" required>
                <button type="button" class="input-icon__btn" data-toggle-password aria-label="Tampilkan kata sandi"><?= icon('eye') ?></button>
            </div>
            <?= reg_error($errors, 'password') ?>
        </div>
        <div class="field">
            <label class="field__label" for="password_confirm">Ulangi sandi</label>
            <input class="input<?= isset($errors['password_confirm']) ? ' is-invalid' : '' ?>" id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" placeholder="Ketik ulang" required>
            <?= reg_error($errors, 'password_confirm') ?>
        </div>
    </div>
    <div class="field">
        <label class="switch"><input type="checkbox" name="agree" value="1"<?= !empty($_POST['agree']) ? ' checked' : '' ?>><span class="muted">Saya setuju data tanaman disimpan untuk keperluan pengingat perawatan.</span></label>
        <?= reg_error($errors, 'agree') ?>
    </div>
    <button type="submit" class="btn btn--primary btn--lg btn--block">Buat akun<?= icon('arrow-right') ?></button>
</form>

<p class="auth__alt">Sudah punya akun? <a href="<?= e(url('login.php')) ?>">Masuk</a></p>
<?php auth_end();
