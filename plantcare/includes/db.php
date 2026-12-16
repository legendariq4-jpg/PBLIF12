<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => true,
        ]);
        // Samakan zona waktu MySQL dengan PHP agar NOW()/CURDATE() konsisten.
        $pdo->exec("SET time_zone = '" . date('P') . "'");
    } catch (PDOException $e) {
        db_unavailable($e);
    }
    return $pdo;
}

function db_unavailable(PDOException $e): never
{
    $isApi = str_contains(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), '/api/');
    $hint = 'Pastikan MySQL di Laragon sudah berjalan (Start All) dan database "' . DB_NAME . '" sudah di-import dari database/plantcare.sql.';
    if ($isApi) {
        json_out(['ok' => false, 'message' => 'Database tidak dapat dihubungi. ' . $hint], 500);
    }
    http_response_code(500);
    $detail = APP_DEBUG ? '<pre style="white-space:pre-wrap;font-size:12px;color:#7a3b2e">' . e($e->getMessage()) . '</pre>' : '';
    echo '<!doctype html><html lang="id"><meta charset="utf-8"><title>Database belum siap</title>'
        . '<body style="font-family:system-ui;background:#f6f7f1;color:#1c3a2a;display:grid;place-items:center;min-height:100vh;margin:0">'
        . '<div style="max-width:520px;background:#fff;padding:32px;border-radius:18px">'
        . '<h1 style="margin:0 0 8px;font-size:22px">Database belum siap</h1>'
        . '<p style="color:#5e6b62;line-height:1.6">' . e($hint) . '</p>' . $detail . '</div></body></html>';
    exit;
}

function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function rows(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function row(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

function value(string $sql, array $params = []): mixed
{
    $v = q($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}

/** Placeholder "?, ?, ?" untuk klausa IN. */
function in_list(array $values): string
{
    return implode(',', array_fill(0, max(1, count($values)), '?'));
}
