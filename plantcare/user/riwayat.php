<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$user = require_login('user');
$uid = (int) $user['id'];
$types = ['perawatan' => 'Perawatan', 'catatan' => 'Catatan', 'tanaman' => 'Tanaman', 'akun' => 'Akun'];
$filters = ['type' => query_param('jenis'), 'plant' => int_param('tanaman')];
if (!isset($types[$filters['type']])) {
    $filters['type'] = '';
}
$plantsList = rows('SELECT id, name FROM plants WHERE user_id = ? ORDER BY name', [$uid]);
$plantName = null;
foreach ($plantsList as $p) {
    if ((int) $p['id'] === $filters['plant']) {
        $plantName = $p['name'];
    }
}
if ($plantName === null) {
    $filters['plant'] = 0;
}

$pg = paginate(activity_count($uid, $filters), 15);
$items = activity_feed($uid, $pg['limit'], $pg['offset'], $filters);
$typeIcon = ['perawatan' => ['check', 'tile--brand'], 'catatan' => ['file-text', 'tile--leaf'], 'tanaman' => ['sprout', 'tile--leaf'], 'akun' => ['user', 'tile--mist']];

layout_start(['title' => 'Riwayat', 'nav' => 'riwayat']);
echo page_head(
    $plantName ? 'Riwayat ' . $plantName : 'Riwayat aktivitas',
    'Setiap perawatan dan catatan yang kamu selesaikan tercatat di sini.',
    ['eyebrow' => 'Jejak rutinitas', 'actions' => $plantName ? '<a class="btn btn--outline" href="' . e(url('user/tanaman-detail.php?id=' . $filters['plant'])) . '">' . icon('arrow-right') . 'Buka ' . e($plantName) . '</a>' : '']
);
?>
<form class="toolbar" method="get">
    <div class="chips" role="list">
        <a role="listitem" class="chip<?= $filters['type'] === '' ? ' is-active' : '' ?>" href="<?= e(query_with(['jenis' => null, 'page' => null])) ?>">Semua</a>
        <?php foreach ($types as $k => $label): ?>
            <a role="listitem" class="chip<?= $filters['type'] === $k ? ' is-active' : '' ?>" href="<?= e(query_with(['jenis' => $k, 'page' => null])) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
    <div class="toolbar__group">
        <?php if ($filters['type']): ?><input type="hidden" name="jenis" value="<?= e($filters['type']) ?>"><?php endif; ?>
        <label><span class="sr-only">Tanaman</span>
            <select class="select select--soft" name="tanaman" data-autosubmit>
                <option value="">Semua tanaman</option>
                <?php foreach ($plantsList as $p): ?><option value="<?= (int) $p['id'] ?>"<?= $filters['plant'] === (int) $p['id'] ? ' selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?>
            </select>
        </label>
    </div>
</form>

<section class="card history-card" style="display:block">
    <?php if ($items): ?>
        <div class="table-wrap">
            <table class="table table--stack">
                <thead><tr><th style="width:26%">Tanaman</th><th style="width:36%">Aktivitas</th><th style="width:22%">Tanggal</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach ($items as $a): [$ic, $tone] = $typeIcon[$a['type']]; ?>
                        <tr>
                            <td class="strong"><span style="display:inline-flex;align-items:center;gap:12px"><span class="tile <?= $tone ?>" style="width:30px;height:30px;border-radius:8px"><?= icon($ic, 'icon--sm') ?></span><?= e($a['plant_name'] ?? 'Akun') ?></span></td>
                            <td data-label="full"><?= e($a['description']) ?></td>
                            <td><?= e(datetime_short($a['created_at'])) ?></td>
                            <td data-label="hide"><?= badge('Tercatat', 'ok badge--square', 'check') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="table-foot" style="margin-top:4px"><span>Menampilkan <?= $pg['from'] ?>–<?= $pg['to'] ?> dari <?= $pg['total'] ?> aktivitas</span><?= pagination($pg['page'], $pg['pages']) ?></div>
    <?php else: ?>
        <?= empty_state('history', 'Belum ada aktivitas', 'Aktivitas muncul setelah kamu menyelesaikan perawatan atau menulis catatan.') ?>
    <?php endif; ?>
</section>
<?php layout_end();
