<?php
/**
 * dashboard.php
 * Halaman utama setelah login. Menampilkan ringkasan statistik sistem.
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

// Ambil statistik dari database
$jumlahKendaraan   = $pdo->query('SELECT COUNT(*) FROM kendaraan')->fetchColumn();
$kendaraanTersedia = $pdo->query("SELECT COUNT(*) FROM kendaraan WHERE status = 'Tersedia'")->fetchColumn();
$kendaraanDisewa   = $pdo->query("SELECT COUNT(*) FROM kendaraan WHERE status = 'Disewa'")->fetchColumn();
$jumlahPelanggan   = $pdo->query('SELECT COUNT(*) FROM pelanggan')->fetchColumn();
$penyewaanAktif    = $pdo->query("SELECT COUNT(*) FROM penyewaan WHERE status = 'Berjalan'")->fetchColumn();
$jumlahPengembalian = $pdo->query('SELECT COUNT(*) FROM pengembalian')->fetchColumn();
$pendapatan        = $pdo->query('SELECT COALESCE(SUM(total_bayar), 0) FROM pengembalian')->fetchColumn();

// 5 penyewaan terbaru untuk ditampilkan di tabel ringkas
$penyewaanTerbaru = $pdo->query("
    SELECT p.id_penyewaan, k.nama_kendaraan, pl.nama AS nama_pelanggan,
           p.tanggal_sewa, p.tanggal_rencana_kembali, p.total_harga, p.status
    FROM penyewaan p
    JOIN kendaraan k ON k.id_kendaraan = p.id_kendaraan
    JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
    ORDER BY p.id_penyewaan DESC
    LIMIT 5
")->fetchAll();

$pageTitle = 'Dashboard';
$activeMenu = 'dashboard';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php';
require __DIR__ . '/includes/navbar.php';
?>

<div class="row g-3 mb-1">
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon bg-tone-1"><i class="bi bi-car-front-fill"></i></div>
      <div>
        <div class="stat-value"><?= (int) $jumlahKendaraan ?></div>
        <div class="stat-label">Jumlah Kendaraan</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon bg-tone-2"><i class="bi bi-people-fill"></i></div>
      <div>
        <div class="stat-value"><?= (int) $jumlahPelanggan ?></div>
        <div class="stat-label">Jumlah Pelanggan</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon bg-tone-3"><i class="bi bi-journal-check"></i></div>
      <div>
        <div class="stat-value"><?= (int) $penyewaanAktif ?></div>
        <div class="stat-label">Penyewaan Aktif</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon bg-tone-4"><i class="bi bi-arrow-return-left"></i></div>
      <div>
        <div class="stat-value"><?= (int) $jumlahPengembalian ?></div>
        <div class="stat-label">Jumlah Pengembalian</div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mt-1 mb-4">
  <div class="col-6 col-lg-4">
    <div class="stat-card">
      <div class="stat-icon bg-tone-5"><i class="bi bi-cash-stack"></i></div>
      <div>
        <div class="stat-value"><?= formatRupiah($pendapatan) ?></div>
        <div class="stat-label">Total Pendapatan</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-4">
    <div class="stat-card">
      <div class="stat-icon bg-tone-6"><i class="bi bi-check-circle-fill"></i></div>
      <div>
        <div class="stat-value"><?= (int) $kendaraanTersedia ?></div>
        <div class="stat-label">Kendaraan Tersedia</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-4">
    <div class="stat-card">
      <div class="stat-icon bg-tone-7"><i class="bi bi-slash-circle"></i></div>
      <div>
        <div class="stat-value"><?= (int) $kendaraanDisewa ?></div>
        <div class="stat-label">Kendaraan Disewa</div>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header d-flex align-items-center justify-content-between">
    <span><i class="bi bi-clock-history me-1"></i> Penyewaan Terbaru</span>
    <a href="<?= BASE_URL ?>penyewaan/index.php" class="small">Lihat semua <i class="bi bi-arrow-right"></i></a>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table mb-0">
        <thead>
          <tr>
            <th>#</th>
            <th>Kendaraan</th>
            <th>Pelanggan</th>
            <th>Tanggal Sewa</th>
            <th>Rencana Kembali</th>
            <th>Total</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$penyewaanTerbaru): ?>
            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data penyewaan.</td></tr>
          <?php endif; ?>
          <?php foreach ($penyewaanTerbaru as $i => $row): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td class="fw-semibold"><?= clean($row['nama_kendaraan']) ?></td>
              <td><?= clean($row['nama_pelanggan']) ?></td>
              <td><?= formatTanggal($row['tanggal_sewa']) ?></td>
              <td><?= formatTanggal($row['tanggal_rencana_kembali']) ?></td>
              <td><?= formatRupiah($row['total_harga']) ?></td>
              <td>
                <?php if ($row['status'] === 'Berjalan'): ?>
                  <span class="badge badge-status-berjalan">Berjalan</span>
                <?php else: ?>
                  <span class="badge badge-status-selesai">Selesai</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
