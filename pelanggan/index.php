<?php
/**
 * pelanggan/index.php
 * Menampilkan daftar seluruh pelanggan.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$search = trim($_GET['q'] ?? '');

if ($search !== '') {
    $stmt = $pdo->prepare('SELECT * FROM pelanggan WHERE nama LIKE ? OR nomor_identitas LIKE ? OR nomor_telepon LIKE ? ORDER BY id_pelanggan DESC');
    $like = "%{$search}%";
    $stmt->execute([$like, $like, $like]);
} else {
    $stmt = $pdo->query('SELECT * FROM pelanggan ORDER BY id_pelanggan DESC');
}
$daftarPelanggan = $stmt->fetchAll();

$pageTitle = 'Data Pelanggan';
$activeMenu = 'pelanggan';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
require __DIR__ . '/../includes/navbar.php';
?>

<div class="card">
  <div class="card-header d-flex flex-wrap gap-2 align-items-center justify-content-between">
    <span><i class="bi bi-people-fill me-1"></i> Daftar Pelanggan</span>
    <div class="d-flex gap-2">
      <form class="d-flex" method="GET">
        <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari pelanggan..." value="<?= clean($search) ?>">
      </form>
      <a href="tambah.php" class="btn btn-primary btn-sm text-nowrap">
        <i class="bi bi-plus-lg me-1"></i> Tambah Pelanggan
      </a>
    </div>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table mb-0">
        <thead>
          <tr>
            <th>Nama</th>
            <th>No. Identitas</th>
            <th>No. Telepon</th>
            <th>Alamat</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$daftarPelanggan): ?>
            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data pelanggan.</td></tr>
          <?php endif; ?>
          <?php foreach ($daftarPelanggan as $p): ?>
            <tr>
              <td class="fw-semibold"><?= clean($p['nama']) ?></td>
              <td><?= clean($p['nomor_identitas']) ?></td>
              <td><?= clean($p['nomor_telepon']) ?></td>
              <td><?= clean($p['alamat']) ?></td>
              <td class="text-end">
                <a href="edit.php?id=<?= $p['id_pelanggan'] ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                  <i class="bi bi-pencil-square"></i>
                </a>
                <?php if (isAdmin()): ?>
                <a href="hapus.php?id=<?= $p['id_pelanggan'] ?>" class="btn btn-sm btn-outline-danger"
                   title="Hapus"
                   onclick="return confirm('Yakin ingin menghapus pelanggan &quot;<?= clean($p['nama']) ?>&quot;?');">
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
