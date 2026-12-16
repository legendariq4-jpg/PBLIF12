<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$user = require_login('user');
$uid = (int) $user['id'];
ensure_user_window($uid);

$filters = ['q' => query_param('q'), 'location' => query_param('lokasi'), 'health' => query_param('kondisi')];
if (!isset(HEALTH[$filters['health']])) {
    $filters['health'] = '';
}
$plants = user_plants($uid, $filters);
$locations = rows('SELECT location, COUNT(*) AS total FROM plants WHERE user_id = ? GROUP BY location ORDER BY total DESC, location', [$uid]);
$totalAll = array_sum(array_map(static fn($l) => (int) $l['total'], $locations));
$isFiltered = $filters['q'] !== '' || $filters['location'] !== '' || $filters['health'] !== '';

layout_start(['title' => 'Tanaman saya', 'nav' => 'tanaman']);

echo page_head(
    'Tanaman saya',
    $totalAll ? $totalAll . ' tanaman di ' . count($locations) . ' lokasi. Ketuk kartu untuk melihat detail dan jadwalnya.' : 'Mulai koleksimu dengan menambahkan tanaman pertama.',
    [
        'eyebrow' => 'Koleksi hijaumu',
        'actions' => '<a class="btn btn--primary" href="' . e(url('user/tanaman-form.php')) . '">' . icon('plus') . 'Tambah tanaman</a>',
        'mobile_action' => '<a class="round-add" href="' . e(url('user/tanaman-form.php')) . '" aria-label="Tambah tanaman">' . icon('plus') . '</a>',
    ]
);
?>
<form class="toolbar plants-toolbar" method="get">
    <div class="chips" role="list">
        <a role="listitem" class="chip<?= $filters['location'] === '' ? ' is-active' : '' ?>" href="<?= e(query_with(['lokasi' => null])) ?>">Semua <span class="chip__count"><?= $totalAll ?></span></a>
        <?php foreach ($locations as $l): ?>
            <a role="listitem" class="chip<?= $filters['location'] === $l['location'] ? ' is-active' : '' ?>" href="<?= e(query_with(['lokasi' => $l['location']])) ?>"><?= e($l['location']) ?> <span class="chip__count"><?= (int) $l['total'] ?></span></a>
        <?php endforeach; ?>
    </div>
    <div class="toolbar__group">
        <?php if ($filters['location'] !== ''): ?><input type="hidden" name="lokasi" value="<?= e($filters['location']) ?>"><?php endif; ?>
        <label class="input-icon">
            <span class="sr-only">Cari tanaman</span>
            <?= icon('search') ?>
            <input class="input" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Cari nama atau lokasi" data-autosubmit-typing>
        </label>
        <label>
            <span class="sr-only">Kondisi</span>
            <select class="select select--soft" name="kondisi" data-autosubmit>
                <option value="">Semua kondisi</option>
                <?= options(array_map(static fn($h) => $h['label'], HEALTH), $filters['health']) ?>
            </select>
        </label>
    </div>
</form>

<?php if ($plants): ?>
    <div class="plant-grid">
        <?php foreach ($plants as $p): ?>
            <?= plant_card($p) ?>
        <?php endforeach; ?>
        <?php if (!$isFiltered): ?>
            <a class="plant-card plant-card--add" href="<?= e(url('user/tanaman-form.php')) ?>">
                <span class="tile tile--brand"><?= icon('plus') ?></span>
                <strong>Tambah tanaman</strong>
                <span style="font-size:12px">Pilih dari katalog atau buat sendiri</span>
            </a>
        <?php endif; ?>
    </div>
<?php elseif ($isFiltered): ?>
    <div class="card"><?= empty_state('search', 'Tidak ada yang cocok', 'Coba kata kunci lain atau hapus filter.', '<a class="btn btn--outline btn--sm" href="' . e(url('user/tanaman.php')) . '">Hapus filter</a>') ?></div>
<?php else: ?>
    <div class="card"><?= empty_state('sprout', 'Belum ada tanaman', 'Pilih tanaman dari katalog, jadwal siram dan pupuknya akan tersusun otomatis.', '<a class="btn btn--primary" href="' . e(url('user/tanaman-form.php')) . '">' . icon('plus') . 'Tambah tanaman pertama</a>') ?></div>
<?php endif; ?>
<?php layout_end();
