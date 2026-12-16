<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

require_login('admin');
$catalogId = int_param('katalog');
$type = isset(CARE_TYPES[query_param('jenis')]) ? query_param('jenis') : '';
$ruleCatalog = rows('SELECT id, name, latin_name, image FROM plant_catalog ORDER BY name');

$where = ['1 = 1'];
$params = [];
if ($catalogId) {
    $where[] = 'r.catalog_id = ?';
    $params[] = $catalogId;
}
if ($type) {
    $where[] = 'r.care_type = ?';
    $params[] = $type;
}
$rules = rows(
    "SELECT r.*, c.name AS catalog_name FROM care_rules r JOIN plant_catalog c ON c.id = r.catalog_id
     WHERE " . implode(' AND ', $where) . " ORDER BY c.name, FIELD(r.care_type, 'siram', 'pupuk', 'semprot', 'pangkas', 'ganti_pot')",
    $params
);
$grouped = [];
foreach ($rules as $r) {
    $grouped[(int) $r['catalog_id']][] = $r;
}
$catById = [];
foreach ($ruleCatalog as $c) {
    $catById[(int) $c['id']] = $c;
}

layout_start(['title' => 'Aturan perawatan', 'nav' => 'aturan']);
echo page_head('Aturan perawatan', 'Ritme bawaan yang menjadi jadwal awal saat pengguna menambahkan tanaman dari katalog.', [
    'eyebrow' => 'Ruang admin',
    'actions' => '<button type="button" class="btn btn--primary" data-modal-open="rule-modal"' . ($catalogId ? " data-modal-data='" . e(json_encode(['catalog_id' => $catalogId])) . "'" : '') . '>' . icon('plus') . 'Tambah aturan</button>',
    'mobile_action' => '<button type="button" class="round-add" data-modal-open="rule-modal" aria-label="Tambah aturan">' . icon('plus') . '</button>',
]);
?>
<form class="toolbar" method="get">
    <div class="chips" role="list">
        <a role="listitem" class="chip<?= $type === '' ? ' is-active' : '' ?>" href="<?= e(query_with(['jenis' => null])) ?>">Semua perawatan</a>
        <?php foreach (CARE_TYPES as $k => $c): ?>
            <a role="listitem" class="chip<?= $type === $k ? ' is-active' : '' ?>" href="<?= e(query_with(['jenis' => $k])) ?>"><?= icon($c['icon']) ?><?= e($c['label']) ?></a>
        <?php endforeach; ?>
    </div>
    <div class="toolbar__group">
        <?php if ($type): ?><input type="hidden" name="jenis" value="<?= e($type) ?>"><?php endif; ?>
        <label><span class="sr-only">Jenis tanaman</span>
            <select class="select select--soft" name="katalog" data-autosubmit>
                <option value="">Semua jenis tanaman</option>
                <?php foreach ($ruleCatalog as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $catalogId === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
            </select>
        </label>
    </div>
</form>

<?php if ($grouped): ?>
    <div class="card">
        <?php foreach ($grouped as $cid => $list): $c = $catById[$cid]; ?>
            <section class="rule-group">
                <div class="rule-group__head">
                    <img src="<?= e(media_url($c['image'])) ?>" alt="">
                    <div><h2 class="rule-group__name"><?= e($c['name']) ?></h2><p class="rule-group__latin"><?= e($c['latin_name']) ?> · <?= count($list) ?> aturan</p></div>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th style="width:24%">Perawatan</th><th style="width:16%">Interval</th><th style="width:12%">Jam</th><th>Tips</th><th style="width:70px">Aktif</th><th class="col-action">Aksi</th></tr></thead>
                        <tbody>
                            <?php foreach ($list as $r):
                                $data = ['id' => (int) $r['id'], 'catalog_id' => (int) $r['catalog_id'], 'care_type' => $r['care_type'], 'interval_days' => (int) $r['interval_days'],
                                    'default_time' => substr($r['default_time'], 0, 5), 'tip' => $r['tip'] ?? '', 'is_active' => (int) $r['is_active']]; ?>
                                <tr data-toggle-row class="<?= (int) $r['is_active'] ? '' : 'is-off' ?>">
                                    <td><span class="rule-type"><?= icon_tile($r['care_type']) ?><?= e(care($r['care_type'])['label']) ?></span></td>
                                    <td class="strong"><?= e(interval_label((int) $r['interval_days'])) ?></td>
                                    <td><?= e(time_dot($r['default_time'])) ?></td>
                                    <td><?= e($r['tip'] ?: '—') ?></td>
                                    <td><label class="switch"><span class="sr-only">Aktifkan aturan</span><input type="checkbox"<?= (int) $r['is_active'] ? ' checked' : '' ?> data-toggle-url="api/admin/rules.php" data-payload="<?= e(json_encode(['action' => 'toggle', 'id' => (int) $r['id']])) ?>"></label></td>
                                    <td class="col-action"><button type="button" class="icon-btn icon-btn--sm icon-btn--line" aria-label="Ubah aturan" data-modal-open="rule-modal" data-modal-data="<?= e(json_encode($data, JSON_UNESCAPED_UNICODE)) ?>"><?= icon('pencil') ?></button></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="card"><?= empty_state('calendar-days', 'Belum ada aturan', 'Tambahkan aturan agar pengguna mendapat jadwal awal yang tepat.') ?></div>
<?php endif; ?>

<?php
require APP_ROOT . '/includes/partials/rule-modal.php';
layout_end();
