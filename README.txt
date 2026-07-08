=========================================================
SISTEM PENYEWAAN KENDARAAN
Tugas Besar - Pemrograman Web
=========================================================

TEKNOLOGI
- PHP 8 native (tanpa framework)
- MySQL (PDO)
- Bootstrap 5 + Bootstrap Icons (CDN)
- JavaScript native

-----------------------------------------------------
CARA MENJALANKAN (XAMPP)
-----------------------------------------------------
1. Extract folder "sistem-penyewaan-kendaraan" ke dalam folder
   htdocs XAMPP, contoh:
   C:\xampp\htdocs\sistem-penyewaan-kendaraan

2. Jalankan Apache dan MySQL dari XAMPP Control Panel.

3. Buka phpMyAdmin (http://localhost/phpmyadmin), lalu import
   file "database.sql" (klik tab Import > pilih file > Go).
   Database "db_penyewaan_kendaraan" akan otomatis dibuat lengkap
   dengan data awal.

4. Buka browser dan akses:
   http://localhost/sistem-penyewaan-kendaraan/

5. Login menggunakan salah satu akun berikut:

   a) Akun Admin (akses penuh):
      Username : admin
      Password : admin123

   b) Akun Petugas (akses operasional, tanpa hapus data & tanpa kelola akun):
      Username : petugas
      Password : petugas123

-----------------------------------------------------
KONFIGURASI
-----------------------------------------------------
BASE_URL kini terdeteksi OTOMATIS (lihat config/database.php),
jadi TIDAK perlu diubah manual walaupun nama folder project
diganti/berbeda dari "sistem-penyewaan-kendaraan". Ini juga
memperbaiki masalah CSS/JS/gambar tidak muncul & link yang
salah (404) yang terjadi jika folder diletakkan/diganti nama
di komputer lain.

Jika kredensial database MySQL Anda berbeda (misalnya memakai
password root), ubah variabel $DB_HOST, $DB_NAME, $DB_USER,
$DB_PASS pada file config/database.php.

-----------------------------------------------------
STRUKTUR FOLDER
-----------------------------------------------------
assets/         - CSS, JS, dan gambar statis
config/         - Konfigurasi koneksi database
includes/       - Header, navbar, sidebar, footer, helper functions
kendaraan/      - Modul CRUD data kendaraan
pelanggan/      - Modul CRUD data pelanggan
penyewaan/      - Modul transaksi penyewaan
pengembalian/   - Modul transaksi pengembalian & perhitungan denda
laporan/        - Laporan & filter data
user/           - Modul Manajemen Akun (khusus role admin)
uploads/        - Folder penyimpanan foto kendaraan yang diupload
login.php       - Halaman login
logout.php      - Proses logout
dashboard.php   - Halaman utama setelah login
database.sql    - Struktur database + data awal

-----------------------------------------------------
FITUR UTAMA
-----------------------------------------------------
- Login & proteksi halaman menggunakan session (password_hash/password_verify)
- Fitur cookie "Ingat Saya" (remember-me) agar tetap login walau browser ditutup
- Dashboard dengan statistik ringkas
- CRUD Kendaraan (dengan upload & preview foto, validasi gambar asli)
- CRUD Pelanggan
- Transaksi Penyewaan (harga & total otomatis, status kendaraan otomatis berubah)
- Transaksi Pengembalian (keterlambatan & denda dihitung otomatis, Rp100.000/hari)
- Laporan dengan filter tanggal/bulan/tahun serta fitur cetak
- Sistem 2 Role (Admin & Petugas) dengan hak akses berbeda

-----------------------------------------------------
SESSION & COOKIE
-----------------------------------------------------
- SESSION: status login (user_id, username, nama, role) disimpan di
  $_SESSION selama browser/tab terbuka. Diproteksi dengan
  session_regenerate_id() saat login untuk mencegah session fixation.
- COOKIE: fitur "Ingat Saya" pada halaman login (checkbox). Jika
  dicentang, server membuat token acak (pola selector:validator),
  menyimpan HASH-nya di kolom remember_token pada tabel users, dan
  mengirim cookie httpOnly ke browser (berlaku 30 hari). Selama cookie
  ini valid, user otomatis login kembali walau session/browser sudah
  ditutup (lihat fungsi tryRememberMeLogin() di includes/auth.php).
  Token dirotasi setiap kali dipakai, dan dihapus otomatis saat logout.

-----------------------------------------------------
SISTEM ROLE (ADMIN & PETUGAS)
-----------------------------------------------------
Aplikasi memiliki 2 role akun yang disimpan pada tabel "users":

1) ADMIN
   - Akses penuh ke seluruh modul (Kendaraan, Pelanggan, Penyewaan,
     Pengembalian, Laporan).
   - Satu-satunya role yang dapat MENGHAPUS data (kendaraan, pelanggan,
     dan membatalkan transaksi penyewaan).
   - Satu-satunya role yang dapat mengakses menu "Manajemen Akun"
     (tambah/edit/hapus akun admin & petugas). Sistem tidak mengizinkan
     admin terakhir dihapus atau diturunkan rolenya, agar akses admin
     tidak pernah hilang total.

2) PETUGAS
   - Dapat mengelola Kendaraan, Pelanggan, Penyewaan, dan Pengembalian
     (tambah & edit) untuk operasional harian, serta melihat Laporan.
   - Tidak dapat menghapus data apa pun (tombol hapus disembunyikan di
     tampilan, dan endpoint hapus.php tetap diproteksi di sisi server).
   - Tidak dapat mengakses menu "Manajemen Akun".

Pembatasan akses diterapkan baik di tampilan (menyembunyikan tombol)
maupun di sisi server (fungsi requireRole('admin') pada file terkait),
sehingga aman meskipun URL diakses langsung oleh petugas.

Cara mengubah pembagian hak akses ini bisa dilakukan dengan menyesuaikan
pemanggilan requireRole()/isAdmin() pada file-file terkait sesuai kebutuhan.

Selamat menggunakan!
