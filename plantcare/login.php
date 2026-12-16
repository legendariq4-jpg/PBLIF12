<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth-layout.php';

if (current_user()) {
    redirect(home_path());
}

$error = '';
$email = '';

if (is_post()) {
    $email = input('email');
    $password = (string) ($_POST['password'] ?? '');
    if (!csrf_valid()) {
        $error = 'Sesi formulir kedaluwarsa. Silakan coba lagi.';
    } elseif ($email === '' || $password === '') {
        $error = 'Isi email dan kata sandi terlebih dahulu.';
    } else {
        $result = attempt_login($email, $password);
        if ($result['ok']) {
            $first = explode(' ', $result['user']['name'])[0];
            flash('ok', 'Selamat datang kembali, ' . $first . '!');
            $next = query_param('next');
            $base = base_path() . '/';
            if ($next !== '' && str_starts_with($next, $base) && !str_starts_with($next, '//') && !str_contains($next, 'logout')) {
                redirect($next);
            }
            redirect(home_path($result['user']));
        }
        $error = $result['message'];
    }
}

auth_start('Masuk');
?>
<p class="eyebrow">Selamat datang kembali</p>
<h1 class="page-title" style="margin-top:8px">Masuk ke PlantCare</h1>
<p class="page-sub">Lanjutkan rutinitas hijau dan lihat tanaman mana yang menunggumu hari ini.</p>

<form class="form" method="post" novalidate>
    <?= csrf_field() ?>
    <?php if ($error): ?>
        <div class="form-alert" role="alert"><?= icon('circle-alert') ?><span><?= e($error) ?></span></div>
    <?php endif; ?>
    <div class="field">
        <label class="field__label" for="email">Email</label>
        <div class="input-icon">
            <?= icon('mail') ?>
            <input class="input" id="email" name="email" type="email" autocomplete="email" placeholder="nama@email.com" value="<?= e($email) ?>" required>
        </div>
    </div>
    <div class="field">
        <label class="field__label" for="password">Kata sandi</label>
        <div class="input-icon">
            <?= icon('lock') ?>
            <input class="input" id="password" name="password" type="password" autocomplete="current-password" placeholder="Minimal 8 karakter" required>
            <button type="button" class="input-icon__btn" data-toggle-password aria-label="Tampilkan kata sandi"><?= icon('eye') ?></button>
        </div>
    </div>
    <button type="submit" class="btn btn--primary btn--lg btn--block">Masuk<?= icon('arrow-right') ?></button>
</form>

<p class="auth__alt">Belum punya akun? <a href="<?= e(url('register.php')) ?>">Daftar gratis</a></p>

<div class="demo">
    <div class="demo__list">
        <button type="button" class="demo__btn" data-fill-login="sahabat@hijau.com"><strong>Sahabat Hijau</strong><span>Pengguna</span></button>
        <button type="button" class="demo__btn" data-fill-login="admin@plantcare.app"><strong>Admin PlantCare</strong><span>Administrator</span></button>
    </div>
</div>
<?php auth_end();
