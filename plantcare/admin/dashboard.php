<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$admin = require_login('admin');
$range = int_param('rentang', 7) === 14 ? 14 : 7;
$from = add_days(today(), -($range - 1));
// Pastikan tugas pekan berjalan sudah terbentuk untuk semua pengguna aktif.
ensure_tasks(null, add_days(today(), -7), today());

$totalUsers = (int) value('SELECT COUNT(*) FROM users');
$activeUsers = (int) value("SELECT COUNT(*) FROM users WHERE status = 'aktif'");
$plantsTotal = (int) value('SELECT COUNT(*) FROM plants');
$catalogTotal = (int) value('SELECT COUNT(*) FROM plant_catalog');
$week = report_daily(add_days(today(), -6), today());
$weekTotals = report_totals($week);
$daily = $range === 7 ? $week : report_daily($from, today());
$maxBar = max(10, ...array_map(static fn($d) => $d['total'], $daily));
// Tiga langkah garis bantu dengan angka bulat (mis. 0–20–40–60 seperti desain).
$step = (int) (ceil($maxBar / 3 / 10) * 10);
$scale = $step * 3;

$statusFilter = in_array(query_param('status'), ['aktif', 'nonaktif'], true) ? query_param('status') : '';
$userFilters = ['status' => $statusFilter];
$pg = paginate(admin_users_count($userFilters), 5);
$users = admin_users_query($userFilters, $pg['limit'], $pg['offset']);

layout_start(['title' => 'Dashboard admin', 'nav' => 'dashboard']);

ob_start(); ?>
<div class="dropdown" data-dropdown>
    <button type="button" class="btn btn--outline" data-dropdown-toggle aria-expanded="false" aria-haspopup="menu"><?= icon('download') ?>Unduh laporan</button>
    <div class="popover menu" role="menu" data-dropdown-menu hidden>
        <a class="menu__item" role="menuitem" href="<?= e(url('api/export.php?jenis=harian&dari=' . add_days(today(), -6) . '&sampai=' . today())) ?>"><?= icon('file-text') ?>CSV rekap 7 hari</a>
        <a class="menu__item" role="menuitem" href="<?= e(url('api/export.php?jenis=pengguna&dari=' . add_days(today(), -6) . '&sampai=' . today())) ?>"><?= icon('users') ?>CSV kepatuhan pengguna</a>
        <hr class="menu__rule">
        <a class="menu__item" role="menuitem" href="<?= e(url('admin/laporan.php?dari=' . add_days(today(), -6) . '&sampai=' . today() . '&cetak=1')) ?>"><?= icon('printer') ?>Cetak / simpan PDF</a>
    </div>
</div>
<?php $actions = ob_get_clean();

echo page_head('Dashboard admin', 'Pantau aktivitas dan kelola ekosistem PlantCare dalam satu tempat.', ['actions' => $actions]);
?>
<div class="kpis">
    <a class="kpi" href="<?= e(url('admin/pengguna.php')) ?>">
        <p class="kpi__label">Total pengguna</p>
        <p class="kpi__value"><?= num($totalUsers) ?></p>
        <p class="kpi__sub"><?= num($activeUsers) ?> aktif · <?= num($totalUsers - $activeUsers) ?> nonaktif</p>
        <span class="tile"><?= icon('users') ?></span>
    </a>
    <div class="kpi">
        <p class="kpi__label">Tanaman tercatat</p>
        <p class="kpi__value"><?= num($plantsTotal) ?></p>
        <p class="kpi__sub">Dari seluruh pengguna</p>
        <span class="tile"><?= icon('leaf') ?></span>
    </div>
    <a class="kpi" href="<?= e(url('admin/katalog.php')) ?>">
        <p class="kpi__label">Jenis tanaman</p>
        <p class="kpi__value"><?= num($catalogTotal) ?></p>
        <p class="kpi__sub">Referensi dalam katalog</p>
        <span class="tile"><?= icon('layout-grid') ?></span>
    </a>
    <div class="kpi kpi--brand">
        <p class="kpi__label">Kepatuhan perawatan</p>
        <p class="kpi__value"><?= $weekTotals['percent'] ?>%</p>
        <p class="kpi__sub"><?= num($weekTotals['done']) ?> dari <?= num($weekTotals['total']) ?> tugas pekan ini</p>
        <span class="tile"><?= icon('check') ?></span>
    </div>
</div>

