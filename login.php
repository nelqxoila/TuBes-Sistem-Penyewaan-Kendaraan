<?php
/**
 * login.php
 * Halaman login. Memverifikasi username & password menggunakan password_verify().
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Jika sudah login, langsung ke dashboard
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'dashboard.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $errors[] = 'Username dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $userRow = $stmt->fetch();

        if ($userRow && password_verify($password, $userRow['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']  = $userRow['id_user'];
            $_SESSION['username'] = $userRow['username'];
            $_SESSION['nama']     = $userRow['nama_lengkap'];
            $_SESSION['role']     = $userRow['role'];

            // Fitur cookie "Ingat Saya": aktif hanya jika checkbox dicentang
            if (!empty($_POST['ingat_saya'])) {
                createRememberMeToken($pdo, (int) $userRow['id_user']);
            }

            header('Location: ' . BASE_URL . 'dashboard.php');
            exit;
        } else {
            $errors[] = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login · Sistem Penyewaan Kendaraan</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>
  <div class="login-wrapper">
    <div class="login-card">
      <div class="login-side">
        <div class="brand-icon-lg"><i class="bi bi-car-front-fill"></i></div>
        <h2 class="fw-bold mb-0">RentalKu</h2>
        <p class="mb-0" style="color:#cfe3dc;">
          Kelola penyewaan kendaraan, pelanggan, dan pengembalian dalam satu sistem yang rapi dan efisien.
        </p>
        <hr style="border-color: rgba(255,255,255,0.2);">
        <ul class="list-unstyled small mb-0" style="color:#cfe3dc;">
          <li class="mb-2"><i class="bi bi-check2-circle me-2"></i>Manajemen data kendaraan & pelanggan</li>
          <li class="mb-2"><i class="bi bi-check2-circle me-2"></i>Perhitungan sewa & denda otomatis</li>
          <li><i class="bi bi-check2-circle me-2"></i>Laporan penyewaan &amp; pengembalian</li>
        </ul>
      </div>

      <div class="login-form-side">
        <h4 class="fw-bold mb-1">Masuk ke Akun Anda</h4>
        <p class="text-muted mb-4">Silakan masukkan username dan password Anda.</p>

        <?php if ($errors): ?>
          <div class="alert alert-danger">
            <?php foreach ($errors as $err): ?>
              <div><?= clean($err) ?></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="POST" class="form-validated" novalidate>
          <div class="mb-3">
            <label class="form-label">Username</label>
            <div class="input-group">
              <span class="input-group-text bg-white"><i class="bi bi-person"></i></span>
              <input type="text" name="username" class="form-control" placeholder="Masukkan username" required autofocus>
            </div>
            <div class="invalid-feedback">Username wajib diisi.</div>
          </div>

          <div class="mb-4">
            <label class="form-label">Password</label>
            <div class="input-group">
              <span class="input-group-text bg-white"><i class="bi bi-lock"></i></span>
              <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
            </div>
            <div class="invalid-feedback">Password wajib diisi.</div>
          </div>

          <div class="mb-4 form-check">
            <input type="checkbox" name="ingat_saya" value="1" class="form-check-input" id="ingatSaya">
            <label class="form-check-label" for="ingatSaya">Ingat saya di perangkat ini (30 hari)</label>
          </div>

          <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
          </button>
        </form>

        <hr class="my-4">
        <p class="text-muted small mb-1">
          Akun demo Admin: <code>admin</code> / <code>admin123</code>
        </p>
        <p class="text-muted small mb-0">
          Akun demo Petugas: <code>petugas</code> / <code>petugas123</code>
        </p>
      </div>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="<?= BASE_URL ?>assets/js/script.js"></script>
</body>
</html>
