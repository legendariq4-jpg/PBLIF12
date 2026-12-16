<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$user = require_login('user');
$uid = (int) $user['id'];

$selected = query_param('tanggal', today());
if (!valid_date($selected)) {
    $selected = today();
}
$isToday = $selected === today();
// Minggu dimulai Senin, seperti di desain (Sen–Min).
$weekStart = add_days($selected, -(((int) date('N', strtotime($selected))) - 1));
$weekEnd = add_days($weekStart, 6);

ensure_user_window($uid);
// Bangkitkan tugas minggu yang dilihat, tapi tidak lebih jauh dari 7 hari ke belakang
// supaya riwayat lama tidak tiba-tiba berisi tugas "terlewat".
$genFrom = max($weekStart, add_days(today(), -7));
if ($genFrom <= $weekEnd) {
    ensure_tasks($uid, $genFrom, $weekEnd);
}

$tasks = tasks_on($uid, $selected);
$progress = day_progress($tasks);
$overdue = $isToday ? overdue_tasks($uid) : [];
$weekCounts = [];
foreach (rows('SELECT due_date, COUNT(*) AS total, SUM(status = \'done\') AS done FROM care_tasks WHERE user_id = ? AND due_date BETWEEN ? AND ? GROUP BY due_date', [$uid, $weekStart, $weekEnd]) as $r) {
    $weekCounts[$r['due_date']] = $r;
}

$plantsList = rows('SELECT id, name, location FROM plants WHERE user_id = ? ORDER BY name', [$uid]);
$allSchedules = rows(
    'SELECT s.*, p.name AS plant_name, p.location FROM care_schedules s JOIN plants p ON p.id = s.plant_id
     WHERE p.user_id = ? ORDER BY s.is_active DESC, s.care_time, p.name',
    [$uid]
);
$tipRow = null;
foreach ($tasks as $t) {
    $tipRow = row('SELECT c.name, c.care_tip FROM plants p JOIN plant_catalog c ON c.id = p.catalog_id WHERE p.id = ? AND c.care_tip IS NOT NULL', [$t['plant_id']]);
    if ($tipRow) {
        break;
    }
}

$schedPlants = $plantsList;
$monthLabel = ID_MONTHS[(int) date('n', strtotime($selected))] . ' ' . date('Y', strtotime($selected));
$dayTitle = ($isToday ? 'Hari ini' : ID_DAYS[(int) date('w', strtotime($selected))]) . ', ' . date('j', strtotime($selected)) . ' ' . ID_MONTHS_SHORT[(int) date('n', strtotime($selected))];

layout_start(['title' => 'Jadwal perawatan', 'nav' => 'jadwal']);

