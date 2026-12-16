<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$user = api_user();
$uid = (int) $user['id'];

if (is_post()) {
    $action = input('action');
    if ($action === 'read') {
        q('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?', [int_param('id', 0, $_POST), $uid]);
        json_out(['ok' => true, 'unread' => unread_count($uid)]);
    }
    if ($action === 'read_all') {
        q('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$uid]);
        json_out(['ok' => true, 'message' => 'Semua notifikasi ditandai sudah dibaca.', 'unread' => 0]);
    }
    json_error('Aksi tidak dikenal.', 400);
}

$items = array_map(static fn($n) => [
    'id' => (int) $n['id'],
    'type' => $n['type'],
    'title' => $n['title'],
    'message' => $n['message'],
    'link' => $n['link'],
    'is_read' => (bool) (int) $n['is_read'],
    'time' => time_ago($n['created_at']),
], rows('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 12', [$uid]));

json_out(['ok' => true, 'items' => $items, 'unread' => unread_count($uid)]);
