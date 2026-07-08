<?php
/**
 * pengembalian/index.php
 * Menampilkan daftar seluruh transaksi pengembalian kendaraan.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$daftarPengembalian = $pdo->query("
    SELECT pg.*, p.tanggal_sewa, p.tanggal_rencana_kembali, p.total_harga,
           k.nama_kendaraan, k.plat_nomor, pl.nama AS nama_pelanggan
    FROM pengembalian pg
    JOIN penyewaan p ON p.id_penyewaan = pg.id_penyewaan
    JOIN kendaraan k ON k.id_kendaraan = p.id_kendaraan
    JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
    ORDER BY pg.id_pengembalian DESC
")->fetchAll();

$pageTitle = 'Data Pengembalian';
$activeMenu = 'pengembalian';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
require __DIR__ . '/../includes/navbar.php';
?>

<div class="card">
  <div class="card-header d-flex align-items-center justify-content-between">
    <span><i class="bi bi-arrow-return-left me-1"></i> Daftar Pengembalian</span>
    <a href="tambah.php" class="btn btn-primary btn-sm">
      <i class="bi bi-plus-lg me-1"></i> Input Pengembalian
    </a>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table mb-0">
        <thead>
          <tr>
            <th>#</th>
            <th>Kendaraan</th>
            <th>Pelanggan</th>
            <th>Rencana Kembali</th>
            <th>Kembali Aktual</th>
            <th>Terlambat</th>
            <th>Denda</th>
            <th>Total Bayar</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$daftarPengembalian): ?>
            <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data pengembalian.</td></tr>
          <?php endif; ?>
          <?php foreach ($daftarPengembalian as $pg): ?>
            <tr>
              <td>#<?= $pg['id_pengembalian'] ?></td>
              <td class="fw-semibold"><?= clean($pg['nama_kendaraan']) ?><div class="text-muted small"><?= clean($pg['plat_nomor']) ?></div></td>
              <td><?= clean($pg['nama_pelanggan']) ?></td>
              <td><?= formatTanggal($pg['tanggal_rencana_kembali']) ?></td>
              <td><?= formatTanggal($pg['tanggal_kembali_aktual']) ?></td>
              <td>
                <?php if ($pg['keterlambatan_hari'] > 0): ?>
                  <span class="badge badge-status-disewa"><?= (int) $pg['keterlambatan_hari'] ?> hari</span>
                <?php else: ?>
                  <span class="badge badge-status-tersedia">Tepat waktu</span>
                <?php endif; ?>
              </td>
              <td><?= formatRupiah($pg['denda']) ?></td>
              <td class="fw-semibold"><?= formatRupiah($pg['total_bayar']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
