<?php
/**
 * index.php
 * Titik masuk utama aplikasi. Mengarahkan ke dashboard jika sudah login,
 * atau ke halaman login jika belum.
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'dashboard.php');
} else {
    header('Location: ' . BASE_URL . 'login.php');
}
exit;
