<?php
/**
 * pelanggan/edit.php
 * Form edit data pelanggan.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM pelanggan WHERE id_pelanggan = ?');
$stmt->execute([$id]);
$pelanggan = $stmt->fetch();

if (!$pelanggan) {
    setFlash('danger', 'Data pelanggan tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$errors = [];
$old = $pelanggan;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['nama']            = trim($_POST['nama'] ?? '');
    $old['nomor_identitas'] = trim($_POST['nomor_identitas'] ?? '');
    $old['nomor_telepon']   = trim($_POST['nomor_telepon'] ?? '');
    $old['alamat']          = trim($_POST['alamat'] ?? '');

    if ($old['nama'] === '') $errors[] = 'Nama wajib diisi.';
    if ($old['nomor_identitas'] === '' || !ctype_digit($old['nomor_identitas']) || strlen($old['nomor_identitas']) < 10) {
        $errors[] = 'Nomor identitas (KTP) wajib diisi dan berupa angka minimal 10 digit.';
    }
    if ($old['nomor_telepon'] === '' || !preg_match('/^[0-9+]{9,15}$/', $old['nomor_telepon'])) {
        $errors[] = 'Nomor telepon tidak valid.';
    }
    if ($old['alamat'] === '') $errors[] = 'Alamat wajib diisi.';

    if (!$errors) {
        $cek = $pdo->prepare('SELECT COUNT(*) FROM pelanggan WHERE nomor_identitas = ? AND id_pelanggan != ?');
        $cek->execute([$old['nomor_identitas'], $id]);
        if ($cek->fetchColumn() > 0) {
            $errors[] = 'Nomor identitas sudah digunakan pelanggan lain.';
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare('UPDATE pelanggan SET nama = ?, nomor_identitas = ?, nomor_telepon = ?, alamat = ? WHERE id_pelanggan = ?');
        $stmt->execute([$old['nama'], $old['nomor_identitas'], $old['nomor_telepon'], $old['alamat'], $id]);

        setFlash('success', 'Data pelanggan berhasil diperbarui.');
        header('Location: index.php');
        exit;
    }
}

$pageTitle = 'Edit Pelanggan';
$activeMenu = 'pelanggan';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
require __DIR__ . '/../includes/navbar.php';
?>

<div class="card">
  <div class="card-header"><i class="bi bi-pencil-square me-1"></i> Edit Pelanggan</div>
  <div class="card-body">
    <?php if ($errors): ?>
      <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= clean($e) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>

    <form method="POST" class="form-validated" novalidate>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Nama Lengkap</label>
          <input type="text" name="nama" class="form-control" required value="<?= clean($old['nama']) ?>">
          <div class="invalid-feedback">Nama wajib diisi.</div>
        </div>
        <div class="col-md-6">
          <label class="form-label">Nomor Identitas (KTP)</label>
          <input type="text" name="nomor_identitas" class="form-control" required pattern="[0-9]{10,20}" value="<?= clean($old['nomor_identitas']) ?>">
          <div class="invalid-feedback">Nomor identitas wajib diisi (angka, min. 10 digit).</div>
        </div>
        <div class="col-md-6">
          <label class="form-label">Nomor Telepon</label>
          <input type="text" name="nomor_telepon" class="form-control" required pattern="[0-9+]{9,15}" value="<?= clean($old['nomor_telepon']) ?>">
          <div class="invalid-feedback">Nomor telepon tidak valid.</div>
        </div>
        <div class="col-md-6">
          <label class="form-label">Alamat</label>
          <input type="text" name="alamat" class="form-control" required value="<?= clean($old['alamat']) ?>">
          <div class="invalid-feedback">Alamat wajib diisi.</div>
        </div>
      </div>

      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Perbarui</button>
        <a href="index.php" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
