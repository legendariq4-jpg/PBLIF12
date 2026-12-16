<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$user = require_login('user');
$uid = (int) $user['id'];
ensure_user_window($uid);
ensure_daily_reminder($user);

$tasks = tasks_on($uid, today());
$progress = day_progress($tasks);
$pendingTasks = array_values(array_filter($tasks, static fn($t) => $t['status'] === 'pending'));
$plants = user_plants($uid);
$plantCount = count($plants);
// Tanaman yang punya tugas hari ini tampil lebih dulu.
usort($plants, static fn($a, $b) => [$b['priority'], $a['id']] <=> [$a['priority'], $b['id']]);
$activities = activity_feed($uid, 3);

layout_start(['title' => 'Beranda', 'nav' => 'beranda']);
?>
<header class="page-head">
    <div class="page-head__text">
        <p class="eyebrow only-mobile">PlantCare</p>
        <h1 class="page-title">Halo, <?= e($user['name']) ?>!</h1>
        <p class="page-sub only-desktop">Tanaman terawat, hari pun terasa lebih segar.</p>
        <p class="page-sub only-mobile"><?= e(date_long(today())) ?></p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--primary" href="<?= e(url('user/tanaman-form.php')) ?>"><?= icon('plus') ?>Tambah tanaman</a>
    </div>
    <div class="page-head__mobile only-mobile"><?= notif_button('icon-btn--soft') ?></div>
</header>

<div class="home-grid">
    <section class="hero" aria-label="Ringkasan hari ini">
        <div>
            <p class="hero__eyebrow">Kebun kecilmu, cerita besarmu</p>
            <h2 class="hero__title">Sedikit perhatian, tumbuh lebih bahagia.</h2>
            <p class="hero__text" data-progress-text><?= e($progress['text']) ?></p>
        </div>
        <div class="hero__stat">
            <p class="hero__stat-value"><span data-progress-done><?= $progress['done'] ?></span> dari <span data-progress-total><?= $progress['total'] ?></span></p>
            <p class="hero__stat-label">perawatan selesai</p>
            <div class="hero__bar"><span data-progress-bar style="width: <?= $progress['percent'] ?>%"></span></div>
        </div>
        <div class="hero__ring" aria-hidden="true">
            <strong><span data-progress-done><?= $progress['done'] ?></span>/<span data-progress-total><?= $progress['total'] ?></span></strong>
            <span>selesai</span>
        </div>
    </section>

    <div class="stats-pair">
        <a class="stat" href="<?= e(url('user/tanaman.php')) ?>">
            <?= icon('leaf') ?>
            <p class="stat__value"><?= $plantCount ?></p>
            <p class="stat__label">Tanaman saya</p>
            <p class="stat__sub">Tumbuh bersama kamu</p>
        </a>
        <a class="stat" href="<?= e(url('user/jadwal.php')) ?>">
            <?= icon('droplet') ?>
            <p class="stat__value" data-progress-pending><?= $progress['pending'] ?></p>
            <p class="stat__label">Perlu perhatian</p>
            <p class="stat__sub">Jadwal hari ini</p>
        </a>
    </div>

    <section class="home-plants" aria-labelledby="h-plants">
        <div class="section-head">
            <h2 class="section-title" id="h-plants">Tanaman saya</h2>
            <span class="section-meta only-mobile"><?= $plantCount ?> tanaman</span>
            <?php if ($plantCount): ?>
                <a class="link only-desktop" href="<?= e(url('user/tanaman.php')) ?>" style="margin-right:26px">Lihat <?= $plantCount ?> tanaman</a>
                <a class="link only-mobile" href="<?= e(url('user/tanaman.php')) ?>">Lihat semua</a>
            <?php endif; ?>
        </div>
        <?php if ($plants): ?>
            <div class="plant-rail">
                <?php foreach (array_slice($plants, 0, 6) as $p): ?>
                    <?= plant_card($p) ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card"><?= empty_state('sprout', 'Belum ada tanaman', 'Tambahkan tanaman pertamamu. Jadwal siram dan pupuk akan tersusun otomatis dari katalog.', '<a class="btn btn--primary" href="' . e(url('user/tanaman-form.php')) . '">' . icon('plus') . 'Tambah tanaman</a>') ?></div>
        <?php endif; ?>
    </section>

    <section class="card today-card" aria-labelledby="h-today">
        <h2 class="card__title" id="h-today">Perawatan hari ini</h2>
        <p class="card__sub"><?= e(ID_DAYS[(int) date('w')] . ', ' . date('j') . ' ' . ID_MONTHS[(int) date('n')]) ?></p>
        <div class="task-list">
            <?php foreach ($tasks as $t): ?>
                <?= task_item($t, 'list') ?>
            <?php endforeach; ?>
            <?php if (!$tasks): ?>
                <?= empty_state('sun', 'Hari yang santai', 'Tidak ada perawatan terjadwal hari ini.') ?>
            <?php endif; ?>
        </div>
        <a class="card__foot" href="<?= e(url('user/jadwal.php')) ?>">Buka jadwal lengkap<?= icon('arrow-right') ?></a>
    </section>

    <section class="mobile-attn only-mobile" aria-labelledby="h-attn">
        <div class="section-head">
            <h2 class="section-title" id="h-attn">Butuh perhatian</h2>
            <span class="section-meta" data-pending-label><?= $progress['pending'] ?> tugas</span>
        </div>
        <div class="mobile-tasks">
            <?php foreach ($pendingTasks as $t): ?>
                <?= task_item($t, 'link') ?>
            <?php endforeach; ?>
            <?php if (!$pendingTasks): ?>
                <div class="card"><?= empty_state('circle-check', 'Semua beres', 'Tidak ada perawatan yang menunggu. Nikmati harimu!') ?></div>
            <?php endif; ?>
        </div>
    </section>

    <section class="card history-card span-full" aria-labelledby="h-history">
        <div class="card__head">
            <h2 class="card__title" id="h-history">Riwayat terbaru</h2>
            <a class="link" href="<?= e(url('user/riwayat.php')) ?>" style="margin-right:20px">Semua aktivitas</a>
        </div>
        <?php if ($activities): ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th style="width:24%">Tanaman</th><th style="width:33%">Aktivitas</th><th style="width:25%">Tanggal</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php foreach ($activities as $a): ?>
                            <tr>
                                <td><?= e($a['plant_name'] ?? '—') ?></td>
                                <td><?= e($a['description']) ?></td>
                                <td><?= e(datetime_short($a['created_at'])) ?></td>
                                <td><?= badge('Tercatat', 'ok badge--square', 'check') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <?= empty_state('history', 'Belum ada aktivitas', 'Aktivitas perawatan dan catatan akan muncul di sini.') ?>
        <?php endif; ?>
    </section>
</div>
<?php layout_end();
