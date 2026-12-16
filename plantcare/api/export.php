<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$user = current_user();
if (!$user || $user['role'] !== 'admin') {
    http_response_code(403);
    exit('Khusus administrator.');
}

$to = query_param('sampai', today());
$from = query_param('dari', add_days(today(), -6));
if (!valid_date($to)) {
    $to = today();
}
if (!valid_date($from) || $from > $to) {
    $from = add_days($to, -6);
}
$jenis = query_param('jenis', 'harian');

switch ($jenis) {
    case 'pengguna':
        $head = ['Nama', 'Email', 'Status', 'Tanaman', 'Tugas', 'Selesai', 'Kepatuhan (%)'];
        $data = array_map(static fn($u) => [$u['name'], $u['email'], $u['status'], $u['plants'], $u['total'], $u['done'], (int) $u['total'] ? $u['percent'] : ''], report_by_user($from, $to, 1000));
        break;
    case 'perawatan':
        $head = ['Jenis perawatan', 'Tugas', 'Selesai', 'Kepatuhan (%)'];
        $data = array_map(static fn($r) => [care($r['type'])['label'], $r['total'], $r['done'], percent($r['done'], $r['total'])], report_by_type($from, $to));
        break;
    default:
        $jenis = 'harian';
        $head = ['Tanggal', 'Terjadwal', 'Selesai', 'Belum selesai', 'Kepatuhan (%)'];
        $data = array_map(static fn($d) => [$d['date'], $d['total'], $d['done'], $d['total'] - $d['done'], $d['total'] ? percent($d['done'], $d['total']) : ''], report_daily($from, $to));
}

$filename = sprintf('plantcare-%s-%s_%s.csv', $jenis, $from, $to);
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
// Titik koma: pemisah daftar bawaan Excel berlokal Indonesia.
fputcsv($out, ['Laporan PlantCare', $jenis, $from . ' s.d. ' . $to], ';');
fputcsv($out, [], ';');
fputcsv($out, $head, ';');
foreach ($data as $r) {
    fputcsv($out, $r, ';');
}
fclose($out);
