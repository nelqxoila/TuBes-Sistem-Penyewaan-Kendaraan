<?php
/**
 * laporan/index.php
 * Laporan gabungan penyewaan & pengembalian dengan filter tanggal/bulan/tahun
 * serta fitur cetak (print-friendly).
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$filterType = $_GET['filter_type'] ?? 'semua';
$tanggal    = $_GET['tanggal'] ?? '';
$bulan      = $_GET['bulan'] ?? date('n');
$tahun      = $_GET['tahun'] ?? date('Y');

$sql = "
    SELECT p.id_penyewaan, k.nama_kendaraan, k.plat_nomor, pl.nama AS nama_pelanggan,
           p.tanggal_sewa, p.tanggal_rencana_kembali, p.total_harga, p.status,
           pg.tanggal_kembali_aktual, pg.keterlambatan_hari, pg.denda, pg.total_bayar
    FROM penyewaan p
    JOIN kendaraan k ON k.id_kendaraan = p.id_kendaraan
    JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
    LEFT JOIN pengembalian pg ON pg.id_penyewaan = p.id_penyewaan
    WHERE 1=1
";
$params = [];

if ($filterType === 'tanggal' && $tanggal) {
    $sql .= ' AND p.tanggal_sewa = ?';
    $params[] = $tanggal;
} elseif ($filterType === 'bulan' && $bulan && $tahun) {
    $sql .= ' AND MONTH(p.tanggal_sewa) = ? AND YEAR(p.tanggal_sewa) = ?';
    $params[] = $bulan;
    $params[] = $tahun;
} elseif ($filterType === 'tahun' && $tahun) {
    $sql .= ' AND YEAR(p.tanggal_sewa) = ?';
    $params[] = $tahun;
}

$sql .= ' ORDER BY p.id_penyewaan DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$laporan = $stmt->fetchAll();

$totalPendapatan = array_sum(array_column($laporan, 'total_bayar'));

$pageTitle = 'Laporan';
$activeMenu = 'laporan';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
require __DIR__ . '/../includes/navbar.php';

$namaBulan = ['', 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
?>

<div class="card mb-3 no-print">
  <div class="card-header"><i class="bi bi-funnel me-1"></i> Filter Laporan</div>
  <div class="card-body">
    <form method="GET" class="row g-3 align-items-end">
      <div class="col-md-3">
        <label class="form-label">Jenis Filter</label>
        <select name="filter_type" id="filterType" class="form-select" onchange="this.form.submit()">
          <option value="semua" <?= $filterType === 'semua' ? 'selected' : '' ?>>Semua Data</option>
          <option value="tanggal" <?= $filterType === 'tanggal' ? 'selected' : '' ?>>Per Tanggal</option>
          <option value="bulan" <?= $filterType === 'bulan' ? 'selected' : '' ?>>Per Bulan</option>
          <option value="tahun" <?= $filterType === 'tahun' ? 'selected' : '' ?>>Per Tahun</option>
        </select>
      </div>

      <?php if ($filterType === 'tanggal'): ?>
        <div class="col-md-3">
          <label class="form-label">Tanggal</label>
          <input type="date" name="tanggal" class="form-control" value="<?= clean($tanggal) ?>">
        </div>
      <?php endif; ?>

      <?php if ($filterType === 'bulan'): ?>
        <div class="col-md-3">
          <label class="form-label">Bulan</label>
          <select name="bulan" class="form-select">
            <?php for ($i = 1; $i <= 12; $i++): ?>
              <option value="<?= $i ?>" <?= (int) $bulan === $i ? 'selected' : '' ?>><?= $namaBulan[$i] ?></option>
            <?php endfor; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Tahun</label>
          <input type="number" name="tahun" class="form-control" value="<?= clean((string) $tahun) ?>">
        </div>
      <?php endif; ?>

      <?php if ($filterType === 'tahun'): ?>
        <div class="col-md-3">
          <label class="form-label">Tahun</label>
          <input type="number" name="tahun" class="form-control" value="<?= clean((string) $tahun) ?>">
        </div>
      <?php endif; ?>

      <div class="col-md-3">
        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i> Terapkan</button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header d-flex align-items-center justify-content-between">
    <span><i class="bi bi-bar-chart-fill me-1"></i> Laporan Penyewaan &amp; Pengembalian</span>
    <button class="btn btn-outline-primary btn-sm no-print" onclick="window.print()">
      <i class="bi bi-printer me-1"></i> Cetak
    </button>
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
            <th>Kembali Aktual</th>
            <th>Terlambat</th>
            <th>Denda</th>
            <th>Total</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$laporan): ?>
            <tr><td colspan="10" class="text-center text-muted py-4">Tidak ada data untuk filter ini.</td></tr>
          <?php endif; ?>
          <?php foreach ($laporan as $row): ?>
            <tr>
              <td>#<?= $row['id_penyewaan'] ?></td>
              <td class="fw-semibold"><?= clean($row['nama_kendaraan']) ?><div class="text-muted small"><?= clean($row['plat_nomor']) ?></div></td>
              <td><?= clean($row['nama_pelanggan']) ?></td>
              <td><?= formatTanggal($row['tanggal_sewa']) ?></td>
              <td><?= formatTanggal($row['tanggal_rencana_kembali']) ?></td>
              <td><?= $row['tanggal_kembali_aktual'] ? formatTanggal($row['tanggal_kembali_aktual']) : '-' ?></td>
              <td><?= $row['keterlambatan_hari'] !== null ? (int) $row['keterlambatan_hari'] . ' hari' : '-' ?></td>
              <td><?= $row['denda'] !== null ? formatRupiah($row['denda']) : '-' ?></td>
              <td class="fw-semibold"><?= formatRupiah($row['total_bayar'] ?? $row['total_harga']) ?></td>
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
        <?php if ($laporan): ?>
        <tfoot>
          <tr>
            <td colspan="8" class="text-end fw-bold">Total Pendapatan (Selesai):</td>
            <td colspan="2" class="fw-bold"><?= formatRupiah($totalPendapatan) ?></td>
          </tr>
        </tfoot>
        <?php endif; ?>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
