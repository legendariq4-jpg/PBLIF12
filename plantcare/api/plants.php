<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$user = api_user('user');
$uid = (int) $user['id'];
if (!is_post()) {
    json_error('Metode tidak didukung.', 405);
}

$action = input('action');

if ($action === 'delete') {
    $plant = owned_plant(int_param('id', 0, $_POST), $uid);
    if (!$plant) {
        json_error('Tanaman tidak ditemukan.', 404);
    }
    q('DELETE FROM plants WHERE id = ?', [$plant['id']]);
    delete_upload($plant['photo']);
    log_activity($uid, null, 'tanaman', 'Menghapus ' . $plant['name'] . ' dari koleksi');
    json_out(['ok' => true, 'message' => $plant['name'] . ' dihapus dari koleksi.', 'redirect' => 'user/tanaman.php']);
}

if ($action !== 'save') {
    json_error('Aksi tidak dikenal.', 400);
}

$id = int_param('id', 0, $_POST);
$existing = $id ? owned_plant($id, $uid) : null;
if ($id && !$existing) {
    json_error('Tanaman tidak ditemukan.', 404);
}

$errors = [];
$catalogId = input('catalog_id') !== '' ? (int) input('catalog_id') : null;
if ($catalogId !== null && !value('SELECT id FROM plant_catalog WHERE id = ?', [$catalogId])) {
    $catalogId = null;
}
$name = input('name');
$latin = input('latin_name');
$location = input('location');
$light = in_array(input('light'), LIGHT_LEVELS, true) ? input('light') : 'Tidak langsung';
$acquired = input('acquired_at');
$health = isset(HEALTH[input('health_status')]) ? input('health_status') : 'sehat';
$notes = input('notes');

if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
    $errors['name'] = 'Nama tanaman 2–100 karakter.';
}
if ($location === '' || mb_strlen($location) > 100) {
    $errors['location'] = 'Isi lokasi tanaman, contoh: Teras depan.';
}
if (!valid_date($acquired) || $acquired > today()) {
    $errors['acquired_at'] = 'Tanggal tidak valid atau masih di masa depan.';
}

$start = input('sched_start');
if (!valid_date($start)) {
    $start = today();
}
$sched = [];
$rawSched = is_array($_POST['sched'] ?? null) ? $_POST['sched'] : [];
foreach (['siram', 'pupuk', 'semprot', 'pangkas'] as $type) {
    $row = is_array($rawSched[$type] ?? null) ? $rawSched[$type] : [];
    $on = !empty($row['on']);
    $interval = (int) ($row['interval'] ?? 0);
    $time = (string) ($row['time'] ?? '08:00');
    if ($on && ($interval < 1 || $interval > 365)) {
        $errors['sched'] = 'Interval ' . lcfirst_mb(care($type)['label']) . ' harus 1–365 hari.';
    }
    if ($on && !valid_time($time)) {
        $errors['sched'] = 'Jam ' . lcfirst_mb(care($type)['label']) . ' belum benar.';
    }
    $sched[$type] = ['on' => $on, 'interval' => max(1, $interval), 'time' => valid_time($time) ? substr($time, 0, 5) : '08:00'];
}

$photo = null;
if (!$errors) {
    try {
        $photo = store_upload('photo', 'plants');
    } catch (RuntimeException $e) {
        $errors['photo'] = $e->getMessage();
    }
}
if ($errors) {
    json_error('Periksa kembali isian yang ditandai.', 422, $errors);
}

$pdo = db();
$pdo->beginTransaction();
try {
    if ($existing) {
        $pid = (int) $existing['id'];
        q('UPDATE plants SET catalog_id = ?, name = ?, latin_name = ?, location = ?, light = ?, health_status = ?, acquired_at = ?, notes = ?, photo = ?, updated_at = NOW() WHERE id = ?',
            [$catalogId, $name, $latin ?: null, $location, $light, $health, $acquired, $notes ?: null, $photo ?? $existing['photo'], $pid]);
    } else {
        q('INSERT INTO plants (user_id, catalog_id, name, latin_name, location, light, photo, health_status, acquired_at, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$uid, $catalogId, $name, $latin ?: null, $location, $light, $photo, $health, $acquired, $notes ?: null]);
        $pid = (int) $pdo->lastInsertId();
        log_activity($uid, $pid, 'tanaman', 'Menambahkan ' . $name . ' ke koleksi');
    }

    $current = schedules_for_plants([$pid])[$pid] ?? [];
    foreach ($sched as $type => $s) {
        $old = $current[$type] ?? null;
        if (!$s['on'] && !$old) {
            continue;
        }
        // Ritme sama → pertahankan tanggal mulai agar urutan tugas tidak bergeser.
        $startDate = ($old && (int) $old['interval_days'] === $s['interval']) ? $old['start_date'] : $start;
        save_schedule($pid, $uid, $type, $s['interval'], $s['time'], $startDate, $s['on']);
        if (!$s['on'] && $old) {
            q("DELETE FROM care_tasks WHERE schedule_id = ? AND status = 'pending' AND due_date >= ?", [$old['id'], today()]);
        }
    }
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    delete_upload($photo);
    throw $e;
}

if ($existing && $photo) {
    delete_upload($existing['photo']);
}

json_out([
    'ok' => true,
    'message' => $existing ? 'Perubahan ' . $name . ' disimpan.' : $name . ' bergabung ke koleksimu!',
    'redirect' => 'user/tanaman-detail.php?id=' . $pid,
]);
