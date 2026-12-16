<?php
declare(strict_types=1);

/* ---------------------------------------------------------------------
 * Kamus domain
 * ------------------------------------------------------------------- */

const CARE_TYPES = [
    'siram'     => ['label' => 'Penyiraman',   'verb' => 'Siram',     'icon' => 'droplet',   'tone' => 'water', 'done' => 'Penyiraman selesai'],
    'pupuk'     => ['label' => 'Pemupukan',    'verb' => 'Pupuk',     'icon' => 'leaf',      'tone' => 'leaf',  'done' => 'Pemupukan selesai'],
    'semprot'   => ['label' => 'Semprot daun', 'verb' => 'Semprot',   'icon' => 'spray-can', 'tone' => 'mist',  'done' => 'Penyemprotan daun selesai'],
    'pangkas'   => ['label' => 'Pemangkasan',  'verb' => 'Pangkas',   'icon' => 'scissors',  'tone' => 'earth', 'done' => 'Pemangkasan selesai'],
    'ganti_pot' => ['label' => 'Ganti pot',    'verb' => 'Ganti pot', 'icon' => 'shovel',    'tone' => 'earth', 'done' => 'Ganti pot selesai'],
];

const HEALTH = [
    'sehat'           => ['label' => 'Sehat',           'tone' => 'ok'],
    'perlu_perhatian' => ['label' => 'Perlu perhatian', 'tone' => 'warn'],
    'sakit'           => ['label' => 'Sakit',           'tone' => 'danger'],
];

const LOCATIONS = ['Teras depan', 'Ruang tamu', 'Ruang belajar', 'Ruang kerja', 'Kamar tidur', 'Dapur', 'Balkon', 'Kamar mandi', 'Halaman belakang'];
const LIGHT_LEVELS = ['Langsung', 'Terang tidak langsung', 'Tidak langsung', 'Teduh hingga terang', 'Teduh'];
const HUMIDITY_LEVELS = ['Rendah', 'Sedang', 'Tinggi'];
const CATALOG_CATEGORIES = ['Daun hias', 'Tanaman gantung', 'Sukulen', 'Kaktus & sukulen', 'Bunga', 'Pakis', 'Pohon indoor', 'Herbal'];
const DIFFICULTY = ['mudah' => 'Mudah', 'sedang' => 'Sedang', 'sulit' => 'Sulit'];

function care(string $type): array
{
    return CARE_TYPES[$type] ?? CARE_TYPES['siram'];
}

function health(string $status): array
{
    return HEALTH[$status] ?? HEALTH['sehat'];
}

function interval_label(int $days): string
{
    return match (true) {
        $days <= 1 => 'Setiap hari',
        default => $days . ' hari sekali',
    };
}

function task_title(array $task): string
{
    return care($task['care_type'])['verb'] . ' ' . $task['plant_name'];
}

/* ---------------------------------------------------------------------
 * Jadwal berulang -> tugas harian
 * ------------------------------------------------------------------- */

/**
 * Pastikan setiap jadwal aktif sudah punya baris care_tasks untuk tiap
 * tanggal jatuh tempo di rentang [$from, $to]. Idempoten (INSERT IGNORE
 * + unique key schedule_id, due_date). $userId null = semua pengguna.
 */
function ensure_tasks(?int $userId, string $from, string $to): void
{
    $days = days_between($from, $to);
    if ($days < 0) {
        return;
    }
    $days = min($days, 62);
    $seq = implode(' UNION ALL ', array_map(static fn(int $i) => 'SELECT ' . $i . ' AS n', range(0, $days)));
    $sql = "INSERT IGNORE INTO care_tasks (schedule_id, plant_id, user_id, care_type, due_date, due_time, status)
            SELECT s.id, s.plant_id, p.user_id, s.care_type, d.dt, s.care_time, 'pending'
            FROM care_schedules s
            JOIN plants p ON p.id = s.plant_id
            JOIN users u  ON u.id = p.user_id AND u.status = 'aktif'
            JOIN (SELECT n, DATE_ADD(?, INTERVAL n DAY) AS dt FROM ($seq) seq) d
              ON d.dt >= s.start_date
             AND d.dt >= DATE(s.created_at)
             AND MOD(DATEDIFF(d.dt, s.start_date), s.interval_days) = 0
            WHERE s.is_active = 1";
    $params = [$from];
    if ($userId !== null) {
        $sql .= ' AND p.user_id = ?';
        $params[] = $userId;
    }
    q($sql, $params);
}

