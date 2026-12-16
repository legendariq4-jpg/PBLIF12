<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$user = api_user('user');
$uid = (int) $user['id'];
if (!is_post()) {
    json_error('Metode tidak didukung.', 405);
}

try {
    switch (input('action')) {
        case 'toggle':
            $done = input('done') === '1';
            $task = set_task_done(int_param('task_id', 0, $_POST), $uid, $done);
            $status = task_status_text($task);
            json_out([
                'ok' => true,
                'message' => $done ? task_title($task) . ' selesai. Kerja bagus!' : task_title($task) . ' ditandai belum selesai.',
                'task' => [
                    'id' => (int) $task['id'],
                    'title' => task_title($task),
                    'icon' => care($task['care_type'])['icon'],
                    'status_text' => $status['text'],
                    'status_tone' => $status['tone'],
                ],
                'progress' => day_progress(tasks_on($uid, today())),
            ]);

        case 'water':
            $plant = owned_plant(int_param('plant_id', 0, $_POST), $uid);
            if (!$plant) {
                json_error('Tanaman tidak ditemukan.', 404);
            }
            ensure_user_window($uid);
            $pending = value(
                "SELECT id FROM care_tasks WHERE plant_id = ? AND care_type = 'siram' AND status = 'pending' AND due_date <= ? ORDER BY due_date DESC LIMIT 1",
                [$plant['id'], today()]
            );
            if ($pending) {
                set_task_done((int) $pending, $uid, true);
                json_out(['ok' => true, 'message' => 'Penyiraman ' . $plant['name'] . ' tercatat. Segar lagi!']);
            }
            $already = value(
                "SELECT id FROM activity_logs WHERE plant_id = ? AND type = 'perawatan' AND description LIKE 'Penyiraman%' AND created_at >= ? LIMIT 1",
                [$plant['id'], today() . ' 00:00:00']
            );
            if ($already) {
                json_error($plant['name'] . ' sudah disiram hari ini.');
            }
            log_activity($uid, (int) $plant['id'], 'perawatan', 'Penyiraman selesai (di luar jadwal)');
            json_out(['ok' => true, 'message' => 'Penyiraman di luar jadwal tercatat untuk ' . $plant['name'] . '.']);
    }
} catch (RuntimeException $e) {
    json_error($e->getMessage());
}

json_error('Aksi tidak dikenal.', 400);
