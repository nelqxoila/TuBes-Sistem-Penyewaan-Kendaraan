<?php
/**
 * user/edit.php
 * Form edit akun (nama, username, role, opsional ganti password).
 * Melindungi sistem agar tidak kehabisan akun admin terakhir.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('admin');

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM users WHERE id_user = ?');
$stmt->execute([$id]);
$userData = $stmt->fetch();

if (!$userData) {
    setFlash('danger', 'Akun tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$errors = [];
$old = [
    'username'     => $userData['username'],
    'nama_lengkap' => $userData['nama_lengkap'],
    'role'         => $userData['role'],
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
    if ($password !== '' && strlen($password) < 6) {
        $errors[] = 'Password baru minimal 6 karakter.';
    } elseif ($password !== '' && $password !== $konfirmasiPassword) {
        $errors[] = 'Konfirmasi password tidak cocok.';
    }

    if (!$errors) {
        $cek = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ? AND id_user != ?');
        $cek->execute([$old['username'], $id]);
        if ($cek->fetchColumn() > 0) {
            $errors[] = 'Username sudah digunakan akun lain.';
        }
    }

    // Cegah menurunkan/menghapus role admin jika ini adalah admin terakhir
    if (!$errors && $userData['role'] === 'admin' && $old['role'] !== 'admin') {
        $jumlahAdmin = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
        if ($jumlahAdmin <= 1) {
            $errors[] = 'Tidak dapat mengubah role akun ini karena merupakan satu-satunya admin yang tersisa.';
        }
    }

    if (!$errors) {
        if ($password !== '') {
            $stmt = $pdo->prepare('UPDATE users SET username = ?, nama_lengkap = ?, role = ?, password = ? WHERE id_user = ?');
            $stmt->execute([$old['username'], $old['nama_lengkap'], $old['role'], password_hash($password, PASSWORD_BCRYPT), $id]);
        } else {
            $stmt = $pdo->prepare('UPDATE users SET username = ?, nama_lengkap = ?, role = ? WHERE id_user = ?');
            $stmt->execute([$old['username'], $old['nama_lengkap'], $old['role'], $id]);
        }

        // Jika admin sedang mengedit akunnya sendiri, sinkronkan session
        if ($id === (int) $_SESSION['user_id']) {
            $_SESSION['username'] = $old['username'];
            $_SESSION['nama']     = $old['nama_lengkap'];
            $_SESSION['role']     = $old['role'];
        }

        setFlash('success', 'Akun berhasil diperbarui.');
        header('Location: index.php');
        exit;
    }
}

$pageTitle = 'Edit Akun';
$activeMenu = 'user';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
require __DIR__ . '/../includes/navbar.php';
?>

<div class="card">
  <div class="card-header"><i class="bi bi-pencil-square me-1"></i> Edit Akun</div>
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
          <label class="form-label">Password Baru (opsional)</label>
          <input type="password" name="password" class="form-control" minlength="6">
          <div class="form-text">Kosongkan jika tidak ingin mengganti password.</div>
        </div>
        <div class="col-md-6">
          <label class="form-label">Konfirmasi Password Baru</label>
          <input type="password" name="konfirmasi_password" class="form-control" minlength="6">
        </div>

        <div class="col-md-6">
          <label class="form-label">Role</label>
          <select name="role" class="form-select" required>
            <option value="petugas" <?= $old['role'] === 'petugas' ? 'selected' : '' ?>>Petugas</option>
            <option value="admin" <?= $old['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
          </select>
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
