<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

require_login('admin');
$to = query_param('sampai', today());
$from = query_param('dari', add_days(today(), -29));
if (!valid_date($to) || $to > today()) {
    $to = today();
}
if (!valid_date($from) || $from > $to) {
    $from = add_days($to, -29);
}
if (days_between($from, $to) > 366) {
    $from = add_days($to, -366);
}
ensure_tasks(null, max($from, add_days(today(), -7)), $to);

$daily = report_daily($from, $to);
$totals = report_totals($daily);
$byType = report_by_type($from, $to);
$byUser = report_by_user($from, $to, 12);
$newPlants = (int) value('SELECT COUNT(*) FROM plants WHERE acquired_at BETWEEN ? AND ?', [$from, $to]);
$newNotes = (int) value('SELECT COUNT(*) FROM growth_notes WHERE noted_at BETWEEN ? AND ?', [$from . ' 00:00:00', $to . ' 23:59:59']);
$newUsers = (int) value("SELECT COUNT(*) FROM users WHERE role = 'user' AND created_at BETWEEN ? AND ?", [$from . ' 00:00:00', $to . ' 23:59:59']);
$period = date_long($from, false) . ' – ' . date_long($to, false);
$qs = 'dari=' . $from . '&sampai=' . $to;
$presets = [
    '7 hari' => [add_days(today(), -6), today()],
    '30 hari' => [add_days(today(), -29), today()],
    'Bulan ini' => [date('Y-m-01'), today()],
];

layout_start(['title' => 'Laporan', 'nav' => 'laporan', 'body_class' => query_param('cetak') ? 'auto-print' : '']);
echo page_head('Laporan perawatan', 'Rekap kepatuhan perawatan seluruh pengguna aktif. Unduh CSV atau simpan sebagai PDF.', [
    'eyebrow' => 'Ruang admin',
    'actions' => '<a class="btn btn--outline" href="' . e(url('api/export.php?jenis=harian&' . $qs)) . '">' . icon('download') . 'CSV harian</a>'
        . '<button type="button" class="btn btn--primary" onclick="window.print()">' . icon('printer') . 'Cetak / PDF</button>',
    'mobile_action' => '<button type="button" class="icon-btn icon-btn--soft" onclick="window.print()" aria-label="Cetak laporan">' . icon('printer') . '</button>',
]);
?>
<div class="print-head print-only">
    <div><span class="brand"><span class="brand__mark"><?= icon('leaf') ?></span><span class="brand__word">plantcare</span></span>
        <p style="margin-top:10px;font-size:16px;font-weight:600;color:var(--green-900)">Laporan Perawatan Tanaman</p>
        <p class="muted">Periode <?= e($period) ?></p></div>
    <p class="muted" style="text-align:right">Dicetak <?= e(datetime_short(now())) ?><br>oleh <?= e(current_user()['name']) ?></p>
</div>

<form class="card report-filters no-print" method="get" style="margin-bottom:24px">
    <div class="field"><label class="field__label" for="r-from">Dari</label><input class="input" id="r-from" type="date" name="dari" value="<?= e($from) ?>" max="<?= e(today()) ?>"></div>
    <div class="field"><label class="field__label" for="r-to">Sampai</label><input class="input" id="r-to" type="date" name="sampai" value="<?= e($to) ?>" max="<?= e(today()) ?>"></div>
    <button type="submit" class="btn btn--primary" style="height:40px"><?= icon('filter') ?>Terapkan</button>
    <div class="chips" style="margin-left:auto">
        <?php foreach ($presets as $label => [$pf, $pt]): ?>
            <a class="chip<?= $pf === $from && $pt === $to ? ' is-active' : '' ?>" href="?dari=<?= e($pf) ?>&amp;sampai=<?= e($pt) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
</form>

