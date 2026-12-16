<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$user = api_user('user');
$uid = (int) $user['id'];
if (!is_post()) {
    json_error('Metode tidak didukung.', 405);
}

function owned_schedule(int $id, int $uid): ?array
{
    return row('SELECT s.*, p.name AS plant_name FROM care_schedules s JOIN plants p ON p.id = s.plant_id WHERE s.id = ? AND p.user_id = ?', [$id, $uid]);
}

$action = input('action');

if ($action === 'toggle') {
    $s = owned_schedule(int_param('id', 0, $_POST), $uid);
    if (!$s) {
        json_error('Jadwal tidak ditemukan.', 404);
    }
    $active = input('active') === '1';
    q('UPDATE care_schedules SET is_active = ?, updated_at = NOW() WHERE id = ?', [$active ? 1 : 0, $s['id']]);
    if ($active) {
        ensure_user_window($uid);
    } else {
        q("DELETE FROM care_tasks WHERE schedule_id = ? AND status = 'pending' AND due_date >= ?", [$s['id'], today()]);
    }
    $label = care($s['care_type'])['verb'] . ' ' . $s['plant_name'];
    json_out(['ok' => true, 'message' => $label . ($active ? ' diaktifkan.' : ' dijeda.')]);
}

if ($action === 'delete') {
    $s = owned_schedule(int_param('id', 0, $_POST), $uid);
    if (!$s) {
        json_error('Jadwal tidak ditemukan.', 404);
    }
    remove_schedule((int) $s['id']);
    json_out(['ok' => true, 'message' => 'Jadwal ' . lcfirst_mb(care($s['care_type'])['label']) . ' ' . $s['plant_name'] . ' dihapus.']);
}

if ($action !== 'save') {
    json_error('Aksi tidak dikenal.', 400);
}

$errors = [];
$plant = owned_plant(int_param('plant_id', 0, $_POST), $uid);
$type = input('care_type');
$interval = int_param('interval_days', 0, $_POST);
$time = input('care_time');
$start = input('start_date');
$active = !empty($_POST['is_active']);

if (!$plant) {
    $errors['plant_id'] = 'Pilih tanaman milikmu.';
}
if (!isset(CARE_TYPES[$type])) {
    $errors['care_type'] = 'Jenis perawatan tidak dikenal.';
}
if ($interval < 1 || $interval > 365) {
    $errors['interval_days'] = 'Isi 1–365 hari.';
}
if (!valid_time($time)) {
    $errors['care_time'] = 'Jam belum benar.';
}
if (!valid_date($start) || $start < add_days(today(), -30)) {
    $errors['start_date'] = 'Tanggal mulai paling lama 30 hari ke belakang.';
}

$id = int_param('id', 0, $_POST);
$existing = $id ? owned_schedule($id, $uid) : null;
if ($id && !$existing) {
    json_error('Jadwal tidak ditemukan.', 404);
}
if (!$errors && $existing && ((int) $existing['plant_id'] !== (int) $plant['id'] || $existing['care_type'] !== $type)) {
    $clash = value('SELECT id FROM care_schedules WHERE plant_id = ? AND care_type = ? AND id <> ?', [$plant['id'], $type, $existing['id']]);
    if ($clash) {
        $errors['care_type'] = $plant['name'] . ' sudah punya jadwal ' . lcfirst_mb(care($type)['label']) . '.';
    }
}
if ($errors) {
    json_error('Periksa kembali isian jadwal.', 422, $errors);
}

$label = care($type)['verb'] . ' ' . $plant['name'];
if ($existing) {
    q('UPDATE care_schedules SET plant_id = ?, care_type = ?, interval_days = ?, care_time = ?, start_date = ?, is_active = ?, updated_at = NOW() WHERE id = ?',
        [$plant['id'], $type, $interval, substr($time, 0, 5) . ':00', $start, $active ? 1 : 0, $existing['id']]);
    q("DELETE FROM care_tasks WHERE schedule_id = ? AND status = 'pending' AND due_date >= ?", [$existing['id'], today()]);
    ensure_user_window($uid);
    json_out(['ok' => true, 'message' => 'Jadwal ' . $label . ' diperbarui.']);
}

$had = value('SELECT id FROM care_schedules WHERE plant_id = ? AND care_type = ?', [$plant['id'], $type]);
save_schedule((int) $plant['id'], $uid, $type, $interval, $time, $start, $active);
json_out(['ok' => true, 'message' => $had ? 'Jadwal ' . $label . ' diperbarui.' : 'Jadwal ' . $label . ' ditambahkan.']);
