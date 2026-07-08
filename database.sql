-- =====================================================================
-- Database: db_penyewaan_kendaraan
-- Sistem Penyewaan Kendaraan - Tugas Besar Pemrograman Web
-- Import file ini melalui phpMyAdmin, database akan langsung berisi
-- data awal (1 admin, 5 kendaraan, 5 pelanggan, 3 penyewaan, 2 pengembalian)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS db_penyewaan_kendaraan
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;

USE db_penyewaan_kendaraan;

SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- Tabel: users (akun login Admin & Petugas)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS users;
CREATE TABLE users (
  id_user          INT AUTO_INCREMENT PRIMARY KEY,
  username         VARCHAR(50) NOT NULL UNIQUE,
  password         VARCHAR(255) NOT NULL,
  nama_lengkap     VARCHAR(100) NOT NULL,
  role             ENUM('admin','petugas') NOT NULL DEFAULT 'petugas',
  remember_selector VARCHAR(20)  DEFAULT NULL COMMENT 'Untuk fitur Ingat Saya (cookie)',
  remember_token    VARCHAR(64)  DEFAULT NULL COMMENT 'Hash token cookie Ingat Saya',
  remember_expires  DATETIME     DEFAULT NULL COMMENT 'Masa berlaku cookie Ingat Saya',
  created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Password default:
--   admin   / admin123    (role: admin)
--   petugas / petugas123  (role: petugas)
-- Kedua password sudah di-hash menggunakan password_hash() bcrypt.
INSERT INTO users (username, password, nama_lengkap, role) VALUES
('admin',   '$2b$10$zWJ.5PCv.5lvSBcOLwf12u7eg/j2J3fkkQACwMbmhJmkgOfhQG.DK', 'Administrator', 'admin'),
('petugas', '$2y$10$Elx6a60qIX6i43vuIMFlguL4lrHki2nY7e35sw6KVideQDmzwX7Ti', 'Petugas Loket', 'petugas');

-- ---------------------------------------------------------------------
-- Tabel: kendaraan
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS kendaraan;
CREATE TABLE kendaraan (
  id_kendaraan    INT AUTO_INCREMENT PRIMARY KEY,
  nama_kendaraan  VARCHAR(100) NOT NULL,
  jenis           VARCHAR(30) NOT NULL,
  plat_nomor      VARCHAR(20) NOT NULL UNIQUE,
  harga_sewa      DECIMAL(12,2) NOT NULL,
  foto            VARCHAR(255) DEFAULT NULL,
  status          ENUM('Tersedia','Disewa') NOT NULL DEFAULT 'Tersedia',
  keterangan      TEXT,
  created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO kendaraan (nama_kendaraan, jenis, plat_nomor, harga_sewa, foto, status, keterangan) VALUES
('Toyota Avanza',  'Mobil', 'L 1234 ABC', 300000.00, NULL, 'Tersedia', 'Mobil keluarga, kapasitas 7 orang, transmisi manual.'),
('Honda Brio',     'Mobil', 'L 5678 XYZ', 275000.00, NULL, 'Tersedia', 'Mobil city car, irit BBM, transmisi otomatis.'),
('Daihatsu Xenia', 'Mobil', 'L 9012 QRS', 320000.00, NULL, 'Tersedia', 'MPV nyaman untuk perjalanan jauh, transmisi manual.'),
('Yamaha NMAX',    'Motor', 'L 3456 JKL', 100000.00, NULL, 'Tersedia', 'Skuter matic 155cc, cocok untuk dalam kota.'),
('Honda Vario',    'Motor', 'L 7890 MNO', 90000.00,  NULL, 'Disewa',   'Skuter matic 125cc, irit dan lincah.');

-- ---------------------------------------------------------------------
-- Tabel: pelanggan
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS pelanggan;
CREATE TABLE pelanggan (
  id_pelanggan     INT AUTO_INCREMENT PRIMARY KEY,
  nama             VARCHAR(100) NOT NULL,
  nomor_identitas  VARCHAR(30) NOT NULL UNIQUE,
  nomor_telepon    VARCHAR(20) NOT NULL,
  alamat           TEXT NOT NULL,
  created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO pelanggan (nama, nomor_identitas, nomor_telepon, alamat) VALUES
('Budi Santoso',    '3578012345670001', '081234567801', 'Jl. Mawar No. 10, Surabaya'),
('Siti Aminah',     '3578012345670002', '081234567802', 'Jl. Melati No. 22, Surabaya'),
('Ahmad Fauzi',     '3578012345670003', '081234567803', 'Jl. Kenanga No. 5, Sidoarjo'),
('Dewi Lestari',    '3578012345670004', '081234567804', 'Jl. Anggrek No. 8, Gresik'),
('Rudi Hartono',    '3578012345670005', '081234567805', 'Jl. Dahlia No. 15, Surabaya');

-- ---------------------------------------------------------------------
-- Tabel: penyewaan
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS penyewaan;
CREATE TABLE penyewaan (
  id_penyewaan             INT AUTO_INCREMENT PRIMARY KEY,
  id_kendaraan             INT NOT NULL,
  id_pelanggan             INT NOT NULL,
  id_user                  INT DEFAULT NULL,
  tanggal_sewa             DATE NOT NULL,
  tanggal_rencana_kembali  DATE NOT NULL,
  harga_sewa               DECIMAL(12,2) NOT NULL COMMENT 'Snapshot harga sewa per hari saat transaksi dibuat',
  total_harga              DECIMAL(12,2) NOT NULL,
  status                   ENUM('Berjalan','Selesai') NOT NULL DEFAULT 'Berjalan',
  created_at               TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_penyewaan_kendaraan FOREIGN KEY (id_kendaraan) REFERENCES kendaraan(id_kendaraan) ON DELETE RESTRICT,
  CONSTRAINT fk_penyewaan_pelanggan FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan) ON DELETE RESTRICT,
  CONSTRAINT fk_penyewaan_user FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO penyewaan (id_kendaraan, id_pelanggan, id_user, tanggal_sewa, tanggal_rencana_kembali, harga_sewa, total_harga, status) VALUES
(1, 1, 1, '2026-06-01', '2026-06-05', 300000.00, 1200000.00, 'Selesai'),
(3, 2, 1, '2026-06-10', '2026-06-13', 320000.00, 960000.00,  'Selesai'),
(5, 3, 1, '2026-07-01', '2026-07-08', 90000.00,  630000.00,  'Berjalan');

-- ---------------------------------------------------------------------
-- Tabel: pengembalian
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS pengembalian;
CREATE TABLE pengembalian (
  id_pengembalian      INT AUTO_INCREMENT PRIMARY KEY,
  id_penyewaan         INT NOT NULL,
  tanggal_kembali_aktual DATE NOT NULL,
  lama_hari            INT NOT NULL DEFAULT 0,
  keterlambatan_hari   INT NOT NULL DEFAULT 0,
  denda                DECIMAL(12,2) NOT NULL DEFAULT 0,
  total_bayar          DECIMAL(12,2) NOT NULL,
  created_at           TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pengembalian_penyewaan FOREIGN KEY (id_penyewaan) REFERENCES penyewaan(id_penyewaan) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Pengembalian 1: tepat waktu (penyewaan #1)
INSERT INTO pengembalian (id_penyewaan, tanggal_kembali_aktual, lama_hari, keterlambatan_hari, denda, total_bayar) VALUES
(1, '2026-06-05', 4, 0, 0.00, 1200000.00);

-- Pengembalian 2: terlambat 2 hari (penyewaan #2) -> denda 2 x Rp100.000
INSERT INTO pengembalian (id_penyewaan, tanggal_kembali_aktual, lama_hari, keterlambatan_hari, denda, total_bayar) VALUES
(2, '2026-06-15', 5, 2, 200000.00, 1160000.00);

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- Selesai. Setelah import, login menggunakan:
-- Username : admin
-- Password : admin123
-- =====================================================================