/** Rentang standar yang dijaga setiap kali halaman pengguna dibuka. */
function ensure_user_window(int $userId): void
{
    ensure_tasks($userId, add_days(today(), -7), add_days(today(), 14));
}

function task_select_sql(): string
{
    return "SELECT t.*, p.name AS plant_name, p.location, p.photo, p.latin_name,
                   c.image AS catalog_image, s.interval_days
            FROM care_tasks t
            JOIN plants p ON p.id = t.plant_id
            LEFT JOIN plant_catalog c ON c.id = p.catalog_id
            JOIN care_schedules s ON s.id = t.schedule_id";
}

function tasks_on(int $userId, string $date): array
{
    return rows(task_select_sql() . ' WHERE t.user_id = ? AND t.due_date = ? ORDER BY t.due_time, t.id', [$userId, $date]);
}

function overdue_tasks(int $userId, int $lookbackDays = 7): array
{
    return rows(
        task_select_sql() . " WHERE t.user_id = ? AND t.status = 'pending' AND t.due_date < ? AND t.due_date >= ?
         ORDER BY t.due_date DESC, t.due_time",
        [$userId, today(), add_days(today(), -$lookbackDays)]
    );
}

/** Ringkasan progres untuk satu hari (dipakai hero Beranda & respons API). */
function day_progress(array $tasks): array
{
    $total = count($tasks);
    $done = count(array_filter($tasks, static fn($t) => $t['status'] === 'done'));
    $pending = $total - $done;
    $text = match (true) {
        $total === 0 => 'Tidak ada jadwal hari ini. Waktu yang pas untuk menulis catatan pertumbuhan.',
        $pending === 0 => 'Semua perawatan hari ini selesai. Tanamanmu berterima kasih!',
        default => $pending . ' perawatan menanti hari ini. Yuk, lanjutkan rutinitasmu!',
    };
    return [
        'done' => $done, 'total' => $total, 'pending' => $pending,
        'percent' => percent($done, $total), 'text' => $text,
        'pending_label' => $pending . ' tugas',
    ];
}

/** Hitung tanggal jatuh tempo berikutnya (>= $from) dari sebuah jadwal. */
function next_due_date(array $schedule, string $from): string
{
    $start = $schedule['start_date'];
    $interval = max(1, (int) $schedule['interval_days']);
    if ($from <= $start) {
        return $start;
    }
    $diff = days_between($start, $from);
    $mod = $diff % $interval;
    return $mod === 0 ? $from : add_days($from, $interval - $mod);
}

function schedules_for_plants(array $plantIds): array
{
    if (!$plantIds) {
        return [];
    }
    $out = [];
    $sql = 'SELECT * FROM care_schedules WHERE plant_id IN (' . in_list($plantIds) . ")
            ORDER BY FIELD(care_type, 'siram', 'pupuk', 'semprot', 'pangkas', 'ganti_pot')";
    foreach (rows($sql, $plantIds) as $s) {
        $out[(int) $s['plant_id']][$s['care_type']] = $s;
    }
    return $out;
}

/**
 * Label status kartu tanaman: "Siram hari ini", "Sudah disiram", dst.
 * $todayTasks: tugas hari ini milik tanaman tsb; $schedules: jadwal tanaman.
 */
function plant_status(array $plant, array $todayTasks, array $schedules): array
{
    $pending = array_values(array_filter($todayTasks, static fn($t) => $t['status'] === 'pending'));
    $water = array_values(array_filter($todayTasks, static fn($t) => $t['care_type'] === 'siram'));

    if ($water && $water[0]['status'] === 'pending') {
        return ['label' => 'Siram hari ini', 'tone' => 'warm'];
    }
    if ($pending) {
        return ['label' => care($pending[0]['care_type'])['verb'] . ' hari ini', 'tone' => 'warm'];
    }
    if ($water) {
        return ['label' => 'Sudah disiram', 'tone' => 'ok'];
    }
    if ($plant['health_status'] !== 'sehat') {
        return ['label' => health($plant['health_status'])['label'], 'tone' => health($plant['health_status'])['tone']];
    }
    $next = null;
    foreach ($schedules as $s) {
        if (!(int) $s['is_active']) {
            continue;
        }
        $d = next_due_date($s, add_days(today(), 1));
        if ($next === null || $d < $next['date']) {
            $next = ['date' => $d, 'type' => $s['care_type']];
        }
    }
    if ($next) {
        return ['label' => care($next['type'])['verb'] . ' ' . due_phrase($next['date']), 'tone' => 'neutral'];
    }
    return ['label' => 'Belum ada jadwal', 'tone' => 'neutral'];
}

