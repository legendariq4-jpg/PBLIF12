<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$user = api_user();
$uid = (int) $user['id'];
$q = mb_substr(query_param('q'), 0, 60);
if (mb_strlen($q) < 2) {
    json_out(['ok' => true, 'groups' => []]);
}
$like = '%' . addcslashes($q, '%_\\') . '%';
$groups = [];

if (is_admin($user)) {
    $users = rows('SELECT id, name, email, role, status FROM users WHERE name LIKE ? OR email LIKE ? ORDER BY name LIMIT 5', [$like, $like]);
    if ($users) {
        $groups[] = ['label' => 'Pengguna', 'items' => array_map(static fn($u) => [
            'title' => $u['name'],
            'meta' => $u['email'] . ' · ' . ($u['role'] === 'admin' ? 'Administrator' : 'Pengguna') . ($u['status'] === 'nonaktif' ? ' · Nonaktif' : ''),
            'href' => 'admin/pengguna.php?q=' . rawurlencode($u['email']),
            'icon' => 'user',
        ], $users)];
    }
    $cat = rows('SELECT id, name, latin_name, image FROM plant_catalog WHERE name LIKE ? OR latin_name LIKE ? ORDER BY name LIMIT 5', [$like, $like]);
    if ($cat) {
        $groups[] = ['label' => 'Katalog tanaman', 'items' => array_map(static fn($c) => [
            'title' => $c['name'], 'meta' => $c['latin_name'],
            'href' => 'admin/katalog.php?q=' . rawurlencode($c['name']), 'image' => $c['image'],
        ], $cat)];
    }
} else {
    $plants = rows(
        'SELECT p.id, p.name, p.location, p.latin_name, p.photo, c.image AS catalog_image FROM plants p LEFT JOIN plant_catalog c ON c.id = p.catalog_id
         WHERE p.user_id = ? AND (p.name LIKE ? OR p.latin_name LIKE ? OR p.location LIKE ?) ORDER BY p.name LIMIT 5',
        [$uid, $like, $like, $like]
    );
    if ($plants) {
        $groups[] = ['label' => 'Tanaman', 'items' => array_map(static fn($p) => [
            'title' => $p['name'], 'meta' => $p['location'] . ($p['latin_name'] ? ' · ' . $p['latin_name'] : ''),
            'href' => 'user/tanaman-detail.php?id=' . (int) $p['id'], 'image' => $p['photo'] ?: $p['catalog_image'],
        ], $plants)];
    }
    $notes = rows(
        'SELECT n.id, n.title, n.noted_at, n.plant_id, p.name AS plant_name FROM growth_notes n JOIN plants p ON p.id = n.plant_id
         WHERE n.user_id = ? AND (n.title LIKE ? OR n.note LIKE ?) ORDER BY n.noted_at DESC LIMIT 4',
        [$uid, $like, $like]
    );
    if ($notes) {
        $groups[] = ['label' => 'Catatan', 'items' => array_map(static fn($n) => [
            'title' => $n['title'], 'meta' => $n['plant_name'] . ' · ' . date_short($n['noted_at']),
            'href' => 'user/catatan.php?tanaman=' . (int) $n['plant_id'], 'icon' => 'file-text',
        ], $notes)];
    }
}

json_out(['ok' => true, 'groups' => $groups]);
