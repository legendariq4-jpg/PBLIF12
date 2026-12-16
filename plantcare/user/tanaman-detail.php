<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$user = require_login('user');
$uid = (int) $user['id'];
$plant = owned_plant(int_param('id'), $uid);
if (!$plant) {
    flash('error', 'Tanaman tidak ditemukan.');
    redirect('user/tanaman.php');
}
$pid = (int) $plant['id'];
ensure_user_window($uid);

$schedules = schedules_for_plants([$pid])[$pid] ?? [];
$todayTasks = array_values(array_filter(tasks_on($uid, today()), static fn($t) => (int) $t['plant_id'] === $pid));
$waterToday = null;
foreach ($todayTasks as $t) {
    if ($t['care_type'] === 'siram') {
        $waterToday = $t;
    }
}
$wateredToday = $waterToday
    ? $waterToday['status'] === 'done'
    : (bool) value("SELECT id FROM activity_logs WHERE plant_id = ? AND type = 'perawatan' AND description LIKE 'Penyiraman%' AND created_at >= ? LIMIT 1", [$pid, today() . ' 00:00:00']);
$notes = rows('SELECT * FROM growth_notes WHERE plant_id = ? ORDER BY noted_at DESC, id DESC LIMIT 6', [$pid]);
$latest = $notes[0] ?? null;
$history = activity_feed($uid, 6, 0, ['plant' => $pid]);
$daysCared = max(0, days_between($plant['acquired_at'], today()));
$water = $schedules['siram'] ?? null;
$feed = $schedules['pupuk'] ?? null;

$notePlants = rows('SELECT id, name, location FROM plants WHERE user_id = ? ORDER BY name', [$uid]);
$notePlantId = $pid;
$schedPlants = $notePlants;
$schedPlantId = $pid;

function detail_menu(array $plant): string
{
    $pid = (int) $plant['id'];
    ob_start(); ?>
    <div class="dropdown" data-dropdown>
        <button type="button" class="icon-btn" data-dropdown-toggle aria-expanded="false" aria-haspopup="menu" aria-label="Menu tanaman"><?= icon('ellipsis') ?></button>
        <div class="popover menu" role="menu" data-dropdown-menu hidden>
            <a class="menu__item" role="menuitem" href="<?= e(url('user/tanaman-form.php?id=' . $pid)) ?>"><?= icon('pencil') ?>Ubah tanaman</a>
            <button type="button" class="menu__item" role="menuitem" data-modal-open="note-modal"><?= icon('notebook-pen') ?>Tulis catatan</button>
            <button type="button" class="menu__item" role="menuitem" data-modal-open="schedule-modal"><?= icon('calendar-plus') ?>Tambah jadwal</button>
            <hr class="menu__rule">
            <button type="button" class="menu__item menu__item--danger" role="menuitem"
                data-confirm="<?= e($plant['name']) ?> beserta jadwal, catatan, dan riwayatnya akan dihapus permanen."
                data-confirm-title="Hapus tanaman ini?" data-confirm-ok="Hapus tanaman"
                data-action-url="api/plants.php" data-payload="<?= e(json_encode(['action' => 'delete', 'id' => $pid])) ?>"><?= icon('trash-2') ?>Hapus tanaman</button>
        </div>
    </div>
    <?php return (string) ob_get_clean();
}

function water_button(int $pid, bool $done): string
{
    return '<button type="button" class="btn btn--primary btn--lg btn--block water-btn' . ($done ? ' is-done' : '') . '" data-water-plant="' . $pid . '">'
        . icon($done ? 'circle-check' : 'check') . ($done ? 'Sudah disiram hari ini' : 'Tandai sudah disiram') . '</button>';
}

layout_start(['title' => $plant['name'], 'nav' => 'tanaman-detail']);
?>
<div class="m-topbar">
    <a class="icon-btn" href="<?= e(url('user/tanaman.php')) ?>" aria-label="Kembali"><?= icon('chevron-left') ?></a>
    <p class="m-topbar__title">Detail tanaman</p>
    <?= detail_menu($plant) ?>
</div>

<nav class="crumbs only-desktop" aria-label="Lokasi halaman">
    <a href="<?= e(url('user/tanaman.php')) ?>">Tanaman saya</a><?= icon('chevron-right') ?><span aria-current="page"><?= e($plant['name']) ?></span>
