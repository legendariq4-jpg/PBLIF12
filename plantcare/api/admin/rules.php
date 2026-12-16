<?php
require dirname(__DIR__, 2) . '/includes/bootstrap.php';

api_user('admin');
if (!is_post()) {
    json_error('Metode tidak didukung.', 405);
}
$action = input('action');
$id = int_param('id', 0, $_POST);
$rule = $id ? row('SELECT r.*, c.name AS catalog_name FROM care_rules r JOIN plant_catalog c ON c.id = r.catalog_id WHERE r.id = ?', [$id]) : null;

if ($action === 'toggle') {
    if (!$rule) {
        json_error('Aturan tidak ditemukan.', 404);
    }
    $active = input('active') === '1';
    q('UPDATE care_rules SET is_active = ?, updated_at = NOW() WHERE id = ?', [$active ? 1 : 0, $id]);
    json_out(['ok' => true, 'message' => 'Aturan ' . lcfirst_mb(care($rule['care_type'])['label']) . ' ' . $rule['catalog_name'] . ($active ? ' diaktifkan.' : ' dinonaktifkan.')]);
}

if ($action === 'delete') {
    if (!$rule) {
        json_error('Aturan tidak ditemukan.', 404);
    }
    q('DELETE FROM care_rules WHERE id = ?', [$id]);
    json_out(['ok' => true, 'message' => 'Aturan dihapus.']);
}

if ($action !== 'save') {
    json_error('Aksi tidak dikenal.', 400);
}
if ($id && !$rule) {
    json_error('Aturan tidak ditemukan.', 404);
}

$catalogId = int_param('catalog_id', 0, $_POST);
$type = input('care_type');
$interval = int_param('interval_days', 0, $_POST);
$time = input('default_time');
$tip = mb_substr(input('tip'), 0, 255);
$active = !empty($_POST['is_active']);

$errors = [];
if (!value('SELECT id FROM plant_catalog WHERE id = ?', [$catalogId])) {
    $errors['catalog_id'] = 'Pilih jenis tanaman.';
}
if (!isset(CARE_TYPES[$type])) {
    $errors['care_type'] = 'Jenis perawatan tidak dikenal.';
}
if ($interval < 1 || $interval > 365) {
    $errors['interval_days'] = 'Isi 1–365 hari.';
}
if (!valid_time($time)) {
    $errors['default_time'] = 'Jam belum benar.';
}
if (!$errors && value('SELECT id FROM care_rules WHERE catalog_id = ? AND care_type = ? AND id <> ?', [$catalogId, $type, $id])) {
    $errors['care_type'] = 'Jenis ini sudah punya aturan ' . lcfirst_mb(care($type)['label']) . '.';
}
if ($errors) {
    json_error('Periksa kembali isian aturan.', 422, $errors);
}

$params = [$catalogId, $type, $interval, substr($time, 0, 5) . ':00', $tip ?: null, $active ? 1 : 0];
if ($rule) {
    q('UPDATE care_rules SET catalog_id = ?, care_type = ?, interval_days = ?, default_time = ?, tip = ?, is_active = ?, updated_at = NOW() WHERE id = ?', [...$params, $id]);
    json_out(['ok' => true, 'message' => 'Aturan diperbarui.']);
}
q('INSERT INTO care_rules (catalog_id, care_type, interval_days, default_time, tip, is_active) VALUES (?, ?, ?, ?, ?, ?)', $params);
json_out(['ok' => true, 'message' => 'Aturan ditambahkan.']);
