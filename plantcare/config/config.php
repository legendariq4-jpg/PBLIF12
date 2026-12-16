<?php
/**
 * Konfigurasi PlantCare.
 * Default sudah cocok dengan MySQL bawaan Laragon (user root, tanpa password).
 */

define('DB_HOST', getenv('PLANTCARE_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', (int) (getenv('PLANTCARE_DB_PORT') ?: 3306));
define('DB_NAME', getenv('PLANTCARE_DB_NAME') ?: 'plantcare');
define('DB_USER', getenv('PLANTCARE_DB_USER') ?: 'root');
define('DB_PASS', getenv('PLANTCARE_DB_PASS') ?: '');

define('APP_NAME', 'PlantCare');
define('APP_VERSION', '1.0.0');
define('APP_TIMEZONE', 'Asia/Jakarta');

// Ubah ke false saat dipresentasikan/di-deploy agar pesan error tidak tampil.
define('APP_DEBUG', true);

// Batas ukuran unggahan foto (byte).
define('UPLOAD_MAX_BYTES', 3 * 1024 * 1024);
