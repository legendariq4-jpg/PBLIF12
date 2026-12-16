<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$user = api_user('user');
$uid = (int) $user['id'];
if (!is_post()) {
    json_error('Metode tidak didukung.', 405);
}

$action = input('action');

if ($action === 'delete') {
    $note = row('SELECT * FROM growth_notes WHERE id = ? AND user_id = ?', [int_param('id', 0, $_POST), $uid]);
    if (!$note) {
        json_error('Catatan tidak ditemukan.', 404);
    }
    q('DELETE FROM growth_notes WHERE id = ?', [$note['id']]);
    delete_upload($note['photo']);
    json_out(['ok' => true, 'message' => 'Catatan dihapus.']);
}

if ($action !== 'save') {
    json_error('Aksi tidak dikenal.', 400);
}

$errors = [];
$plant = owned_plant(int_param('plant_id', 0, $_POST), $uid);
$title = input('title');
$text = input('note');
$date = input('noted_at');
$height = input('height_cm');
$leaves = input('leaf_count');
$condition = isset(HEALTH[input('plant_condition')]) ? input('plant_condition') : 'sehat';

if (!$plant) {
    $errors['plant_id'] = 'Pilih tanaman milikmu.';
}
if (mb_strlen($title) < 3 || mb_strlen($title) > 120) {
    $errors['title'] = 'Judul 3–120 karakter.';
}
if (mb_strlen($text) < 5) {
    $errors['note'] = 'Ceritakan sedikit lebih banyak (min. 5 karakter).';
} elseif (mb_strlen($text) > 2000) {
    $errors['note'] = 'Catatan maksimal 2.000 karakter.';
}
if (!valid_date($date) || $date > today()) {
    $errors['noted_at'] = 'Tanggal tidak valid.';
}
if ($height !== '' && (!is_numeric($height) || (float) $height < 0 || (float) $height > 2000)) {
    $errors['height_cm'] = 'Tinggi 0–2.000 cm.';
}
if ($leaves !== '' && (!ctype_digit($leaves) || (int) $leaves > 5000)) {
    $errors['leaf_count'] = 'Isi angka bulat.';
}

$photo = null;
if (!$errors) {
    try {
        $photo = store_upload('photo', 'notes');
    } catch (RuntimeException $e) {
        $errors['photo'] = $e->getMessage();
    }
}
if ($errors) {
    json_error('Periksa kembali isian catatan.', 422, $errors);
}

$notedAt = $date . ' ' . ($date === today() ? date('H:i:s') : '12:00:00');
q('INSERT INTO growth_notes (plant_id, user_id, title, note, height_cm, leaf_count, plant_condition, photo, noted_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
    [$plant['id'], $uid, $title, $text, $height === '' ? null : round((float) $height, 1), $leaves === '' ? null : (int) $leaves, $condition, $photo, $notedAt]);
q('UPDATE plants SET health_status = ?, updated_at = NOW() WHERE id = ?', [$condition, $plant['id']]);
log_activity($uid, (int) $plant['id'], 'catatan', 'Catatan: ' . lcfirst_mb($title));

json_out(['ok' => true, 'message' => 'Catatan untuk ' . $plant['name'] . ' tersimpan.']);
