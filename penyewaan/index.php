<?php
/**
 * penyewaan/index.php
 * Menampilkan daftar seluruh transaksi penyewaan.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$daftarPenyewaan = $pdo->query("
    SELECT p.*, k.nama_kendaraan, k.plat_nomor, pl.nama AS nama_pelanggan
    FROM penyewaan p
    JOIN kendaraan k ON k.id_kendaraan = p.id_kendaraan
    JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
    ORDER BY p.id_penyewaan DESC
")->fetchAll();

$pageTitle = 'Data Penyewaan';
$activeMenu = 'penyewaan';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
require __DIR__ . '/../includes/navbar.php';
?>

<div class="card">
  <div class="card-header d-flex align-items-center justify-content-between">
    <span><i class="bi bi-journal-check me-1"></i> Daftar Penyewaan</span>
    <a href="tambah.php" class="btn btn-primary btn-sm">
      <i class="bi bi-plus-lg me-1"></i> Tambah Penyewaan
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
            <th>Tgl. Sewa</th>
            <th>Rencana Kembali</th>
            <th>Total Harga</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$daftarPenyewaan): ?>
            <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data penyewaan.</td></tr>
          <?php endif; ?>
          <?php foreach ($daftarPenyewaan as $p): ?>
            <tr>
              <td>#<?= $p['id_penyewaan'] ?></td>
              <td class="fw-semibold"><?= clean($p['nama_kendaraan']) ?><div class="text-muted small"><?= clean($p['plat_nomor']) ?></div></td>
              <td><?= clean($p['nama_pelanggan']) ?></td>
              <td><?= formatTanggal($p['tanggal_sewa']) ?></td>
              <td><?= formatTanggal($p['tanggal_rencana_kembali']) ?></td>
              <td><?= formatRupiah($p['total_harga']) ?></td>
              <td>
                <?php if ($p['status'] === 'Berjalan'): ?>
                  <span class="badge badge-status-berjalan">Berjalan</span>
                <?php else: ?>
                  <span class="badge badge-status-selesai">Selesai</span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <?php if ($p['status'] === 'Berjalan'): ?>
                  <a href="edit.php?id=<?= $p['id_penyewaan'] ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                    <i class="bi bi-pencil-square"></i>
                  </a>
                  <?php if (isAdmin()): ?>
                  <a href="hapus.php?id=<?= $p['id_penyewaan'] ?>" class="btn btn-sm btn-outline-danger" title="Batalkan"
                     onclick="return confirm('Yakin ingin membatalkan penyewaan ini? Status kendaraan akan kembali tersedia.');">
                    <i class="bi bi-x-circle"></i>
                  </a>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="text-muted small">Selesai</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
