<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

require APP_ROOT . '/config/config.php';

date_default_timezone_set(APP_TIMEZONE);
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');

require APP_ROOT . '/includes/helpers.php';
require APP_ROOT . '/includes/db.php';
require APP_ROOT . '/includes/auth.php';
require APP_ROOT . '/includes/care.php';
require APP_ROOT . '/includes/ui.php';
require APP_ROOT . '/includes/layout.php';
require APP_ROOT . '/includes/admin.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('plantcare_sid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => (base_path() ?: '') . '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