/** Daftar tanaman + status + jadwal untuk ditampilkan sebagai kartu. */
function user_plants(int $userId, array $filters = []): array
{
    $where = ['p.user_id = ?'];
    $params = [$userId];
    if (!empty($filters['q'])) {
        $where[] = '(p.name LIKE ? OR p.latin_name LIKE ? OR p.location LIKE ?)';
        $like = '%' . $filters['q'] . '%';
        array_push($params, $like, $like, $like);
    }
    if (!empty($filters['location'])) {
        $where[] = 'p.location = ?';
        $params[] = $filters['location'];
    }
    if (!empty($filters['health'])) {
        $where[] = 'p.health_status = ?';
        $params[] = $filters['health'];
    }
    $plants = rows(
        'SELECT p.*, c.image AS catalog_image FROM plants p LEFT JOIN plant_catalog c ON c.id = p.catalog_id
         WHERE ' . implode(' AND ', $where) . ' ORDER BY p.created_at ASC, p.id ASC',
        $params
    );
    $ids = array_map(static fn($p) => (int) $p['id'], $plants);
    $schedules = schedules_for_plants($ids);
    $byPlant = [];
    foreach (tasks_on($userId, today()) as $t) {
        $byPlant[(int) $t['plant_id']][] = $t;
    }
    foreach ($plants as &$p) {
        $pid = (int) $p['id'];
        $p['schedules'] = $schedules[$pid] ?? [];
        $p['today_tasks'] = $byPlant[$pid] ?? [];
        $p['status'] = plant_status($p, $p['today_tasks'], $p['schedules']);
        $p['priority'] = count(array_filter($p['today_tasks'], static fn($t) => $t['status'] === 'pending')) * 10 + count($p['today_tasks']);
    }
    unset($p);
    return $plants;
}

function plant_photo(array $plant): string
{
    return media_url($plant['photo'] ?: ($plant['catalog_image'] ?? null));
}

/* ---------------------------------------------------------------------
 * Menyelesaikan tugas
 * ------------------------------------------------------------------- */

