<?php
/**
 * kendaraan/edit.php
 * Form edit data kendaraan, termasuk ganti/hapus foto.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM kendaraan WHERE id_kendaraan = ?');
$stmt->execute([$id]);
$kendaraan = $stmt->fetch();

if (!$kendaraan) {
    setFlash('danger', 'Data kendaraan tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$errors = [];
$old = $kendaraan;

if (postSizeExceeded()) {
    $errors[] = 'Ukuran file/foto yang diupload terlalu besar untuk server ini. Gunakan foto maksimal 2 MB.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$errors) {
    $old['nama_kendaraan'] = trim($_POST['nama_kendaraan'] ?? '');
    $old['jenis']          = trim($_POST['jenis'] ?? '');
    $old['plat_nomor']     = strtoupper(trim($_POST['plat_nomor'] ?? ''));
    $old['harga_sewa']     = trim($_POST['harga_sewa'] ?? '');
    $old['status']         = $_POST['status'] ?? 'Tersedia';
    $old['keterangan']     = trim($_POST['keterangan'] ?? '');
    $hapusFotoLama         = isset($_POST['hapus_foto']);

    if ($old['nama_kendaraan'] === '') $errors[] = 'Nama kendaraan wajib diisi.';
    if ($old['jenis'] === '') $errors[] = 'Jenis kendaraan wajib diisi.';
    if ($old['plat_nomor'] === '') $errors[] = 'Plat nomor wajib diisi.';
    if ($old['harga_sewa'] === '' || !is_numeric($old['harga_sewa']) || $old['harga_sewa'] <= 0) {
        $errors[] = 'Harga sewa harus berupa angka lebih dari 0.';
    }
    if (!in_array($old['status'], ['Tersedia', 'Disewa'], true)) {
        $errors[] = 'Status tidak valid.';
    }

    if (!$errors) {
        $cek = $pdo->prepare('SELECT COUNT(*) FROM kendaraan WHERE plat_nomor = ? AND id_kendaraan != ?');
        $cek->execute([$old['plat_nomor'], $id]);
        if ($cek->fetchColumn() > 0) {
            $errors[] = 'Plat nomor sudah digunakan kendaraan lain.';
        }
    }

    $fotoFinal = $kendaraan['foto'];

    if (!$errors && $hapusFotoLama) {
        hapusFotoKendaraan($kendaraan['foto']);
        $fotoFinal = null;
    }

    if (!$errors) {
        $fotoResult = uploadFotoKendaraan($_FILES['foto'] ?? [], $fotoFinal);
        if (!$fotoResult['success']) {
            $errors[] = $fotoResult['error'];
        } else {
            $fotoFinal = $fotoResult['filename'];
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare('
            UPDATE kendaraan
            SET nama_kendaraan = ?, jenis = ?, plat_nomor = ?, harga_sewa = ?, foto = ?, status = ?, keterangan = ?
            WHERE id_kendaraan = ?
        ');
        $stmt->execute([
            $old['nama_kendaraan'],
            $old['jenis'],
            $old['plat_nomor'],
            $old['harga_sewa'],
            $fotoFinal,
            $old['status'],
            $old['keterangan'],
            $id,
        ]);

        setFlash('success', 'Data kendaraan berhasil diperbarui.');
        header('Location: index.php');
        exit;
    }
}

$pageTitle = 'Edit Kendaraan';
$activeMenu = 'kendaraan';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
require __DIR__ . '/../includes/navbar.php';
?>

<div class="card">
  <div class="card-header"><i class="bi bi-pencil-square me-1"></i> Edit Kendaraan</div>
  <div class="card-body">
    <?php if ($errors): ?>
      <div class="alert alert-danger">
        <ul class="mb-0">
          <?php foreach ($errors as $err): ?><li><?= clean($err) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="form-validated" novalidate>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Nama Kendaraan</label>
          <input type="text" name="nama_kendaraan" class="form-control" required value="<?= clean($old['nama_kendaraan']) ?>">
          <div class="invalid-feedback">Nama kendaraan wajib diisi.</div>
        </div>
        <div class="col-md-6">
          <label class="form-label">Jenis</label>
          <select name="jenis" class="form-select" required>
            <option value="">-- Pilih Jenis --</option>
            <?php foreach (['Mobil', 'Motor', 'Bus', 'Truk'] as $j): ?>
              <option value="<?= $j ?>" <?= $old['jenis'] === $j ? 'selected' : '' ?>><?= $j ?></option>
            <?php endforeach; ?>
          </select>
          <div class="invalid-feedback">Jenis kendaraan wajib dipilih.</div>
        </div>

        <div class="col-md-6">
          <label class="form-label">Plat Nomor</label>
          <input type="text" name="plat_nomor" class="form-control text-uppercase" required value="<?= clean($old['plat_nomor']) ?>">
          <div class="invalid-feedback">Plat nomor wajib diisi.</div>
        </div>
        <div class="col-md-6">
          <label class="form-label">Harga Sewa / Hari (Rp)</label>
          <input type="number" name="harga_sewa" class="form-control" min="1000" required value="<?= clean((string) $old['harga_sewa']) ?>">
          <div class="invalid-feedback">Masukkan harga sewa yang valid.</div>
        </div>

        <div class="col-md-6">
          <label class="form-label">Status</label>
          <select name="status" class="form-select" required>
            <option value="Tersedia" <?= $old['status'] === 'Tersedia' ? 'selected' : '' ?>>Tersedia</option>
            <option value="Disewa" <?= $old['status'] === 'Disewa' ? 'selected' : '' ?>>Disewa</option>
          </select>
        </div>

        <div class="col-md-6">
          <label class="form-label">Ganti Foto (opsional)</label>
          <input type="file" name="foto" id="fotoInput" class="form-control" accept=".jpg,.jpeg,.png">
          <div class="form-text">Kosongkan jika tidak ingin mengganti foto. Maks. 2 MB.</div>
        </div>
        <div class="col-md-6">
          <label class="form-label d-block">Foto Saat Ini</label>
          <?php if ($kendaraan['foto']): ?>
            <img id="fotoPreview" src="<?= BASE_URL ?>uploads/kendaraan/<?= clean($kendaraan['foto']) ?>" class="foto-preview mb-2" alt="Foto kendaraan">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="hapus_foto" id="hapusFoto" value="1">
              <label class="form-check-label small" for="hapusFoto">Hapus foto ini</label>
            </div>
          <?php else: ?>
            <img id="fotoPreview" src="#" class="foto-preview d-none mb-2" alt="Preview foto">
            <p class="text-muted small mb-0">Belum ada foto.</p>
          <?php endif; ?>
        </div>

        <div class="col-12">
          <label class="form-label">Keterangan</label>
          <textarea name="keterangan" class="form-control" rows="3"><?= clean($old['keterangan'] ?? '') ?></textarea>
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
