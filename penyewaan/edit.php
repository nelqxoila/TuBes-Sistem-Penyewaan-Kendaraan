<?php
/**
 * penyewaan/edit.php
 * Edit tanggal transaksi penyewaan yang masih berstatus "Berjalan".
 * Kendaraan & pelanggan tidak dapat diubah untuk menjaga konsistensi data.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('
    SELECT p.*, k.nama_kendaraan, k.plat_nomor, k.harga_sewa AS harga_sewa_kendaraan, pl.nama AS nama_pelanggan
    FROM penyewaan p
    JOIN kendaraan k ON k.id_kendaraan = p.id_kendaraan
    JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
    WHERE p.id_penyewaan = ?
');
$stmt->execute([$id]);
$penyewaan = $stmt->fetch();

if (!$penyewaan) {
    setFlash('danger', 'Data penyewaan tidak ditemukan.');
    header('Location: index.php');
    exit;
}

if ($penyewaan['status'] !== 'Berjalan') {
    setFlash('danger', 'Penyewaan yang sudah selesai tidak dapat diedit.');
    header('Location: index.php');
    exit;
}

$errors = [];
$old = [
    'tanggal_sewa' => $penyewaan['tanggal_sewa'],
    'tanggal_rencana_kembali' => $penyewaan['tanggal_rencana_kembali'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['tanggal_sewa'] = trim($_POST['tanggal_sewa'] ?? '');
    $old['tanggal_rencana_kembali'] = trim($_POST['tanggal_rencana_kembali'] ?? '');

    if (!$old['tanggal_sewa']) $errors[] = 'Tanggal sewa wajib diisi.';
    if (!$old['tanggal_rencana_kembali']) $errors[] = 'Tanggal rencana kembali wajib diisi.';

    if (!$errors && strtotime($old['tanggal_rencana_kembali']) <= strtotime($old['tanggal_sewa'])) {
        $errors[] = 'Tanggal rencana kembali harus setelah tanggal sewa.';
    }

    if (!$errors) {
        $jumlahHari = selisihHari($old['tanggal_sewa'], $old['tanggal_rencana_kembali']);
        $totalHarga = $jumlahHari * $penyewaan['harga_sewa'];

        $stmt = $pdo->prepare('
            UPDATE penyewaan
            SET tanggal_sewa = ?, tanggal_rencana_kembali = ?, total_harga = ?
            WHERE id_penyewaan = ?
        ');
        $stmt->execute([$old['tanggal_sewa'], $old['tanggal_rencana_kembali'], $totalHarga, $id]);

        setFlash('success', 'Data penyewaan berhasil diperbarui.');
        header('Location: index.php');
        exit;
    }
}

$pageTitle = 'Edit Penyewaan';
$activeMenu = 'penyewaan';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
require __DIR__ . '/../includes/navbar.php';
?>

<div class="card">
  <div class="card-header"><i class="bi bi-pencil-square me-1"></i> Edit Penyewaan #<?= $penyewaan['id_penyewaan'] ?></div>
  <div class="card-body">
    <?php if ($errors): ?>
      <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= clean($e) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>

    <div class="row g-3 mb-2">
      <div class="col-md-6">
        <label class="form-label">Kendaraan</label>
        <input type="text" class="form-control" value="<?= clean($penyewaan['nama_kendaraan'] . ' — ' . $penyewaan['plat_nomor']) ?>" disabled>
      </div>
      <div class="col-md-6">
        <label class="form-label">Pelanggan</label>
        <input type="text" class="form-control" value="<?= clean($penyewaan['nama_pelanggan']) ?>" disabled>
      </div>
    </div>

    <form method="POST" class="form-validated" novalidate>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Tanggal Sewa</label>
          <input type="date" name="tanggal_sewa" id="tanggal_sewa" class="form-control" required value="<?= clean($old['tanggal_sewa']) ?>">
          <div class="invalid-feedback">Tanggal sewa wajib diisi.</div>
        </div>
        <div class="col-md-6">
          <label class="form-label">Tanggal Rencana Kembali</label>
          <input type="date" name="tanggal_rencana_kembali" id="tanggal_rencana_kembali" class="form-control" required value="<?= clean($old['tanggal_rencana_kembali']) ?>">
          <div class="invalid-feedback">Tanggal rencana kembali wajib diisi.</div>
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
