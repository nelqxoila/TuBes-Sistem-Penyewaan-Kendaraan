<?php
/**
 * penyewaan/tambah.php
 * Form transaksi penyewaan baru. Hanya kendaraan berstatus "Tersedia" yang
 * dapat disewa. Total harga dihitung otomatis dan status kendaraan
 * otomatis berubah menjadi "Disewa" setelah transaksi berhasil.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$errors = [];
$old = [
    'id_kendaraan' => '',
    'id_pelanggan' => '',
    'tanggal_sewa' => date('Y-m-d'),
    'tanggal_rencana_kembali' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['id_kendaraan'] = (int) ($_POST['id_kendaraan'] ?? 0);
    $old['id_pelanggan'] = (int) ($_POST['id_pelanggan'] ?? 0);
    $old['tanggal_sewa'] = trim($_POST['tanggal_sewa'] ?? '');
    $old['tanggal_rencana_kembali'] = trim($_POST['tanggal_rencana_kembali'] ?? '');

    if (!$old['id_kendaraan']) $errors[] = 'Kendaraan wajib dipilih.';
    if (!$old['id_pelanggan']) $errors[] = 'Pelanggan wajib dipilih.';
    if (!$old['tanggal_sewa']) $errors[] = 'Tanggal sewa wajib diisi.';
    if (!$old['tanggal_rencana_kembali']) $errors[] = 'Tanggal rencana kembali wajib diisi.';

    if (!$errors && strtotime($old['tanggal_rencana_kembali']) <= strtotime($old['tanggal_sewa'])) {
        $errors[] = 'Tanggal rencana kembali harus setelah tanggal sewa.';
    }

    $kendaraan = null;
    if (!$errors) {
        $stmt = $pdo->prepare('SELECT * FROM kendaraan WHERE id_kendaraan = ?');
        $stmt->execute([$old['id_kendaraan']]);
        $kendaraan = $stmt->fetch();

        if (!$kendaraan) {
            $errors[] = 'Kendaraan tidak ditemukan.';
        } elseif ($kendaraan['status'] !== 'Tersedia') {
            $errors[] = 'Kendaraan tersebut sedang disewa dan tidak dapat dipesan.';
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM pelanggan WHERE id_pelanggan = ?');
        $stmt->execute([$old['id_pelanggan']]);
        if (!$stmt->fetchColumn()) {
            $errors[] = 'Pelanggan tidak ditemukan.';
        }
    }

    if (!$errors) {
        $jumlahHari = selisihHari($old['tanggal_sewa'], $old['tanggal_rencana_kembali']);
        $totalHarga = $jumlahHari * $kendaraan['harga_sewa'];

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('
                INSERT INTO penyewaan (id_kendaraan, id_pelanggan, id_user, tanggal_sewa, tanggal_rencana_kembali, harga_sewa, total_harga, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $old['id_kendaraan'],
                $old['id_pelanggan'],
                $_SESSION['user_id'],
                $old['tanggal_sewa'],
                $old['tanggal_rencana_kembali'],
                $kendaraan['harga_sewa'],
                $totalHarga,
                'Berjalan',
            ]);

            $update = $pdo->prepare("UPDATE kendaraan SET status = 'Disewa' WHERE id_kendaraan = ?");
            $update->execute([$old['id_kendaraan']]);

            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Terjadi kesalahan saat menyimpan transaksi.';
        }

        if (!$errors) {
            setFlash('success', 'Transaksi penyewaan berhasil dibuat.');
            header('Location: index.php');
            exit;
        }
    }
}

$daftarKendaraan = $pdo->query("SELECT * FROM kendaraan WHERE status = 'Tersedia' ORDER BY nama_kendaraan")->fetchAll();
$daftarPelanggan = $pdo->query('SELECT * FROM pelanggan ORDER BY nama')->fetchAll();

$pageTitle = 'Tambah Penyewaan';
$activeMenu = 'penyewaan';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
require __DIR__ . '/../includes/navbar.php';
?>

<div class="card">
  <div class="card-header"><i class="bi bi-plus-lg me-1"></i> Tambah Transaksi Penyewaan</div>
  <div class="card-body">
    <?php if ($errors): ?>
      <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= clean($e) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>

    <?php if (!$daftarKendaraan): ?>
      <div class="alert alert-warning mb-4">
        Semua kendaraan sedang disewa. Tidak ada kendaraan yang tersedia saat ini.
      </div>
    <?php endif; ?>

    <form method="POST" class="form-validated" novalidate>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Kendaraan (Tersedia)</label>
          <select name="id_kendaraan" id="id_kendaraan" class="form-select" required <?= !$daftarKendaraan ? 'disabled' : '' ?>>
            <option value="">-- Pilih Kendaraan --</option>
            <?php foreach ($daftarKendaraan as $k): ?>
              <option value="<?= $k['id_kendaraan'] ?>" data-harga="<?= $k['harga_sewa'] ?>"
                <?= (int) $old['id_kendaraan'] === (int) $k['id_kendaraan'] ? 'selected' : '' ?>>
                <?= clean($k['nama_kendaraan']) ?> — <?= clean($k['plat_nomor']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <div class="form-text">Harga sewa: <span id="hargaSewaInfo" class="fw-semibold">-</span></div>
          <div class="invalid-feedback">Kendaraan wajib dipilih.</div>
        </div>

        <div class="col-md-6">
          <label class="form-label">Pelanggan</label>
          <select name="id_pelanggan" id="id_pelanggan" class="form-select" required>
            <option value="">-- Pilih Pelanggan --</option>
            <?php foreach ($daftarPelanggan as $p): ?>
              <option value="<?= $p['id_pelanggan'] ?>" <?= (int) $old['id_pelanggan'] === (int) $p['id_pelanggan'] ? 'selected' : '' ?>>
                <?= clean($p['nama']) ?> — <?= clean($p['nomor_telepon']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <div class="invalid-feedback">Pelanggan wajib dipilih.</div>
        </div>

        <div class="col-md-6">
          <label class="form-label">Tanggal Sewa</label>
          <input type="date" name="tanggal_sewa" id="tanggal_sewa" class="form-control" required value="<?= clean($old['tanggal_sewa']) ?>">
          <div class="invalid-feedback">Tanggal sewa wajib diisi.</div>
        </div>
        <div class="col-md-6">
          <label class="form-label">Tanggal Rencana Kembali</label>
          <input type="date" name="tanggal_rencana_kembali" id="tanggal_rencana_kembali" class="form-control" required value="<?= clean($old['tanggal_rencana_kembali']) ?>">
          <div class="invalid-feedback">Tanggal rencana kembali wajib diisi.</div>
        </div>

        <div class="col-12">
          <div class="alert alert-secondary mb-0">
            <strong>Estimasi Total Harga:</strong> <span id="totalHargaInfo">-</span>
          </div>
        </div>
      </div>

      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary" <?= !$daftarKendaraan ? 'disabled' : '' ?>>
          <i class="bi bi-save me-1"></i> Simpan Transaksi
        </button>
        <a href="index.php" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