</nav>

<div class="detail">
    <div class="detail__aside">
        <div class="detail__photo">
            <img src="<?= e(plant_photo($plant)) ?>" alt="Foto <?= e($plant['name']) ?>">
            <?= health_badge($plant['health_status'], true) ?>
        </div>
        <div class="only-desktop stack-12">
            <?= water_button($pid, $wateredToday) ?>
            <?php if ($plant['care_tip']): ?>
                <div class="tip"><?= icon('leaf') ?><div><p class="tip__title">Tips merawat <?= e($plant['catalog_name']) ?></p><p class="tip__text"><?= e($plant['care_tip']) ?></p></div></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="detail__main">
        <div class="detail__title-row">
            <div>
                <h1 class="detail__name"><?= e($plant['name']) ?></h1>
                <p class="detail__latin"><?= e($plant['latin_name'] ?: 'Nama latin belum diisi') ?></p>
            </div>
            <div class="detail__tools">
                <a class="edit-fab" href="<?= e(url('user/tanaman-form.php?id=' . $pid)) ?>" aria-label="Ubah tanaman"><?= icon('pencil') ?></a>
                <span class="only-desktop"><?= detail_menu($plant) ?></span>
            </div>
        </div>

        <div class="facts">
            <div class="fact"><?= icon('droplet') ?><p class="fact__label">Penyiraman</p><p class="fact__value"><?= $water ? e(interval_label((int) $water['interval_days'])) : 'Belum diatur' ?></p></div>
            <div class="fact"><?= icon('sun') ?><p class="fact__label">Cahaya</p><p class="fact__value"><?= e($plant['light'] ?: '—') ?></p></div>
            <div class="fact"><?= icon('leaf') ?><p class="fact__label">Pemupukan</p><p class="fact__value"><?= $feed ? e(interval_label((int) $feed['interval_days'])) : 'Belum diatur' ?></p></div>
        </div>

        <div class="place">
            <?= icon('map-pin') ?>
            <div class="place__body">
                <p class="place__title"><?= e($plant['location']) ?></p>
                <p class="place__sub">Ditambahkan <?= e(date_short($plant['acquired_at'])) ?></p>
            </div>
            <div class="place__days"><strong><?= $daysCared ?> hari</strong><span>dirawat</span></div>
        </div>

        <section class="note-latest" aria-labelledby="h-note">
            <div class="note-latest__head">
                <h2 class="note-latest__title" id="h-note">Catatan pertumbuhan</h2>
                <?php if ($latest): ?><span class="note-latest__date"><?= e(date_short($latest['noted_at'])) ?></span><?php endif; ?>
            </div>
            <p class="note-latest__text"><?= $latest ? e($latest['note']) : 'Belum ada catatan. Tulis perkembangan pertama ' . e($plant['name']) . ' agar bisa dibandingkan nanti.' ?></p>
            <a class="note-latest__link" href="<?= e(url('user/riwayat.php?tanaman=' . $pid)) ?>">Lihat riwayat perawatan<?= icon('arrow-right') ?></a>
        </section>

        <div class="water-sticky only-mobile"><?= water_button($pid, $wateredToday) ?></div>

        <section class="card" aria-labelledby="h-sched">
            <div class="card__head">
                <div><h2 class="card__title" id="h-sched">Jadwal rutin</h2><p class="card__sub">Tugas berikutnya dihitung otomatis.</p></div>
                <button type="button" class="btn btn--soft btn--sm" data-modal-open="schedule-modal"><?= icon('plus') ?>Jadwal</button>
            </div>
            <div class="sched-list">
                <?php foreach ($schedules as $s): $active = (bool) (int) $s['is_active']; ?>
                    <div class="sched<?= $active ? '' : ' is-off' ?>" data-toggle-row>
                        <?= icon_tile($s['care_type']) ?>
                        <div class="sched__body">
                            <p class="sched__title"><?= e(care($s['care_type'])['label']) ?> · <?= e(interval_label((int) $s['interval_days'])) ?></p>
                            <p class="sched__meta">Pukul <?= e(time_dot($s['care_time'])) ?><?= $active ? ' · Berikutnya ' . e(due_phrase(next_due_date($s, today()))) : ' · Nonaktif' ?></p>
                        </div>
                        <button type="button" class="icon-btn icon-btn--sm icon-btn--line" aria-label="Ubah jadwal <?= e(care($s['care_type'])['label']) ?>" data-modal-open="schedule-modal"
                            data-modal-data="<?= e(json_encode(['id' => (int) $s['id'], 'plant_id' => $pid, 'care_type' => $s['care_type'], 'interval_days' => (int) $s['interval_days'], 'care_time' => substr($s['care_time'], 0, 5), 'start_date' => $s['start_date'], 'is_active' => (int) $s['is_active']])) ?>"><?= icon('pencil') ?></button>
                        <label class="switch" title="Aktif/nonaktif"><span class="sr-only">Aktifkan jadwal <?= e(care($s['care_type'])['label']) ?></span>
                            <input type="checkbox"<?= $active ? ' checked' : '' ?> data-toggle-url="api/schedules.php" data-payload="<?= e(json_encode(['action' => 'toggle', 'id' => (int) $s['id']])) ?>">
                        </label>
                    </div>
                <?php endforeach; ?>
                <?php if (!$schedules): ?>
                    <?= empty_state('calendar-plus', 'Belum ada jadwal', 'Tambahkan jadwal siram atau pupuk agar pengingat muncul otomatis.') ?>
                <?php endif; ?>
            </div>
        </section>

        <section class="card" aria-labelledby="h-notes">
            <div class="card__head" style="margin-bottom:8px">
                <div><h2 class="card__title" id="h-notes">Jurnal <?= e($plant['name']) ?></h2><p class="card__sub"><?= count($notes) ? count($notes) . ' catatan terbaru' : 'Belum ada catatan' ?></p></div>
                <button type="button" class="btn btn--soft btn--sm" data-modal-open="note-modal"><?= icon('notebook-pen') ?>Tulis</button>
            </div>
            <?php if ($notes): ?>
                <div class="sched-list">
                    <?php foreach ($notes as $n): ?>
                        <div class="sched">
                            <span class="tile tile--leaf"><?= icon('sprout') ?></span>
                            <div class="sched__body">
                                <p class="sched__title"><?= e($n['title']) ?></p>
                                <p class="sched__meta"><?= e(date_short($n['noted_at'])) ?><?= $n['height_cm'] !== null ? ' · ' . e(format_cm($n['height_cm'])) : '' ?><?= $n['leaf_count'] !== null ? ' · ' . (int) $n['leaf_count'] . ' daun' : '' ?></p>
                            </div>
                            <?= health_badge($n['plant_condition']) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <a class="card__foot" href="<?= e(url('user/catatan.php?tanaman=' . $pid)) ?>">Buka semua catatan<?= icon('arrow-right') ?></a>
            <?php else: ?>
                <?= empty_state('notebook-pen', 'Jurnal masih kosong', 'Catat tinggi, jumlah daun, atau perubahan warna untuk memantau pertumbuhan.') ?>
            <?php endif; ?>
        </section>

        <section class="card" aria-labelledby="h-hist">
            <div class="card__head" style="margin-bottom:8px"><h2 class="card__title" id="h-hist">Riwayat perawatan</h2></div>
            <?php if ($history): ?>
                <div class="sched-list">
                    <?php foreach ($history as $h): ?>
                        <div class="sched">
                            <span class="tile <?= $h['type'] === 'catatan' ? 'tile--leaf' : 'tile--brand' ?>"><?= icon($h['type'] === 'catatan' ? 'file-text' : ($h['type'] === 'tanaman' ? 'sprout' : 'check')) ?></span>
                            <div class="sched__body"><p class="sched__title"><?= e($h['description']) ?></p><p class="sched__meta"><?= e(datetime_short($h['created_at'])) ?></p></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <a class="card__foot" href="<?= e(url('user/riwayat.php?tanaman=' . $pid)) ?>">Lihat semua riwayat<?= icon('arrow-right') ?></a>
            <?php else: ?>
                <?= empty_state('history', 'Belum ada riwayat', 'Riwayat muncul setelah kamu menyelesaikan perawatan.') ?>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php
require APP_ROOT . '/includes/partials/note-modal.php';
require APP_ROOT . '/includes/partials/schedule-modal.php';
layout_end();
