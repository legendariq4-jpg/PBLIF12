<?php
require dirname(__DIR__, 2) . '/includes/bootstrap.php';

api_user('admin');
if (!is_post()) {
    json_error('Metode tidak didukung.', 405);
}
$action = input('action');
$id = int_param('id', 0, $_POST);

if ($action === 'delete') {
    $c = row('SELECT * FROM plant_catalog WHERE id = ?', [$id]);
    if (!$c) {
        json_error('Jenis tanaman tidak ditemukan.', 404);
    }
    q('DELETE FROM plant_catalog WHERE id = ?', [$id]);
    delete_upload($c['image']);
    json_out(['ok' => true, 'message' => $c['name'] . ' dihapus dari katalog.']);
}

if ($action !== 'save') {
    json_error('Aksi tidak dikenal.', 400);
}

$existing = $id ? row('SELECT * FROM plant_catalog WHERE id = ?', [$id]) : null;
if ($id && !$existing) {
    json_error('Jenis tanaman tidak ditemukan.', 404);
}
$f = [
    'name' => input('name'),
    'latin_name' => input('latin_name'),
    'category' => input('category'),
    'light' => in_array(input('light'), LIGHT_LEVELS, true) ? input('light') : 'Tidak langsung',
    'humidity' => in_array(input('humidity'), HUMIDITY_LEVELS, true) ? input('humidity') : 'Sedang',
    'difficulty' => isset(DIFFICULTY[input('difficulty')]) ? input('difficulty') : 'mudah',
    'description' => mb_substr(input('description'), 0, 600),
    'care_tip' => mb_substr(input('care_tip'), 0, 255),
];
$errors = [];
if (mb_strlen($f['name']) < 2 || mb_strlen($f['name']) > 100) {
    $errors['name'] = 'Nama 2–100 karakter.';
} elseif (value('SELECT id FROM plant_catalog WHERE name = ? AND id <> ?', [$f['name'], $id])) {
    $errors['name'] = 'Jenis dengan nama ini sudah ada.';
}
if (mb_strlen($f['latin_name']) < 3) {
    $errors['latin_name'] = 'Isi nama latin.';
}
if ($f['category'] === '' || mb_strlen($f['category']) > 60) {
    $errors['category'] = 'Isi kategori.';
}
$image = null;
if (!$errors) {
    try {
        $image = store_upload('image', 'catalog');
    } catch (RuntimeException $e) {
        $errors['image'] = $e->getMessage();
    }
}
if ($errors) {
    json_error('Periksa kembali data katalog.', 422, $errors);
}

if ($existing) {
    q('UPDATE plant_catalog SET name = ?, latin_name = ?, category = ?, light = ?, humidity = ?, difficulty = ?, description = ?, care_tip = ?, image = ?, updated_at = NOW() WHERE id = ?',
        [$f['name'], $f['latin_name'], $f['category'], $f['light'], $f['humidity'], $f['difficulty'], $f['description'] ?: null, $f['care_tip'] ?: null, $image ?? $existing['image'], $id]);
    if ($image) {
        delete_upload($existing['image']);
    }
    json_out(['ok' => true, 'message' => $f['name'] . ' diperbarui.']);
}

q('INSERT INTO plant_catalog (name, latin_name, category, light, humidity, difficulty, description, care_tip, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
    [$f['name'], $f['latin_name'], $f['category'], $f['light'], $f['humidity'], $f['difficulty'], $f['description'] ?: null, $f['care_tip'] ?: null, $image]);
$newId = (int) db()->lastInsertId();
// Beri aturan siram bawaan supaya jenis baru langsung berguna.
q("INSERT INTO care_rules (catalog_id, care_type, interval_days, default_time, tip) VALUES (?, 'siram', 3, '08:00:00', NULL)", [$newId]);
json_out(['ok' => true, 'message' => $f['name'] . ' ditambahkan ke katalog dengan aturan siram 3 hari sekali.', 'redirect' => 'admin/aturan.php?katalog=' . $newId]);
