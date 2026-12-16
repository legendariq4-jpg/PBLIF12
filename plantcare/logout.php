<?php
require __DIR__ . '/includes/bootstrap.php';

if (is_post() && csrf_valid()) {
    logout_user();
    session_start();
    flash('ok', 'Kamu sudah keluar. Sampai jumpa lagi!');
}
redirect('login.php');
