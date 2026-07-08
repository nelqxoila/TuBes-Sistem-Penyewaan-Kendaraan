<?php
/**
 * config/database.php
 * Konfigurasi koneksi database & konstanta global aplikasi.
 * Ubah BASE_URL jika nama folder project berbeda dari default.
 */

// -----------------------------------------------------------------------
// BASE_URL dideteksi OTOMATIS berdasarkan lokasi folder project di server,
// sehingga TIDAK perlu diubah manual walaupun nama folder project berbeda
// (misalnya diletakkan di htdocs/sistem-penyewaan-kendaraan/,
// htdocs/tubes-web/, atau nama lain apa pun).
// -----------------------------------------------------------------------
$projectRoot  = str_replace('\\', '/', dirname(__DIR__));
$documentRoot = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/'));

if ($documentRoot !== '' && str_starts_with($projectRoot, $documentRoot)) {
    $relativePath = substr($projectRoot, strlen($documentRoot));
} else {
    // Fallback (mis. saat dijalankan via `php -S` tanpa DOCUMENT_ROOT yang cocok)
    $relativePath = '';
}

$trimmedPath = trim($relativePath, '/');
define('BASE_URL', $trimmedPath === '' ? '/' : '/' . $trimmedPath . '/');

// Kredensial database (sesuaikan dengan XAMPP di komputer Anda)
$DB_HOST = 'localhost';
$DB_NAME = 'db_penyewaan_kendaraan';
$DB_USER = 'root';
$DB_PASS = '';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Koneksi database gagal: ' . $e->getMessage());
}
