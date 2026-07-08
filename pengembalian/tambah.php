<?php
/**
 * pengembalian/tambah.php
 * Input pengembalian kendaraan. Denda dihitung otomatis (Rp100.000/hari
 * keterlambatan). Status penyewaan menjadi "Selesai" dan status kendaraan
 * kembali menjadi "Tersedia".
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

const DENDA_PER_HARI = 100000;

$errors = [];
$old = [
    'id_penyewaan' => '',
    'tanggal_kembali_aktual' => date('Y-m-d'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['id_penyewaan'] = (int) ($_POST['id_penyewaan'] ?? 0);
    $old['tanggal_kembali_aktual'] = trim($_POST['tanggal_kembali_aktual'] ?? '');

    if (!$old['id_penyewaan']) $errors[] = 'Transaksi penyewaan wajib dipilih.';
    if (!$old['tanggal_kembali_aktual']) $errors[] = 'Tanggal kembali aktual wajib diisi.';

    $penyewaan = null;
    if (!$errors) {
        $stmt = $pdo->prepare("SELECT * FROM penyewaan WHERE id_penyewaan = ? AND status = 'Berjalan'");
        $stmt->execute([$old['id_penyewaan']]);
        $penyewaan = $stmt->fetch();

        if (!$penyewaan) {
            $errors[] = 'Transaksi penyewaan tidak ditemukan atau sudah selesai.';
        } elseif (strtotime($old['tanggal_kembali_aktual']) < strtotime($penyewaan['tanggal_sewa'])) {
            $errors[] = 'Tanggal kembali tidak boleh sebelum tanggal sewa.';
        }
    }

    if (!$errors) {
        $rencana = new DateTime($penyewaan['tanggal_rencana_kembali']);
        $aktual  = new DateTime($old['tanggal_kembali_aktual']);
        $selisih = (int) $rencana->diff($aktual)->format('%r%a'); // bisa negatif jika lebih cepat
        $keterlambatanHari = max(0, $selisih);
        $denda = $keterlambatanHari * DENDA_PER_HARI;
        $totalBayar = $penyewaan['total_harga'] + $denda;

        $lamaSewaHari = selisihHari($penyewaan['tanggal_sewa'], $old['tanggal_kembali_aktual']);

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('
                INSERT INTO pengembalian (id_penyewaan, tanggal_kembali_aktual, lama_hari, keterlambatan_hari, denda, total_bayar)
                VALUES (?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $old['id_penyewaan'],
                $old['tanggal_kembali_aktual'],
                $lamaSewaHari,
                $keterlambatanHari,
                $denda,
                $totalBayar,
            ]);

            $updatePenyewaan = $pdo->prepare("UPDATE penyewaan SET status = 'Selesai' WHERE id_penyewaan = ?");
            $updatePenyewaan->execute([$old['id_penyewaan']]);

            $updateKendaraan = $pdo->prepare("UPDATE kendaraan SET status = 'Tersedia' WHERE id_kendaraan = ?");
            $updateKendaraan->execute([$penyewaan['id_kendaraan']]);

            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Terjadi kesalahan saat menyimpan data pengembalian.';
        }

        if (!$errors) {
            setFlash('success', 'Data pengembalian berhasil disimpan.');
            header('Location: index.php');
            exit;
        }
    }
}

$daftarPenyewaanBerjalan = $pdo->query("
    SELECT p.*, k.nama_kendaraan, k.plat_nomor, pl.nama AS nama_pelanggan
    FROM penyewaan p
    JOIN kendaraan k ON k.id_kendaraan = p.id_kendaraan
    JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
    WHERE p.status = 'Berjalan'
    ORDER BY p.id_penyewaan DESC
")->fetchAll();

$pageTitle = 'Input Pengembalian';
$activeMenu = 'pengembalian';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
require __DIR__ . '/../includes/navbar.php';
?>

<div class="card">
  <div class="card-header"><i class="bi bi-plus-lg me-1"></i> Input Pengembalian Kendaraan</div>
  <div class="card-body">
    <?php if ($errors): ?>
      <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= clean($e) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>

    <?php if (!$daftarPenyewaanBerjalan): ?>
      <div class="alert alert-warning mb-4">
        Tidak ada transaksi penyewaan yang sedang berjalan saat ini.
      </div>
    <?php endif; ?>

    <form method="POST" class="form-validated" novalidate>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Transaksi Penyewaan</label>
          <select name="id_penyewaan" id="id_penyewaan" class="form-select" required <?= !$daftarPenyewaanBerjalan ? 'disabled' : '' ?>>
            <option value="">-- Pilih Transaksi --</option>
            <?php foreach ($daftarPenyewaanBerjalan as $p): ?>
              <option value="<?= $p['id_penyewaan'] ?>"
                data-rencana="<?= $p['tanggal_rencana_kembali'] ?>"
                data-total="<?= $p['total_harga'] ?>"
                <?= (int) $old['id_penyewaan'] === (int) $p['id_penyewaan'] ? 'selected' : '' ?>>
                #<?= $p['id_penyewaan'] ?> — <?= clean($p['nama_kendaraan']) ?> (<?= clean($p['plat_nomor']) ?>) — <?= clean($p['nama_pelanggan']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <div class="invalid-feedback">Transaksi penyewaan wajib dipilih.</div>
        </div>

        <div class="col-md-6">
          <label class="form-label">Tanggal Kembali Aktual</label>
          <input type="date" name="tanggal_kembali_aktual" id="tanggal_kembali_aktual" class="form-control" required value="<?= clean($old['tanggal_kembali_aktual']) ?>">
          <div class="invalid-feedback">Tanggal kembali aktual wajib diisi.</div>
        </div>

        <div class="col-12">
          <div class="alert alert-secondary mb-0">
            <div class="row">
              <div class="col-md-4"><strong>Keterlambatan:</strong> <span id="infoKeterlambatan">-</span></div>
              <div class="col-md-4"><strong>Denda:</strong> <span id="infoDenda">-</span></div>
              <div class="col-md-4"><strong>Total Bayar:</strong> <span id="infoTotalBayar">-</span></div>
            </div>
            <div class="small text-muted mt-1">Denda dihitung Rp100.000 per hari keterlambatan.</div>
          </div>
        </div>
      </div>

      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary" <?= !$daftarPenyewaanBerjalan ? 'disabled' : '' ?>>
          <i class="bi bi-save me-1"></i> Simpan Pengembalian
        </button>
        <a href="index.php" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
