<?php
/**
 * includes/functions.php
 * Kumpulan fungsi bantu (helper) yang dipakai di seluruh aplikasi.
 */

/** Format angka menjadi format Rupiah, contoh: Rp 150.000 */
function formatRupiah($angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

/** Format tanggal Indonesia, contoh: 07 Juli 2026 */
function formatTanggal(?string $tanggal): string
{
    if (empty($tanggal)) return '-';
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $ts = strtotime($tanggal);
    return date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

/** Bersihkan input string dari karakter berbahaya */
function clean(string $data): string
{
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/** Simpan pesan flash ke session untuk ditampilkan sekali setelah redirect */
function setFlash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/** Ambil & hapus pesan flash (dipanggil dari header/halaman) */
function getFlash(): ?array
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Deteksi kasus file terlalu besar sehingga PHP menolaknya sebelum
 * mengisi $_FILES sama sekali (post_max_size di php.ini terlampaui).
 * Tanpa pengecekan ini, upload akan gagal diam-diam tanpa pesan error.
 */
function postSizeExceeded(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST'
        && empty($_POST)
        && empty($_FILES)
        && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
}

/**
 * Validasi & proses upload foto kendaraan.
 * Mengembalikan array ['success' => bool, 'filename' => string, 'error' => string]
 */
function uploadFotoKendaraan(array $file, ?string $oldFile = null): array
{
    $allowedExt  = ['jpg', 'jpeg', 'png'];
    $allowedMime = ['image/jpeg', 'image/png'];
    $maxSize     = 2 * 1024 * 1024; // 2 MB
    $uploadDir   = __DIR__ . '/../uploads/kendaraan/';

    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        // Tidak ada file baru yang diupload, pakai foto lama
        return ['success' => true, 'filename' => $oldFile, 'error' => ''];
    }

    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['success' => false, 'filename' => '', 'error' => 'Ukuran file melebihi batas maksimal server. Gunakan file maksimal 2 MB.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'filename' => '', 'error' => 'Terjadi kesalahan saat upload file (kode: ' . $file['error'] . ').'];
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'filename' => '', 'error' => 'File yang diupload tidak valid.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        return ['success' => false, 'filename' => '', 'error' => 'Format file harus JPG, JPEG, atau PNG.'];
    }

    if ($file['size'] > $maxSize) {
        return ['success' => false, 'filename' => '', 'error' => 'Ukuran file maksimal 2 MB.'];
    }

    // Pastikan file benar-benar gambar (bukan hanya berdasarkan ekstensi/nama)
    $imageInfo = @getimagesize($file['tmp_name']);
    if ($imageInfo === false || !in_array($imageInfo['mime'], $allowedMime, true)) {
        return ['success' => false, 'filename' => '', 'error' => 'File yang diupload bukan gambar yang valid.'];
    }

    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            return ['success' => false, 'filename' => '', 'error' => 'Folder upload tidak dapat dibuat. Periksa hak akses folder "uploads/kendaraan".'];
        }
    }

    if (!is_writable($uploadDir)) {
        return ['success' => false, 'filename' => '', 'error' => 'Folder "uploads/kendaraan" tidak dapat ditulis. Periksa hak akses (permission) folder tersebut.'];
    }

    $newName = 'kendaraan_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;

    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $newName)) {
        return ['success' => false, 'filename' => '', 'error' => 'Gagal menyimpan file ke server.'];
    }

    // Hapus foto lama jika ada penggantian
    if ($oldFile && file_exists($uploadDir . $oldFile)) {
        @unlink($uploadDir . $oldFile);
    }

    return ['success' => true, 'filename' => $newName, 'error' => ''];
}

/** Hapus file foto kendaraan dari folder uploads */
function hapusFotoKendaraan(?string $filename): void
{
    if (!$filename) return;
    $path = __DIR__ . '/../uploads/kendaraan/' . $filename;
    if (file_exists($path)) {
        @unlink($path);
    }
}

/** Hitung selisih hari antara dua tanggal (minimal 1 hari) */
function selisihHari(string $tanggalAwal, string $tanggalAkhir): int
{
    $awal  = new DateTime($tanggalAwal);
    $akhir = new DateTime($tanggalAkhir);
    $selisih = $akhir->diff($awal)->days;
    return max(1, $selisih);
}