<div class="admin-grid">
    <section class="card chart-card" aria-labelledby="h-chart">
        <div class="card__head">
            <div>
                <h2 class="card__title" id="h-chart">Aktivitas perawatan</h2>
                <div class="legend"><span><i class="l-plan"></i>Terjadwal</span><span><i class="l-done"></i>Selesai</span></div>
            </div>
            <form method="get">
                <?php if ($statusFilter): ?><input type="hidden" name="status" value="<?= e($statusFilter) ?>"><?php endif; ?>
                <label><span class="sr-only">Rentang</span>
                    <select class="select select--soft" name="rentang" data-autosubmit>
                        <option value="7"<?= $range === 7 ? ' selected' : '' ?>>7 hari terakhir</option>
                        <option value="14"<?= $range === 14 ? ' selected' : '' ?>>14 hari terakhir</option>
                    </select>
                </label>
            </form>
        </div>
        <div class="chart" role="img" aria-label="Grafik tugas terjadwal dan selesai per hari">
            <div class="chart__grid">
                <?php for ($i = 0; $i <= 3; $i++): ?><div class="chart__line"><span><?= $step * $i ?></span></div><?php endfor; ?>
            </div>
            <div class="chart__bars">
                <?php foreach ($daily as $d): $h1 = $scale ? $d['total'] / $scale * 100 : 0; $h2 = $scale ? $d['done'] / $scale * 100 : 0; ?>
                    <div class="chart__group">
                        <span class="chart__tip"><?= e(date_short($d['date'], false)) ?> · <?= $d['done'] ?>/<?= $d['total'] ?> selesai</span>
                        <span class="chart__bar" style="height: <?= round($h1, 2) ?>%"></span>
                        <span class="chart__bar chart__bar--done" style="height: <?= round($h2, 2) ?>%"><span class="chart__val"><?= $d['done'] ?></span></span>
                        <span class="chart__x"><?= e(date_short($d['date'], false)) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="chart-foot">
            <span><?= e(date_short($daily[0]['date'], false) . ' – ' . date_short(today())) ?></span>
            <span>Diperbarui <?= e(time_dot(now())) ?></span>
        </div>
    </section>

    <section class="card summary-card" aria-labelledby="h-sum">
        <h2 class="card__title" id="h-sum">Ringkasan pekan ini</h2>
        <div class="summary-list">
            <div class="summary-row"><span class="tile tile--brand"><?= icon('check') ?></span><span class="summary-row__label">Tugas selesai</span><span class="summary-row__value"><?= num($weekTotals['done']) ?></span></div>
            <div class="summary-row"><span class="tile tile--warm"><?= icon('clock') ?></span><span class="summary-row__label">Belum selesai</span><span class="summary-row__value"><?= num($weekTotals['pending']) ?></span></div>
            <div class="summary-row"><span class="tile tile--brand"><?= icon('users') ?></span><span class="summary-row__label">Pengguna aktif</span><span class="summary-row__value"><?= num($activeUsers) ?></span></div>
        </div>
        <p class="callout"><?= $weekTotals['percent'] ?>% tugas pekan ini sudah diselesaikan.</p>
    </section>
</div>

<section class="card users-card" aria-labelledby="h-users">
    <div class="card__head">
        <div><h2 class="card__title" id="h-users">Pengguna terbaru</h2><p class="card__sub">Kelola akun, peran, dan status akses pengguna.</p></div>
        <div class="toolbar__group">
            <form method="get">
                <input type="hidden" name="rentang" value="<?= $range ?>">
                <label><span class="sr-only">Status</span>
                    <select class="select select--soft" name="status" data-autosubmit>
                        <option value="">Semua status</option>
                        <option value="aktif"<?= $statusFilter === 'aktif' ? ' selected' : '' ?>>Aktif</option>
                        <option value="nonaktif"<?= $statusFilter === 'nonaktif' ? ' selected' : '' ?>>Nonaktif</option>
                    </select>
                </label>
            </form>
            <button type="button" class="btn btn--primary btn--sm" data-modal-open="user-modal" style="height:36px"><?= icon('plus') ?>Tambah pengguna</button>
        </div>
    </div>
    <div class="table-wrap">
        <table class="table table--admin">
            <thead><tr><th style="width:30%">Nama pengguna</th><th>Peran</th><th>Tanaman</th><th>Status</th><th>Terakhir aktif</th><th class="col-action">Aksi</th></tr></thead>
            <tbody><?= admin_user_rows($users, (int) $admin['id']) ?></tbody>
        </table>
    </div>
    <div class="table-foot">
        <span>Menampilkan <?= $pg['from'] ?>–<?= $pg['to'] ?> dari <?= num($pg['total']) ?> pengguna</span>
        <a class="link" href="<?= e(url('admin/pengguna.php')) ?>">Kelola semua</a>
        <?= pagination($pg['page'], $pg['pages']) ?>
    </div>
</section>

<?php
require APP_ROOT . '/includes/partials/user-modal.php';
layout_end();
