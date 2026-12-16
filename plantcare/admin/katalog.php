<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

require_login('admin');
$q = query_param('q');
$cat = query_param('kategori');
$where = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[] = '(c.name LIKE ? OR c.latin_name LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    array_push($params, $like, $like);
}
if ($cat !== '') {
    $where[] = 'c.category = ?';
    $params[] = $cat;
}
$items = rows(
    'SELECT c.*,
            (SELECT COUNT(*) FROM plants p WHERE p.catalog_id = c.id) AS plants,
            (SELECT COUNT(*) FROM care_rules r WHERE r.catalog_id = c.id AND r.is_active = 1) AS rules
     FROM plant_catalog c WHERE ' . implode(' AND ', $where) . ' ORDER BY c.name',
    $params
);
$categories = rows('SELECT category, COUNT(*) AS total FROM plant_catalog GROUP BY category ORDER BY category');

layout_start(['title' => 'Katalog tanaman', 'nav' => 'katalog']);
echo page_head('Katalog tanaman', 'Referensi jenis tanaman yang bisa dipilih pengguna. Aturan perawatannya menjadi jadwal awal.', [
    'eyebrow' => 'Ruang admin',
    'actions' => '<a class="btn btn--outline" href="' . e(url('admin/aturan.php')) . '">' . icon('calendar-days') . 'Aturan perawatan</a><button type="button" class="btn btn--primary" data-modal-open="catalog-modal">' . icon('plus') . 'Tambah jenis</button>',
    'mobile_action' => '<button type="button" class="round-add" data-modal-open="catalog-modal" aria-label="Tambah jenis">' . icon('plus') . '</button>',
]);
?>
<form class="toolbar" method="get">
    <div class="chips" role="list">
        <a role="listitem" class="chip<?= $cat === '' ? ' is-active' : '' ?>" href="<?= e(query_with(['kategori' => null])) ?>">Semua</a>
        <?php foreach ($categories as $c): ?>
            <a role="listitem" class="chip<?= $cat === $c['category'] ? ' is-active' : '' ?>" href="<?= e(query_with(['kategori' => $c['category']])) ?>"><?= e($c['category']) ?> <span class="chip__count"><?= (int) $c['total'] ?></span></a>
        <?php endforeach; ?>
    </div>
    <div class="toolbar__group">
        <?php if ($cat): ?><input type="hidden" name="kategori" value="<?= e($cat) ?>"><?php endif; ?>
        <label class="input-icon" style="width:min(280px,100%)"><span class="sr-only">Cari katalog</span><?= icon('search') ?>
            <input class="input" style="height:38px;font-size:12.5px;border-radius:10px" type="search" name="q" value="<?= e($q) ?>" placeholder="Nama umum atau latin" data-autosubmit-typing>
        </label>
    </div>
</form>

<?php if ($items): ?>
    <div class="catalog-grid">
        <?php foreach ($items as $c):
            $data = ['id' => (int) $c['id'], 'name' => $c['name'], 'latin_name' => $c['latin_name'], 'category' => $c['category'], 'light' => $c['light'],
                'humidity' => $c['humidity'], 'difficulty' => $c['difficulty'], 'description' => $c['description'] ?? '', 'care_tip' => $c['care_tip'] ?? '', '_image' => media_url($c['image'])]; ?>
            <article class="catalog-card">
                <div class="catalog-card__media">
                    <img src="<?= e(media_url($c['image'])) ?>" alt="<?= e($c['name']) ?>" loading="lazy">
                    <?= badge($c['category'], 'neutral') ?>
                </div>
                <div class="catalog-card__body">
                    <h2 class="catalog-card__name"><?= e($c['name']) ?></h2>
                    <p class="catalog-card__latin"><?= e($c['latin_name']) ?></p>
                    <div class="catalog-card__facts">
                        <span><?= icon('sun') ?><?= e($c['light']) ?></span>
                        <span><?= icon('droplets') ?>Kelembapan <?= e(lcfirst_mb($c['humidity'])) ?></span>
                        <span><?= icon('sprout') ?>Perawatan <?= e(lcfirst_mb(DIFFICULTY[$c['difficulty']])) ?></span>
                        <span><?= icon('calendar-days') ?><?= (int) $c['rules'] ?> aturan aktif</span>
                    </div>
                    <div class="catalog-card__foot">
                        <span><?= num((int) $c['plants']) ?> tanaman pengguna</span>
                        <span style="display:flex;gap:6px">
                            <a class="icon-btn icon-btn--sm icon-btn--line" href="<?= e(url('admin/aturan.php?katalog=' . (int) $c['id'])) ?>" aria-label="Aturan <?= e($c['name']) ?>"><?= icon('calendar-days') ?></a>
                            <button type="button" class="icon-btn icon-btn--sm icon-btn--line" aria-label="Ubah <?= e($c['name']) ?>" data-modal-open="catalog-modal" data-modal-data="<?= e(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>"><?= icon('pencil') ?></button>
                        </span>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="card"><?= empty_state('leaf', 'Katalog kosong', $q || $cat ? 'Tidak ada jenis yang cocok dengan pencarian.' : 'Tambahkan jenis tanaman pertama sebagai referensi pengguna.') ?></div>
<?php endif; ?>

<?php
require APP_ROOT . '/includes/partials/catalog-modal.php';
layout_end();
