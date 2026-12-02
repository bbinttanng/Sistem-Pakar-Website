<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

// Logout hanya lewat POST + token CSRF agar tidak bisa dipicu tautan dari situs lain.
if (!is_post()) {
    redirect('index.php');
}

cek_csrf();
logout_user();

session_start();
flash('success', 'Anda sudah keluar.');
redirect('login.php');
