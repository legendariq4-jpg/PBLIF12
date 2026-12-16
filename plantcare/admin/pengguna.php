<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$admin = require_login('admin');
$f = [
    'q' => query_param('q'),
    'status' => in_array(query_param('status'), ['aktif', 'nonaktif'], true) ? query_param('status') : '',
    'role' => in_array(query_param('peran'), ['user', 'admin'], true) ? query_param('peran') : '',
];
$pg = paginate(admin_users_count($f), 10);
$users = admin_users_query($f, $pg['limit'], $pg['offset']);
$counts = ['all' => (int) value('SELECT COUNT(*) FROM users'), 'aktif' => (int) value("SELECT COUNT(*) FROM users WHERE status = 'aktif'")];
$counts['nonaktif'] = $counts['all'] - $counts['aktif'];

layout_start(['title' => 'Kelola pengguna', 'nav' => 'pengguna']);
echo page_head('Kelola pengguna', 'Atur akun, peran, dan status akses. Pengguna nonaktif tidak dapat masuk.', [
    'eyebrow' => 'Ruang admin',
    'actions' => '<button type="button" class="btn btn--primary" data-modal-open="user-modal">' . icon('user-plus') . 'Tambah pengguna</button>',
    'mobile_action' => '<button type="button" class="round-add" data-modal-open="user-modal" aria-label="Tambah pengguna">' . icon('plus') . '</button>',
]);
?>
<form class="toolbar" method="get">
    <div class="chips" role="list">
        <a role="listitem" class="chip<?= $f['status'] === '' ? ' is-active' : '' ?>" href="<?= e(query_with(['status' => null, 'page' => null])) ?>">Semua <span class="chip__count"><?= $counts['all'] ?></span></a>
        <a role="listitem" class="chip<?= $f['status'] === 'aktif' ? ' is-active' : '' ?>" href="<?= e(query_with(['status' => 'aktif', 'page' => null])) ?>">Aktif <span class="chip__count"><?= $counts['aktif'] ?></span></a>
        <a role="listitem" class="chip<?= $f['status'] === 'nonaktif' ? ' is-active' : '' ?>" href="<?= e(query_with(['status' => 'nonaktif', 'page' => null])) ?>">Nonaktif <span class="chip__count"><?= $counts['nonaktif'] ?></span></a>
    </div>
    <div class="toolbar__group">
        <?php if ($f['status']): ?><input type="hidden" name="status" value="<?= e($f['status']) ?>"><?php endif; ?>
        <label class="input-icon" style="width:min(280px,100%)"><span class="sr-only">Cari pengguna</span><?= icon('search') ?>
            <input class="input" style="height:38px;font-size:12.5px;border-radius:10px" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Nama, email, atau kota" data-autosubmit-typing>
        </label>
        <label><span class="sr-only">Peran</span>
            <select class="select select--soft" name="peran" data-autosubmit>
                <option value="">Semua peran</option>
                <option value="user"<?= $f['role'] === 'user' ? ' selected' : '' ?>>Pengguna</option>
                <option value="admin"<?= $f['role'] === 'admin' ? ' selected' : '' ?>>Administrator</option>
            </select>
        </label>
    </div>
</form>

<section class="card users-card">
    <?php if ($users): ?>
        <div class="table-wrap">
            <table class="table table--admin">
                <thead><tr><th style="width:30%">Nama pengguna</th><th>Peran</th><th>Tanaman</th><th>Status</th><th>Terakhir aktif</th><th class="col-action">Aksi</th></tr></thead>
                <tbody><?= admin_user_rows($users, (int) $admin['id']) ?></tbody>
            </table>
        </div>
        <div class="table-foot"><span>Menampilkan <?= $pg['from'] ?>–<?= $pg['to'] ?> dari <?= num($pg['total']) ?> pengguna</span><?= pagination($pg['page'], $pg['pages']) ?></div>
    <?php else: ?>
        <?= empty_state('users', 'Tidak ada pengguna', 'Tidak ada akun yang cocok dengan filter saat ini.', '<a class="btn btn--outline btn--sm" href="' . e(url('admin/pengguna.php')) . '">Hapus filter</a>') ?>
    <?php endif; ?>
</section>

<?php
require APP_ROOT . '/includes/partials/user-modal.php';
layout_end();
