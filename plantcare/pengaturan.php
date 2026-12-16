<?php
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();
$uid = (int) $user['id'];
$admin = is_admin($user);

if ($admin) {
    $stats = [
        [value('SELECT COUNT(*) FROM users'), 'Pengguna'],
        [value('SELECT COUNT(*) FROM plant_catalog'), 'Katalog'],
        [value('SELECT COUNT(*) FROM care_rules'), 'Aturan'],
    ];
} else {
    $stats = [
        [value('SELECT COUNT(*) FROM plants WHERE user_id = ?', [$uid]), 'Tanaman'],
        [value('SELECT COUNT(*) FROM growth_notes WHERE user_id = ?', [$uid]), 'Catatan'],
        [max(1, days_between($user['created_at'], today())), 'Hari bergabung'],
    ];
}

layout_start(['title' => 'Profil & pengaturan', 'nav' => 'pengaturan']);
echo page_head($admin ? 'Pengaturan' : 'Profil & pengaturan', 'Kelola data akun, kata sandi, dan cara PlantCare mengingatkanmu.', ['eyebrow' => $admin ? 'Akun administrator' : 'Akun kamu']);
?>
<div class="settings">
    <div class="settings__stack">
        <section class="card profile-card">
            <?= avatar($user['name'], 'lg') ?>
            <p class="profile-card__name"><?= e($user['name']) ?></p>
            <p class="profile-card__mail"><?= e($user['email']) ?></p>
            <div style="margin-top:12px"><?= badge($admin ? 'Administrator' : 'Pengguna', 'ok') ?></div>
            <div class="profile-card__stats">
                <?php foreach ($stats as [$n, $label]): ?>
                    <div><strong><?= num((int) $n) ?></strong><span><?= e($label) ?></span></div>
                <?php endforeach; ?>
            </div>
        </section>

        <nav class="card only-mobile" style="flex-direction:column;padding:6px 18px" aria-label="Menu profil">
            <div class="menu-list">
                <?php if ($admin): ?>
                    <a class="menu-list__item" href="<?= e(url('admin/aturan.php')) ?>"><span class="tile tile--brand"><?= icon('calendar-days') ?></span>Aturan perawatan<?= icon('chevron-right') ?></a>
                <?php else: ?>
                    <a class="menu-list__item" href="<?= e(url('user/catatan.php')) ?>"><span class="tile tile--leaf"><?= icon('file-text') ?></span>Catatan pertumbuhan<?= icon('chevron-right') ?></a>
                    <a class="menu-list__item" href="<?= e(url('user/riwayat.php')) ?>"><span class="tile tile--brand"><?= icon('history') ?></span>Riwayat aktivitas<?= icon('chevron-right') ?></a>
                <?php endif; ?>
                <a class="menu-list__item" href="<?= e(url('bantuan.php')) ?>"><span class="tile tile--mist"><?= icon('circle-help') ?></span>Pusat bantuan<?= icon('chevron-right') ?></a>
                <form method="post" action="<?= e(url('logout.php')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="menu-list__item menu-list__item--danger" style="width:100%"><span class="tile" style="background:var(--danger-bg);color:var(--danger-fg)"><?= icon('log-out') ?></span>Keluar</button>
                </form>
            </div>
        </nav>
    </div>

    <div class="settings__stack">
        <section class="card settings-section" aria-labelledby="h-profile">
            <div class="card__head"><div><h2 class="card__title" id="h-profile">Data profil</h2><p class="card__sub">Nama ini tampil di sapaan Beranda.</p></div></div>
            <form class="form" method="post" action="<?= e(url('api/account.php')) ?>" data-ajax="reload" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="profile">
                <div class="form-grid">
                    <div class="field">
                        <label class="field__label" for="p-name">Nama lengkap</label>
                        <input class="input" id="p-name" name="name" value="<?= e($user['name']) ?>" maxlength="100" required>
                        <?= field_error('name') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="p-city">Kota <small>opsional</small></label>
                        <input class="input" id="p-city" name="city" value="<?= e($user['city'] ?? '') ?>" maxlength="100">
                    </div>
                    <div class="field span-2">
                        <label class="field__label" for="p-email">Email</label>
                        <input class="input" id="p-email" name="email" type="email" value="<?= e($user['email']) ?>" required>
                        <?= field_error('email') ?>
                    </div>
                </div>
                <div class="form-actions"><button type="submit" class="btn btn--primary"><?= icon('check') ?>Simpan profil</button></div>
            </form>
        </section>

        <?php if (!$admin): ?>
        <section class="card settings-section" aria-labelledby="h-pref">
            <div class="card__head"><div><h2 class="card__title" id="h-pref">Pengingat</h2><p class="card__sub">Notifikasi muncul di lonceng saat kamu membuka PlantCare.</p></div></div>
            <form class="form" method="post" action="<?= e(url('api/account.php')) ?>" data-ajax novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="preferences">
                <div>
                    <div class="pref-row">
                        <div><p class="pref-row__title">Ringkasan tugas harian</p><p class="pref-row__text">Contoh: “2 perawatan menanti hari ini”.</p></div>
                        <label class="switch"><span class="sr-only">Aktifkan pengingat harian</span><input type="checkbox" name="notify_reminder" value="1"<?= (int) $user['notify_reminder'] ? ' checked' : '' ?>></label>
                    </div>
                    <div class="pref-row">
                        <div><p class="pref-row__title">Kirim mulai pukul</p><p class="pref-row__text">Pengingat tidak muncul sebelum jam ini.</p></div>
                        <input class="input" type="time" name="reminder_time" value="<?= e(substr($user['reminder_time'], 0, 5)) ?>" style="width:120px" aria-label="Jam pengingat">
                    </div>
                </div>
                <div class="form-actions"><button type="submit" class="btn btn--primary"><?= icon('check') ?>Simpan pengingat</button></div>
            </form>
        </section>
        <?php endif; ?>

        <section class="card settings-section" aria-labelledby="h-pass">
            <div class="card__head"><div><h2 class="card__title" id="h-pass">Kata sandi</h2><p class="card__sub">Gunakan minimal 8 karakter yang sulit ditebak.</p></div></div>
            <form class="form" method="post" action="<?= e(url('api/account.php')) ?>" data-ajax="reload" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="password">
                <div class="form-grid">
                    <div class="field span-2">
                        <label class="field__label" for="pw-current">Kata sandi saat ini</label>
                        <input class="input" id="pw-current" type="password" name="current" autocomplete="current-password" required>
                        <?= field_error('current') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="pw-new">Kata sandi baru</label>
                        <input class="input" id="pw-new" type="password" name="new" autocomplete="new-password" required>
                        <?= field_error('new') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="pw-confirm">Ulangi kata sandi baru</label>
                        <input class="input" id="pw-confirm" type="password" name="confirm" autocomplete="new-password" required>
                        <?= field_error('confirm') ?>
                    </div>
                </div>
                <div class="form-actions"><button type="submit" class="btn btn--outline"><?= icon('lock') ?>Ganti kata sandi</button></div>
            </form>
        </section>
    </div>
</div>
<?php layout_end();
