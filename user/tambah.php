<?php
/**
 * user/tambah.php
 * Form tambah akun baru (Admin atau Petugas). Hanya diakses oleh admin.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('admin');

$errors = [];
$old = [
    'username'     => '',
    'nama_lengkap' => '',
    'role'         => 'petugas',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['username']     = trim($_POST['username'] ?? '');
    $old['nama_lengkap'] = trim($_POST['nama_lengkap'] ?? '');
    $old['role']         = $_POST['role'] ?? 'petugas';
    $password            = $_POST['password'] ?? '';
    $konfirmasiPassword  = $_POST['konfirmasi_password'] ?? '';

    if ($old['username'] === '' || !preg_match('/^[a-zA-Z0-9_.]{3,50}$/', $old['username'])) {
        $errors[] = 'Username wajib diisi (huruf, angka, underscore, minimal 3 karakter).';
    }
    if ($old['nama_lengkap'] === '') $errors[] = 'Nama lengkap wajib diisi.';
    if (!in_array($old['role'], ['admin', 'petugas'], true)) {
        $errors[] = 'Role tidak valid.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password wajib diisi, minimal 6 karakter.';
    } elseif ($password !== $konfirmasiPassword) {
        $errors[] = 'Konfirmasi password tidak cocok.';
    }

    if (!$errors) {
        $cek = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
        $cek->execute([$old['username']]);
        if ($cek->fetchColumn() > 0) {
            $errors[] = 'Username sudah digunakan.';
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO users (username, password, nama_lengkap, role) VALUES (?, ?, ?, ?)');
        $stmt->execute([
            $old['username'],
            password_hash($password, PASSWORD_BCRYPT),
            $old['nama_lengkap'],
            $old['role'],
        ]);

        setFlash('success', 'Akun berhasil ditambahkan.');
        header('Location: index.php');
        exit;
    }
}

$pageTitle = 'Tambah Akun';
$activeMenu = 'user';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
require __DIR__ . '/../includes/navbar.php';
?>

<div class="card">
  <div class="card-header"><i class="bi bi-plus-lg me-1"></i> Tambah Akun</div>
  <div class="card-body">
    <?php if ($errors): ?>
      <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= clean($e) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>

    <form method="POST" class="form-validated" novalidate>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Nama Lengkap</label>
          <input type="text" name="nama_lengkap" class="form-control" required value="<?= clean($old['nama_lengkap']) ?>">
          <div class="invalid-feedback">Nama lengkap wajib diisi.</div>
        </div>
        <div class="col-md-6">
          <label class="form-label">Username</label>
          <input type="text" name="username" class="form-control" required minlength="3" pattern="[a-zA-Z0-9_.]{3,50}" value="<?= clean($old['username']) ?>">
          <div class="invalid-feedback">Username wajib diisi (min. 3 karakter, tanpa spasi).</div>
        </div>

        <div class="col-md-6">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required minlength="6">
          <div class="form-text">Minimal 6 karakter.</div>
        </div>
        <div class="col-md-6">
          <label class="form-label">Konfirmasi Password</label>
          <input type="password" name="konfirmasi_password" class="form-control" required minlength="6">
        </div>

        <div class="col-md-6">
          <label class="form-label">Role</label>
          <select name="role" class="form-select" required>
            <option value="petugas" <?= $old['role'] === 'petugas' ? 'selected' : '' ?>>Petugas</option>
            <option value="admin" <?= $old['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
          </select>
          <div class="form-text">
            <strong>Admin</strong>: akses penuh + kelola akun. <strong>Petugas</strong>: akses operasional
            (kendaraan, pelanggan, penyewaan, pengembalian, laporan) tanpa hak hapus data &amp; tanpa akses kelola akun.
          </div>
        </div>
      </div>

      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan</button>
        <a href="index.php" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