$addBtn = $plantsList ? '<button type="button" class="btn btn--primary" data-modal-open="schedule-modal">' . icon('plus') . 'Tambah jadwal</button>' : '';
$addRound = $plantsList ? '<button type="button" class="round-add" data-modal-open="schedule-modal" aria-label="Tambah jadwal">' . icon('plus') . '</button>' : '';
echo page_head('Jadwal perawatan', 'Rawat konsisten, tumbuh lebih sehat.', ['eyebrow' => 'Rutinitas hijaumu', 'actions' => $addBtn, 'mobile_action' => $addRound]);
?>
<div class="schedule-layout">
    <div>
        <div class="month-row">
            <h2 class="month-row__title"><?= e($monthLabel) ?></h2>
            <div class="month-row__nav">
                <a class="icon-btn icon-btn--sm" href="<?= e(query_with(['tanggal' => add_days($selected, -7)])) ?>" aria-label="Minggu sebelumnya"><?= icon('chevron-left') ?></a>
                <?php if (!$isToday): ?><a class="btn btn--ghost btn--sm" href="<?= e(query_with(['tanggal' => null])) ?>">Hari ini</a><?php endif; ?>
                <a class="icon-btn icon-btn--sm" href="<?= e(query_with(['tanggal' => add_days($selected, 7)])) ?>" aria-label="Minggu berikutnya"><?= icon('chevron-right') ?></a>
            </div>
        </div>

        <nav class="week" aria-label="Pilih hari">
            <?php for ($i = 0; $i < 7; $i++):
                $d = add_days($weekStart, $i);
                $c = $weekCounts[$d] ?? null;
                $label = ID_DAYS_SHORT[(int) date('w', strtotime($d))];
            ?>
                <a class="day<?= $d === $selected ? ' is-active' : '' ?><?= $d === today() ? ' is-today' : '' ?>" href="<?= e(query_with(['tanggal' => $d])) ?>"
                   aria-label="<?= e(date_long($d)) ?><?= $c ? ', ' . (int) $c['total'] . ' tugas' : '' ?>"<?= $d === $selected ? ' aria-current="date"' : '' ?>>
                    <span class="day__name"><?= e($label) ?></span>
                    <span class="day__num"><?= (int) date('j', strtotime($d)) ?></span>
                    <?php if ($c): ?><span class="day__dot"></span><?php endif; ?>
                </a>
            <?php endfor; ?>
        </nav>

        <div class="day-head">
            <h2 class="day-head__title"><?= e($dayTitle) ?></h2>
            <?php if ($tasks): ?><span class="day-head__meta"><span data-progress-done><?= $progress['done'] ?></span>/<span data-progress-total><?= $progress['total'] ?></span> selesai</span><?php endif; ?>
        </div>

        <div class="task-stack">
            <?php foreach ($tasks as $t): ?>
                <?= task_item($t, 'card') ?>
            <?php endforeach; ?>
            <?php if (!$tasks): ?>
                <div class="card"><?= empty_state('sun', $isToday ? 'Tidak ada tugas hari ini' : 'Hari tanpa jadwal', $plantsList ? 'Tanamanmu sedang santai. Pilih hari lain atau tambahkan jadwal baru.' : 'Tambahkan tanaman terlebih dahulu agar jadwal muncul di sini.', $plantsList ? '' : '<a class="btn btn--primary btn--sm" href="' . e(url('user/tanaman-form.php')) . '">' . icon('plus') . 'Tambah tanaman</a>') ?></div>
            <?php endif; ?>
        </div>

        <?php if ($overdue): ?>
            <p class="overdue-head"><?= icon('triangle-alert') ?>Terlewat minggu ini · <?= count($overdue) ?> tugas</p>
            <div class="task-stack">
                <?php foreach ($overdue as $t): ?>
                    <?= task_item($t, 'card') ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="tip" style="margin-top:28px">
            <?= icon('leaf') ?>
            <div>
                <?php if ($tipRow): ?>
                    <p class="tip__title">Tips untuk <?= e($tipRow['name']) ?></p>
                    <p class="tip__text"><?= e($tipRow['care_tip']) ?></p>
                <?php else: ?>
                    <p class="tip__title">Kenali kebutuhan tanamanmu</p>
                    <p class="tip__text">Cek kelembapan tanah sebelum menyiram. Tanah terlalu basah bisa merusak akar.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <aside class="card" aria-labelledby="h-routine">
        <div class="card__head" style="margin-bottom:6px">
            <div><h2 class="card__title" id="h-routine">Jadwal rutin</h2><p class="card__sub"><?= count($allSchedules) ?> jadwal untuk <?= count($plantsList) ?> tanaman</p></div>
        </div>
        <div class="sched-list">
            <?php foreach ($allSchedules as $s): $active = (bool) (int) $s['is_active']; ?>
                <div class="sched<?= $active ? '' : ' is-off' ?>" data-toggle-row>
                    <?= icon_tile($s['care_type']) ?>
                    <div class="sched__body">
                        <p class="sched__title"><?= e(care($s['care_type'])['verb'] . ' ' . $s['plant_name']) ?></p>
                        <p class="sched__meta"><?= e(interval_label((int) $s['interval_days'])) ?> · <?= e(time_dot($s['care_time'])) ?><?= $active ? ' · ' . e(due_phrase(next_due_date($s, today()))) : '' ?></p>
                    </div>
                    <div class="dropdown" data-dropdown>
                        <button type="button" class="icon-btn icon-btn--sm" data-dropdown-toggle aria-expanded="false" aria-label="Opsi jadwal <?= e($s['plant_name']) ?>"><?= icon('ellipsis') ?></button>
                        <div class="popover menu" role="menu" data-dropdown-menu hidden>
                            <button type="button" class="menu__item" role="menuitem" data-modal-open="schedule-modal"
                                data-modal-data="<?= e(json_encode(['id' => (int) $s['id'], 'plant_id' => (int) $s['plant_id'], 'care_type' => $s['care_type'], 'interval_days' => (int) $s['interval_days'], 'care_time' => substr($s['care_time'], 0, 5), 'start_date' => $s['start_date'], 'is_active' => (int) $s['is_active']])) ?>"><?= icon('pencil') ?>Ubah jadwal</button>
                            <a class="menu__item" role="menuitem" href="<?= e(url('user/tanaman-detail.php?id=' . (int) $s['plant_id'])) ?>"><?= icon('leaf') ?>Lihat tanaman</a>
                            <hr class="menu__rule">
                            <button type="button" class="menu__item menu__item--danger" role="menuitem"
                                data-confirm="Jadwal <?= e(lcfirst_mb(care($s['care_type'])['label'])) ?> untuk <?= e($s['plant_name']) ?> akan dihapus. Riwayat yang sudah tercatat tetap tersimpan."
                                data-confirm-title="Hapus jadwal?" data-action-url="api/schedules.php"
                                data-payload="<?= e(json_encode(['action' => 'delete', 'id' => (int) $s['id']])) ?>"><?= icon('trash-2') ?>Hapus jadwal</button>
                        </div>
                    </div>
                    <label class="switch"><span class="sr-only">Aktifkan jadwal</span>
                        <input type="checkbox"<?= $active ? ' checked' : '' ?> data-toggle-url="api/schedules.php" data-payload="<?= e(json_encode(['action' => 'toggle', 'id' => (int) $s['id']])) ?>">
                    </label>
                </div>
            <?php endforeach; ?>
            <?php if (!$allSchedules): ?>
                <?= empty_state('calendar-plus', 'Belum ada jadwal', 'Jadwal dibuat otomatis saat kamu menambahkan tanaman dari katalog.') ?>
            <?php endif; ?>
        </div>
    </aside>
</div>

<?php
if ($plantsList) {
    require APP_ROOT . '/includes/partials/schedule-modal.php';
}
layout_end();
