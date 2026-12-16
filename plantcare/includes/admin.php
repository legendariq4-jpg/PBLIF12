<?php
declare(strict_types=1);

/* Kueri & potongan tampilan khusus ruang admin. */

/** Rekap tugas per hari (hanya pengguna aktif). */
function report_daily(string $from, string $to): array
{
    $out = [];
    for ($d = $from; $d <= $to; $d = add_days($d, 1)) {
        $out[$d] = ['date' => $d, 'total' => 0, 'done' => 0];
    }
    $sql = "SELECT t.due_date, COUNT(*) AS total, SUM(t.status = 'done') AS done
            FROM care_tasks t JOIN users u ON u.id = t.user_id AND u.status = 'aktif'
            WHERE t.due_date BETWEEN ? AND ? GROUP BY t.due_date";
    foreach (rows($sql, [$from, $to]) as $r) {
        $out[$r['due_date']] = ['date' => $r['due_date'], 'total' => (int) $r['total'], 'done' => (int) $r['done']];
    }
    return array_values($out);
}

function report_by_type(string $from, string $to): array
{
    $sql = "SELECT t.care_type, COUNT(*) AS total, SUM(t.status = 'done') AS done
            FROM care_tasks t JOIN users u ON u.id = t.user_id AND u.status = 'aktif'
            WHERE t.due_date BETWEEN ? AND ? GROUP BY t.care_type ORDER BY total DESC";
    return array_map(static fn($r) => ['type' => $r['care_type'], 'total' => (int) $r['total'], 'done' => (int) $r['done']], rows($sql, [$from, $to]));
}

function report_by_user(string $from, string $to, int $limit = 100): array
{
    $sql = "SELECT u.id, u.name, u.email, u.status,
                   (SELECT COUNT(*) FROM plants p WHERE p.user_id = u.id) AS plants,
                   COUNT(t.id) AS total, COALESCE(SUM(t.status = 'done'), 0) AS done
            FROM users u
            LEFT JOIN care_tasks t ON t.user_id = u.id AND t.due_date BETWEEN ? AND ?
            WHERE u.role = 'user'
            GROUP BY u.id, u.name, u.email, u.status
            ORDER BY total DESC, u.name
            LIMIT " . (int) $limit;
    return array_map(static fn($r) => $r + ['percent' => percent((int) $r['done'], (int) $r['total'])], rows($sql, [$from, $to]));
}

function report_totals(array $daily): array
{
    $total = array_sum(array_column($daily, 'total'));
    $done = array_sum(array_column($daily, 'done'));
    return ['total' => $total, 'done' => $done, 'pending' => $total - $done, 'percent' => percent($done, $total)];
}

/** Baris tabel pengguna bergaya desain dashboard admin. */
function admin_user_rows(array $users, int $selfId): string
{
    ob_start();
    foreach ($users as $u):
        $data = [
            'id' => (int) $u['id'], 'name' => $u['name'], 'email' => $u['email'], 'city' => $u['city'] ?? '',
            'role' => $u['role'], 'status' => $u['status'], '_self' => (int) $u['id'] === $selfId,
        ]; ?>
        <tr>
            <td><p class="cell-user__name"><?= e($u['name']) ?></p><p class="cell-user__mail"><?= e($u['email']) ?></p></td>
            <td><?= badge($u['role'] === 'admin' ? 'Administrator' : 'Pengguna', ($u['role'] === 'admin' ? 'ok' : 'neutral') . ' badge--square') ?></td>
            <td class="strong"><?= (int) $u['plants'] ?></td>
            <td><?= badge($u['status'] === 'aktif' ? 'Aktif' : 'Nonaktif', $u['status'] === 'aktif' ? 'ok' : 'neutral', null, true) ?></td>
            <td><?= $u['last_active_at'] ? e(datetime_short($u['last_active_at'])) : '<span class="tone-muted">Belum pernah</span>' ?></td>
            <td class="col-action">
                <button type="button" class="icon-btn icon-btn--sm icon-btn--line" aria-label="Ubah <?= e($u['name']) ?>"
                    data-modal-open="user-modal" data-modal-data="<?= e(json_encode($data, JSON_UNESCAPED_UNICODE)) ?>"><?= icon('pencil') ?></button>
            </td>
        </tr>
    <?php endforeach;
    return (string) ob_get_clean();
}

function admin_users_query(array $f, int $limit, int $offset): array
{
    [$where, $params] = admin_users_where($f);
    return rows(
        "SELECT u.*, (SELECT COUNT(*) FROM plants p WHERE p.user_id = u.id) AS plants
         FROM users u WHERE $where
         ORDER BY u.last_active_at IS NULL, u.last_active_at DESC, u.id DESC
         LIMIT $limit OFFSET $offset",
        $params
    );
}

function admin_users_count(array $f): int
{
    [$where, $params] = admin_users_where($f);
    return (int) value("SELECT COUNT(*) FROM users u WHERE $where", $params);
}

function admin_users_where(array $f): array
{
    $w = ['1 = 1'];
    $p = [];
    if (!empty($f['q'])) {
        $w[] = '(u.name LIKE ? OR u.email LIKE ? OR u.city LIKE ?)';
        $like = '%' . addcslashes($f['q'], '%_\\') . '%';
        array_push($p, $like, $like, $like);
    }
    if (!empty($f['status'])) {
        $w[] = 'u.status = ?';
        $p[] = $f['status'];
    }
    if (!empty($f['role'])) {
        $w[] = 'u.role = ?';
        $p[] = $f['role'];
    }
    return [implode(' AND ', $w), $p];
}
