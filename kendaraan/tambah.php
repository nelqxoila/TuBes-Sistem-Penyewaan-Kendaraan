<?php
/**
 * kendaraan/tambah.php
 * Form tambah data kendaraan baru, termasuk validasi & upload foto.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$errors = [];
$old = [
    'nama_kendaraan' => '',
    'jenis'          => '',
    'plat_nomor'     => '',
    'harga_sewa'     => '',
    'status'         => 'Tersedia',
    'keterangan'     => '',
];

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

    // Validasi server-side
    if ($old['nama_kendaraan'] === '') $errors[] = 'Nama kendaraan wajib diisi.';
    if ($old['jenis'] === '') $errors[] = 'Jenis kendaraan wajib diisi.';
    if ($old['plat_nomor'] === '') $errors[] = 'Plat nomor wajib diisi.';
    if ($old['harga_sewa'] === '' || !is_numeric($old['harga_sewa']) || $old['harga_sewa'] <= 0) {
        $errors[] = 'Harga sewa harus berupa angka lebih dari 0.';
    }
    if (!in_array($old['status'], ['Tersedia', 'Disewa'], true)) {
        $errors[] = 'Status tidak valid.';
    }

    // Cek duplikasi plat nomor
    if (!$errors) {
        $cek = $pdo->prepare('SELECT COUNT(*) FROM kendaraan WHERE plat_nomor = ?');
        $cek->execute([$old['plat_nomor']]);
        if ($cek->fetchColumn() > 0) {
            $errors[] = 'Plat nomor sudah terdaftar.';
        }
    }

    $fotoResult = ['success' => true, 'filename' => null];
    if (!$errors) {
        $fotoResult = uploadFotoKendaraan($_FILES['foto'] ?? []);
        if (!$fotoResult['success']) {
            $errors[] = $fotoResult['error'];
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare('
            INSERT INTO kendaraan (nama_kendaraan, jenis, plat_nomor, harga_sewa, foto, status, keterangan)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $old['nama_kendaraan'],
            $old['jenis'],
            $old['plat_nomor'],
            $old['harga_sewa'],
            $fotoResult['filename'],
            $old['status'],
            $old['keterangan'],
        ]);

        setFlash('success', 'Data kendaraan berhasil ditambahkan.');
        header('Location: index.php');
        exit;
    }
}

$pageTitle = 'Tambah Kendaraan';
$activeMenu = 'kendaraan';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
require __DIR__ . '/../includes/navbar.php';
?>

<div class="card">
  <div class="card-header"><i class="bi bi-plus-lg me-1"></i> Tambah Kendaraan</div>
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
          <input type="text" name="plat_nomor" id="plat_nomor" class="form-control text-uppercase" required value="<?= clean($old['plat_nomor']) ?>">
          <div class="invalid-feedback">Plat nomor wajib diisi.</div>
        </div>
        <div class="col-md-6">
          <label class="form-label">Harga Sewa / Hari (Rp)</label>
          <input type="number" name="harga_sewa" class="form-control" min="1000" required value="<?= clean((string) $old['harga_sewa']) ?>">
          <div class="invalid-feedback">Masukkan harga sewa yang valid.</div>
        </div>

        <div class="col-md-6">
          <label class="form-label">Status</label>

          <!-- Ditampilkan ke user -->
          <input
              type="text"
              class="form-control"
              value="Tersedia"
              readonly>

          <!-- Nilai yang dikirim ke database -->
          <input
              type="hidden"
              name="status"
              value="Tersedia">
        </div>
        <div class="col-md-6">
          <label class="form-label">Foto Kendaraan</label>
          <input type="file" name="foto" id="fotoInput" class="form-control" accept=".jpg,.jpeg,.png">
          <div class="form-text">Format JPG/JPEG/PNG, maksimal 2 MB.</div>
        </div>

        <div class="col-md-6">
          <img id="fotoPreview" src="#" class="foto-preview d-none mt-2" alt="Preview foto">
        </div>

        <div class="col-12">
          <label class="form-label">Keterangan</label>
          <textarea name="keterangan" class="form-control" rows="3"><?= clean($old['keterangan']) ?></textarea>
        </div>
      </div>

      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan</button>
        <a href="index.php" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>

<script>

document.getElementById("plat_nomor").addEventListener("input",function(){

    this.value=this.value.toUpperCase();

});

</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
