<?php
/**
 * kendaraan/index.php
 * Menampilkan daftar seluruh kendaraan beserta status ketersediaannya.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$search = trim($_GET['q'] ?? '');

if ($search !== '') {
    $stmt = $pdo->prepare("SELECT * FROM kendaraan WHERE nama_kendaraan LIKE ? OR plat_nomor LIKE ? OR jenis LIKE ? ORDER BY id_kendaraan DESC");
    $like = "%{$search}%";
    $stmt->execute([$like, $like, $like]);
} else {
    $stmt = $pdo->query('SELECT * FROM kendaraan ORDER BY id_kendaraan DESC');
}
$daftarKendaraan = $stmt->fetchAll();

$pageTitle = 'Data Kendaraan';
$activeMenu = 'kendaraan';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
require __DIR__ . '/../includes/navbar.php';
?>

<div class="card">
  <div class="card-header d-flex flex-wrap gap-2 align-items-center justify-content-between">
    <span><i class="bi bi-car-front me-1"></i> Daftar Kendaraan</span>
    <div class="d-flex gap-2">
      <form class="d-flex gap-2" method="GET">
          <input type="text"
                name="q"
                class="form-control form-control-sm"
                placeholder="Cari kendaraan..."
                value="<?= clean($search) ?>">

          <button class="btn btn-secondary btn-sm">
              <i class="bi bi-search"></i>
          </button>

          <?php if($search != ''): ?>
              <a href="index.php" class="btn btn-outline-secondary btn-sm">
                  Reset
              </a>
          <?php endif; ?>
      </form>
      <a href="tambah.php" class="btn btn-primary btn-sm text-nowrap">
        <i class="bi bi-plus-lg me-1"></i> Tambah Kendaraan
      </a>
    </div>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table mb-0">
        <thead>
          <tr>
            <th>Foto</th>
            <th>Nama Kendaraan</th>
            <th>Jenis</th>
            <th>Plat Nomor</th>
            <th>Harga Sewa / Hari</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$daftarKendaraan): ?>
            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data kendaraan.</td></tr>
          <?php endif; ?>
          <?php foreach ($daftarKendaraan as $k): ?>
            <tr>
              <td>
                <?php if ($k['foto']): ?>
                  <img src="<?= BASE_URL ?>uploads/kendaraan/<?= clean($k['foto']) ?>" class="table-thumb" alt="Foto kendaraan">
                <?php else: ?>
                  <div class="table-thumb d-flex align-items-center justify-content-center bg-light text-muted">
                    <i class="bi bi-image"></i>
                  </div>
                <?php endif; ?>
              </td>
              <td class="fw-semibold"><?= clean($k['nama_kendaraan']) ?></td>
              <td><?= clean($k['jenis']) ?></td>
              <td><?= clean($k['plat_nomor']) ?></td>
              <td><?= formatRupiah($k['harga_sewa']) ?></td>
              <td>
                <?php if ($k['status'] === 'Tersedia'): ?>
                  <span class="badge badge-status-tersedia">Tersedia</span>
                <?php else: ?>
                  <span class="badge badge-status-disewa">Disewa</span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <a href="edit.php?id=<?= $k['id_kendaraan'] ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                  <i class="bi bi-pencil-square"></i>
                </a>
                <?php if (isAdmin()): ?>
                <a href="hapus.php?id=<?= $k['id_kendaraan'] ?>" class="btn btn-sm btn-outline-danger"
                   title="Hapus"
                   onclick="return confirm('Yakin ingin menghapus kendaraan &quot;<?= clean($k['nama_kendaraan']) ?>&quot;?');">
                  <i class="bi bi-trash3"></i>
                </a>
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
