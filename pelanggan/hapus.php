<?php
/**
 * pelanggan/hapus.php
 * Menghapus data pelanggan (jika belum memiliki riwayat penyewaan).
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('admin');

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM pelanggan WHERE id_pelanggan = ?');
$stmt->execute([$id]);
$pelanggan = $stmt->fetch();

if (!$pelanggan) {
    setFlash('danger', 'Data pelanggan tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$cek = $pdo->prepare('SELECT COUNT(*) FROM penyewaan WHERE id_pelanggan = ?');
$cek->execute([$id]);

if ($cek->fetchColumn() > 0) {
    setFlash('danger', 'Pelanggan tidak dapat dihapus karena memiliki riwayat penyewaan.');
    header('Location: index.php');
    exit;
}

$del = $pdo->prepare('DELETE FROM pelanggan WHERE id_pelanggan = ?');
$del->execute([$id]);

setFlash('success', 'Data pelanggan berhasil dihapus.');
header('Location: index.php');
exit;
