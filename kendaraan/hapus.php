<?php
/**
 * kendaraan/hapus.php
 * Menghapus data kendaraan beserta file fotonya.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('admin');

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM kendaraan WHERE id_kendaraan = ?');
$stmt->execute([$id]);
$kendaraan = $stmt->fetch();

if (!$kendaraan) {
    setFlash('danger', 'Data kendaraan tidak ditemukan.');
    header('Location: index.php');
    exit;
}

// Cek apakah kendaraan masih memiliki riwayat penyewaan (mencegah error foreign key)
$cek = $pdo->prepare('SELECT COUNT(*) FROM penyewaan WHERE id_kendaraan = ?');
$cek->execute([$id]);

if ($cek->fetchColumn() > 0) {
    setFlash('danger', 'Kendaraan tidak dapat dihapus karena memiliki riwayat penyewaan.');
    header('Location: index.php');
    exit;
}

$del = $pdo->prepare('DELETE FROM kendaraan WHERE id_kendaraan = ?');
$del->execute([$id]);

hapusFotoKendaraan($kendaraan['foto']);

setFlash('success', 'Data kendaraan berhasil dihapus.');
header('Location: index.php');
exit;
