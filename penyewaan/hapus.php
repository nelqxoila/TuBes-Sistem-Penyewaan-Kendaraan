<?php
/**
 * penyewaan/hapus.php
 * Membatalkan transaksi penyewaan yang masih berstatus "Berjalan" dan
 * mengembalikan status kendaraan menjadi "Tersedia".
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('admin');

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM penyewaan WHERE id_penyewaan = ?');
$stmt->execute([$id]);
$penyewaan = $stmt->fetch();

if (!$penyewaan) {
    setFlash('danger', 'Data penyewaan tidak ditemukan.');
    header('Location: index.php');
    exit;
}

if ($penyewaan['status'] !== 'Berjalan') {
    setFlash('danger', 'Penyewaan yang sudah selesai tidak dapat dibatalkan.');
    header('Location: index.php');
    exit;
}

try {
    $pdo->beginTransaction();

    $del = $pdo->prepare('DELETE FROM penyewaan WHERE id_penyewaan = ?');
    $del->execute([$id]);

    $update = $pdo->prepare("UPDATE kendaraan SET status = 'Tersedia' WHERE id_kendaraan = ?");
    $update->execute([$penyewaan['id_kendaraan']]);

    $pdo->commit();
    setFlash('success', 'Transaksi penyewaan berhasil dibatalkan.');
} catch (Exception $e) {
    $pdo->rollBack();
    setFlash('danger', 'Terjadi kesalahan saat membatalkan transaksi.');
}

header('Location: index.php');
exit;