<div class="kpis">
    <div class="kpi kpi--brand">
        <p class="kpi__label">Kepatuhan perawatan</p>
        <p class="kpi__value"><?= $totals['percent'] ?>%</p>
        <p class="kpi__sub"><?= num($totals['done']) ?> dari <?= num($totals['total']) ?> tugas</p>
        <span class="tile"><?= icon('check') ?></span>
    </div>
    <div class="kpi"><p class="kpi__label">Belum selesai</p><p class="kpi__value"><?= num($totals['pending']) ?></p><p class="kpi__sub">Tugas terlewat atau tertunda</p><span class="tile"><?= icon('clock') ?></span></div>
    <div class="kpi"><p class="kpi__label">Tanaman baru</p><p class="kpi__value"><?= num($newPlants) ?></p><p class="kpi__sub"><?= num($newUsers) ?> pengguna baru</p><span class="tile"><?= icon('sprout') ?></span></div>
    <div class="kpi"><p class="kpi__label">Catatan pertumbuhan</p><p class="kpi__value"><?= num($newNotes) ?></p><p class="kpi__sub">Ditulis pada periode ini</p><span class="tile"><?= icon('file-text') ?></span></div>
</div>

<div class="report-grid">
    <section class="card">
        <div class="card__head" style="margin-bottom:10px"><h2 class="card__title">Per jenis perawatan</h2><a class="link no-print" href="<?= e(url('api/export.php?jenis=perawatan&' . $qs)) ?>"><?= icon('download') ?>CSV</a></div>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Perawatan</th><th class="num">Tugas</th><th class="num">Selesai</th><th style="width:38%">Kepatuhan</th></tr></thead>
            <tbody>
                <?php foreach ($byType as $r): $pct = percent($r['done'], $r['total']); ?>
                    <tr><td><span class="rule-type"><?= icon_tile($r['type']) ?><?= e(care($r['type'])['label']) ?></span></td><td class="num"><?= num($r['total']) ?></td><td class="num"><?= num($r['done']) ?></td>
                        <td><div class="bar-inline"><div class="progress"><div class="progress__bar" style="width:<?= $pct ?>%"></div></div><span><?= $pct ?>%</span></div></td></tr>
                <?php endforeach; ?>
                <?php if (!$byType): ?><tr><td colspan="4" class="tone-muted">Belum ada tugas pada periode ini.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </section>

    <section class="card">
        <div class="card__head" style="margin-bottom:10px"><h2 class="card__title">Kepatuhan per pengguna</h2><a class="link no-print" href="<?= e(url('api/export.php?jenis=pengguna&' . $qs)) ?>"><?= icon('download') ?>CSV</a></div>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Pengguna</th><th class="num">Tanaman</th><th class="num">Tugas</th><th style="width:34%">Kepatuhan</th></tr></thead>
            <tbody>
                <?php foreach ($byUser as $u): ?>
                    <tr><td><p class="cell-user__name"><?= e($u['name']) ?></p><p class="cell-user__mail"><?= $u['status'] === 'aktif' ? e($u['email']) : 'Nonaktif' ?></p></td>
                        <td class="num"><?= (int) $u['plants'] ?></td><td class="num"><?= num((int) $u['done']) ?>/<?= num((int) $u['total']) ?></td>
                        <td><div class="bar-inline"><div class="progress"><div class="progress__bar" style="width:<?= $u['percent'] ?>%"></div></div><span><?= (int) $u['total'] ? $u['percent'] . '%' : '—' ?></span></div></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>

    <section class="card span-full">
        <div class="card__head" style="margin-bottom:10px"><div><h2 class="card__title">Rekap harian</h2><p class="card__sub"><?= e($period) ?></p></div><a class="link no-print" href="<?= e(url('api/export.php?jenis=harian&' . $qs)) ?>"><?= icon('download') ?>CSV</a></div>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Tanggal</th><th class="num">Terjadwal</th><th class="num">Selesai</th><th class="num">Belum</th><th style="width:34%">Kepatuhan</th></tr></thead>
            <tbody>
                <?php foreach (array_reverse($daily) as $d): $pct = percent($d['done'], $d['total']); ?>
                    <tr><td class="strong"><?= e(date_long($d['date'])) ?></td><td class="num"><?= num($d['total']) ?></td><td class="num"><?= num($d['done']) ?></td><td class="num"><?= num($d['total'] - $d['done']) ?></td>
                        <td><div class="bar-inline"><div class="progress"><div class="progress__bar" style="width:<?= $pct ?>%"></div></div><span><?= $d['total'] ? $pct . '%' : '—' ?></span></div></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>
</div>
<script>if (document.body.classList.contains('auto-print')) window.addEventListener('load', () => setTimeout(() => window.print(), 400));</script>
<?php layout_end();