/** Tandai tugas selesai / batal selesai. Mengembalikan baris tugas terbaru. */
function set_task_done(int $taskId, int $userId, bool $done): array
{
    $task = row(task_select_sql() . ' WHERE t.id = ? AND t.user_id = ?', [$taskId, $userId]);
    if (!$task) {
        throw new RuntimeException('Tugas tidak ditemukan.');
    }
    if ($task['due_date'] > today()) {
        throw new RuntimeException('Tugas ini baru bisa ditandai pada ' . date_long($task['due_date']) . '.');
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        if ($done && $task['status'] !== 'done') {
            q("UPDATE care_tasks SET status = 'done', completed_at = NOW() WHERE id = ?", [$taskId]);
            log_activity($userId, (int) $task['plant_id'], 'perawatan', care($task['care_type'])['done'], $taskId);
        } elseif (!$done && $task['status'] === 'done') {
            q("UPDATE care_tasks SET status = 'pending', completed_at = NULL WHERE id = ?", [$taskId]);
            q('DELETE FROM activity_logs WHERE task_id = ?', [$taskId]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return row(task_select_sql() . ' WHERE t.id = ?', [$taskId]);
}

/* ---------------------------------------------------------------------
 * Jadwal: simpan / perbarui
 * ------------------------------------------------------------------- */

/**
 * Upsert jadwal satu jenis perawatan untuk tanaman. Bila ritme berubah,
 * tugas tertunda mulai hari ini dihapus lalu dibangkitkan ulang.
 */
function save_schedule(int $plantId, int $userId, string $type, int $interval, string $time, string $startDate, bool $active = true): void
{
    $time = substr($time, 0, 5) . ':00';
    $existing = row('SELECT * FROM care_schedules WHERE plant_id = ? AND care_type = ?', [$plantId, $type]);
    if ($existing) {
        $changed = (int) $existing['interval_days'] !== $interval
            || $existing['care_time'] !== $time
            || $existing['start_date'] !== $startDate
            || (bool) $existing['is_active'] !== $active;
        if (!$changed) {
            return;
        }
        q('UPDATE care_schedules SET interval_days = ?, care_time = ?, start_date = ?, is_active = ?, updated_at = NOW() WHERE id = ?',
            [$interval, $time, $startDate, $active ? 1 : 0, $existing['id']]);
        q("DELETE FROM care_tasks WHERE schedule_id = ? AND status = 'pending' AND due_date >= ?", [$existing['id'], today()]);
    } else {
        q('INSERT INTO care_schedules (plant_id, care_type, interval_days, care_time, start_date, is_active) VALUES (?, ?, ?, ?, ?, ?)',
            [$plantId, $type, $interval, $time, $startDate, $active ? 1 : 0]);
    }
    ensure_user_window($userId);
}

function remove_schedule(int $scheduleId): void
{
    // Riwayat tugas yang sudah selesai tetap ada di activity_logs (task_id -> NULL).
    q('DELETE FROM care_schedules WHERE id = ?', [$scheduleId]);
}

/* ---------------------------------------------------------------------
 * Aktivitas & notifikasi
 * ------------------------------------------------------------------- */

function log_activity(int $userId, ?int $plantId, string $type, string $description, ?int $taskId = null): void
{
    q('INSERT INTO activity_logs (user_id, plant_id, task_id, type, description) VALUES (?, ?, ?, ?, ?)',
        [$userId, $plantId, $taskId, $type, mb_substr($description, 0, 255)]);
}

function notify(int $userId, string $type, string $title, string $message, ?string $link = null): void
{
    q('INSERT INTO notifications (user_id, type, title, message, link) VALUES (?, ?, ?, ?, ?)',
        [$userId, $type, $title, mb_substr($message, 0, 255), $link]);
}

function notify_admins(string $type, string $title, string $message, ?string $link = null): void
{
    foreach (rows("SELECT id FROM users WHERE role = 'admin' AND status = 'aktif'") as $a) {
        notify((int) $a['id'], $type, $title, $message, $link);
    }
}

/** Satu pengingat harian berisi jumlah perawatan yang menanti. */
function ensure_daily_reminder(array $user): void
{
    if ($user['role'] !== 'user' || !(int) $user['notify_reminder']) {
        return;
    }
    if (date('H:i:s') < $user['reminder_time']) {
        return;
    }
    $exists = value("SELECT id FROM notifications WHERE user_id = ? AND type = 'tugas' AND created_at >= ? LIMIT 1", [$user['id'], today() . ' 00:00:00']);
    if ($exists) {
        return;
    }
    $tasks = tasks_on((int) $user['id'], today());
    $pending = array_values(array_filter($tasks, static fn($t) => $t['status'] === 'pending'));
    if (!$pending) {
        return;
    }
    $names = array_slice(array_map('task_title', $pending), 0, 2);
    $more = count($pending) > 2 ? ', dan lainnya' : '';
    notify((int) $user['id'], 'tugas', count($pending) . ' perawatan menanti hari ini', implode(', ', $names) . $more . '.', 'user/jadwal.php');
}

function unread_count(int $userId): int
{
    return (int) value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
}

function activity_feed(int $userId, int $limit = 10, int $offset = 0, array $filters = []): array
{
    [$where, $params] = activity_where($userId, $filters);
    return rows(
        'SELECT a.*, p.name AS plant_name FROM activity_logs a LEFT JOIN plants p ON p.id = a.plant_id
         WHERE ' . $where . ' ORDER BY a.created_at DESC, a.id DESC LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
        $params
    );
}

function activity_count(int $userId, array $filters = []): int
{
    [$where, $params] = activity_where($userId, $filters);
    return (int) value('SELECT COUNT(*) FROM activity_logs a WHERE ' . $where, $params);
}

function activity_where(int $userId, array $filters): array
{
    $where = ['a.user_id = ?'];
    $params = [$userId];
    if (!empty($filters['type'])) {
        $where[] = 'a.type = ?';
        $params[] = $filters['type'];
    }
    if (!empty($filters['plant'])) {
        $where[] = 'a.plant_id = ?';
        $params[] = (int) $filters['plant'];
    }
    return [implode(' AND ', $where), $params];
}

/** Ambil tanaman milik pengguna atau null. */
function owned_plant(int $plantId, int $userId): ?array
{
    return row(
        'SELECT p.*, c.image AS catalog_image, c.name AS catalog_name, c.care_tip, c.humidity
         FROM plants p LEFT JOIN plant_catalog c ON c.id = p.catalog_id
         WHERE p.id = ? AND p.user_id = ?',
        [$plantId, $userId]
    );
}
