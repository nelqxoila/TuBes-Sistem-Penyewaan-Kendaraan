<?php
/**
 * user/hapus.php
 * Menghapus akun pengguna. Tidak dapat menghapus akun sendiri, dan tidak
 * dapat menghapus admin terakhir agar sistem tidak kehilangan akses admin.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('admin');

$id = (int) ($_GET['id'] ?? 0);

if ($id === (int) $_SESSION['user_id']) {
    setFlash('danger', 'Anda tidak dapat menghapus akun Anda sendiri.');
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE id_user = ?');
$stmt->execute([$id]);
$userData = $stmt->fetch();

if (!$userData) {
    setFlash('danger', 'Akun tidak ditemukan.');
    header('Location: index.php');
    exit;
}

if ($userData['role'] === 'admin') {
    $jumlahAdmin = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    if ($jumlahAdmin <= 1) {
        setFlash('danger', 'Tidak dapat menghapus admin karena ini adalah satu-satunya akun admin yang tersisa.');
        header('Location: index.php');
        exit;
    }
}

$del = $pdo->prepare('DELETE FROM users WHERE id_user = ?');
$del->execute([$id]);

setFlash('success', 'Akun berhasil dihapus.');
header('Location: index.php');
exit;
