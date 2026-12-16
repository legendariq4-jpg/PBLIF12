<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$user = require_login('user');
$uid = (int) $user['id'];
$plantsList = rows('SELECT id, name, location FROM plants WHERE user_id = ? ORDER BY name', [$uid]);
$plantFilter = int_param('tanaman');
if ($plantFilter && !in_array($plantFilter, array_map(static fn($p) => (int) $p['id'], $plantsList), true)) {
    $plantFilter = 0;
}

$where = 'n.user_id = ?' . ($plantFilter ? ' AND n.plant_id = ?' : '');
$params = $plantFilter ? [$uid, $plantFilter] : [$uid];
$total = (int) value("SELECT COUNT(*) FROM growth_notes n WHERE $where", $params);
$pg = paginate($total, 8);
$notes = rows(
    "SELECT n.*, p.name AS plant_name, p.photo AS plant_photo, c.image AS catalog_image
     FROM growth_notes n JOIN plants p ON p.id = n.plant_id LEFT JOIN plant_catalog c ON c.id = p.catalog_id
     WHERE $where ORDER BY n.noted_at DESC, n.id DESC LIMIT {$pg['limit']} OFFSET {$pg['offset']}",
    $params
);
$counts = [];
foreach (rows('SELECT plant_id, COUNT(*) AS total FROM growth_notes WHERE user_id = ? GROUP BY plant_id', [$uid]) as $r) {
    $counts[(int) $r['plant_id']] = (int) $r['total'];
}
$notePlants = $plantsList;
$notePlantId = $plantFilter ?: null;

layout_start(['title' => 'Catatan pertumbuhan', 'nav' => 'catatan']);
$writeBtn = $plantsList ? '<button type="button" class="btn btn--primary" data-modal-open="note-modal">' . icon('notebook-pen') . 'Tulis catatan</button>' : '';
$writeRound = $plantsList ? '<button type="button" class="round-add" data-modal-open="note-modal" aria-label="Tulis catatan">' . icon('plus') . '</button>' : '';
echo page_head('Catatan pertumbuhan', 'Rekam perubahan kecil: daun baru, tinggi tanaman, atau tanda yang perlu diwaspadai.', ['eyebrow' => 'Jurnal kebun', 'actions' => $writeBtn, 'mobile_action' => $writeRound]);
?>
<div class="toolbar">
    <div class="chips" role="list">
        <a role="listitem" class="chip<?= !$plantFilter ? ' is-active' : '' ?>" href="<?= e(query_with(['tanaman' => null, 'page' => null])) ?>">Semua <span class="chip__count"><?= array_sum($counts) ?></span></a>
        <?php foreach ($plantsList as $p): if (empty($counts[(int) $p['id']])) { continue; } ?>
            <a role="listitem" class="chip<?= $plantFilter === (int) $p['id'] ? ' is-active' : '' ?>" href="<?= e(query_with(['tanaman' => (int) $p['id'], 'page' => null])) ?>"><?= e($p['name']) ?> <span class="chip__count"><?= $counts[(int) $p['id']] ?></span></a>
        <?php endforeach; ?>
    </div>
</div>

<?php if ($notes): ?>
    <div class="timeline">
        <?php foreach ($notes as $n): $t = strtotime($n['noted_at']); ?>
            <article class="timeline__item">
                <div class="timeline__date">
                    <p class="timeline__day"><?= date('j', $t) ?></p>
                    <p class="timeline__month"><?= e(ID_MONTHS_SHORT[(int) date('n', $t)] . ' ' . date('Y', $t)) ?></p>
                </div>
                <div class="note-card">
                    <div>
                        <a class="note-card__plant" href="<?= e(url('user/tanaman-detail.php?id=' . (int) $n['plant_id'])) ?>">
                            <img src="<?= e(media_url($n['plant_photo'] ?: $n['catalog_image'])) ?>" alt=""><?= e($n['plant_name']) ?>
                        </a>
                        <h2 class="note-card__title"><?= e($n['title']) ?></h2>
                        <p class="note-card__text"><?= nl2br(e($n['note'])) ?></p>
                        <div class="note-card__metrics">
                            <?= health_badge($n['plant_condition']) ?>
                            <?php if ($n['height_cm'] !== null): ?><span class="metric"><?= icon('ruler') ?><?= e(format_cm($n['height_cm'])) ?></span><?php endif; ?>
                            <?php if ($n['leaf_count'] !== null): ?><span class="metric"><?= icon('leaf') ?><?= (int) $n['leaf_count'] ?> daun</span><?php endif; ?>
                            <span class="metric"><?= icon('clock') ?><?= e(time_dot($n['noted_at'])) ?></span>
                        </div>
                    </div>
                    <?php if ($n['photo']): ?><img class="note-card__photo" src="<?= e(media_url($n['photo'])) ?>" alt="Foto catatan <?= e($n['title']) ?>" loading="lazy"><?php endif; ?>
                    <div class="note-card__menu dropdown" data-dropdown>
                        <button type="button" class="icon-btn icon-btn--sm" data-dropdown-toggle aria-expanded="false" aria-label="Opsi catatan"><?= icon('ellipsis') ?></button>
                        <div class="popover menu" role="menu" data-dropdown-menu hidden>
                            <button type="button" class="menu__item menu__item--danger" role="menuitem"
                                data-confirm="Catatan “<?= e($n['title']) ?>” akan dihapus permanen." data-confirm-title="Hapus catatan?"
                                data-action-url="api/notes.php" data-payload="<?= e(json_encode(['action' => 'delete', 'id' => (int) $n['id']])) ?>"><?= icon('trash-2') ?>Hapus catatan</button>
                        </div>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php if ($pg['pages'] > 1): ?>
        <div class="table-foot" style="margin-top:24px;border:0"><span>Menampilkan <?= $pg['from'] ?>–<?= $pg['to'] ?> dari <?= $pg['total'] ?> catatan</span><?= pagination($pg['page'], $pg['pages']) ?></div>
    <?php endif; ?>
<?php else: ?>
    <div class="card"><?= empty_state('notebook-pen', 'Jurnal masih kosong', $plantsList ? 'Tulis catatan pertama: tinggi, jumlah daun, atau perubahan warna daun.' : 'Tambahkan tanaman dulu, lalu mulai menulis jurnal pertumbuhannya.', $plantsList ? '<button type="button" class="btn btn--primary btn--sm" data-modal-open="note-modal">' . icon('notebook-pen') . 'Tulis catatan</button>' : '<a class="btn btn--primary btn--sm" href="' . e(url('user/tanaman-form.php')) . '">' . icon('plus') . 'Tambah tanaman</a>') ?></div>
<?php endif; ?>

<?php
if ($plantsList) {
    require APP_ROOT . '/includes/partials/note-modal.php';
}
layout_end();
