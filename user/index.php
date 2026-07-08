<?php
/**
 * user/index.php
 * Menampilkan daftar seluruh akun pengguna (Admin & Petugas).
 * Halaman ini dan seluruh modul user/ hanya dapat diakses oleh role admin.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('admin');

$daftarUser = $pdo->query('SELECT * FROM users ORDER BY id_user ASC')->fetchAll();

$pageTitle = 'Manajemen Akun';
$activeMenu = 'user';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
require __DIR__ . '/../includes/navbar.php';
?>

<div class="card">
  <div class="card-header d-flex align-items-center justify-content-between">
    <span><i class="bi bi-person-gear me-1"></i> Manajemen Akun (Admin &amp; Petugas)</span>
    <a href="tambah.php" class="btn btn-primary btn-sm">
      <i class="bi bi-plus-lg me-1"></i> Tambah Akun
    </a>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table mb-0">
        <thead>
          <tr>
            <th>Username</th>
            <th>Nama Lengkap</th>
            <th>Role</th>
            <th>Dibuat</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$daftarUser): ?>
            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data akun.</td></tr>
          <?php endif; ?>
          <?php foreach ($daftarUser as $u): ?>
            <tr>
              <td class="fw-semibold"><?= clean($u['username']) ?></td>
              <td><?= clean($u['nama_lengkap']) ?></td>
              <td>
                <?php if ($u['role'] === 'admin'): ?>
                  <span class="badge badge-status-berjalan">Admin</span>
                <?php else: ?>
                  <span class="badge badge-status-tersedia">Petugas</span>
                <?php endif; ?>
              </td>
              <td><?= formatTanggal($u['created_at']) ?></td>
              <td class="text-end">
                <a href="edit.php?id=<?= $u['id_user'] ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                  <i class="bi bi-pencil-square"></i>
                </a>
                <?php if ((int) $u['id_user'] !== (int) $_SESSION['user_id']): ?>
                <a href="hapus.php?id=<?= $u['id_user'] ?>" class="btn btn-sm btn-outline-danger"
                   title="Hapus"
                   onclick="return confirm('Yakin ingin menghapus akun &quot;<?= clean($u['username']) ?>&quot;?');">
                  <i class="bi bi-trash3"></i>
                </a>
                <?php else: ?>
                  <span class="badge bg-light text-muted border">Akun Anda</span>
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
