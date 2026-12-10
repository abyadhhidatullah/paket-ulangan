-- =====================================================
-- STRUKTUR DATABASE KLINIK ABYADH (PAKET 4)
-- Database : klinikpaket4abyadh
-- Isi      : 10 tabel (InnoDB, utf8mb4)
-- Cara pakai:
--   1. Import file ini lebih dulu (phpMyAdmin > Import).
--   2. Lalu import tools/datacontoh.sql untuk data contoh.
-- Aman diimport ulang: seluruh tabel lama akan dihapus dan
-- dibuat kembali (SEMUA DATA LAMA IKUT HILANG).
-- Kompatibel: MySQL 5.7+ / MariaDB 10.3+ (Laragon).
-- =====================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `klinikpaket4abyadh`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE `klinikpaket4abyadh`;

DROP TABLE IF EXISTS `pendaftarancheckup`;
DROP TABLE IF EXISTS `detilkunjungan`;
DROP TABLE IF EXISTS `kunjungan`;
DROP TABLE IF EXISTS `jadwaldokter`;
DROP TABLE IF EXISTS `dokter`;
DROP TABLE IF EXISTS `obat`;
DROP TABLE IF EXISTS `kategori`;
DROP TABLE IF EXISTS `merk`;
DROP TABLE IF EXISTS `pasien`;
DROP TABLE IF EXISTS `user`;

-- =====================================================
-- 1. USER  (akun login staf / admin)
-- Kolom password menyimpan hash bcrypt (60 karakter),
-- disediakan 255 agar aman bila algoritma berganti.
-- =====================================================
CREATE TABLE `user` (
    `iduser`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `namauser`  VARCHAR(100) NOT NULL,
    `username`  VARCHAR(50)  NOT NULL,
    `password`  VARCHAR(255) NOT NULL,
    `nohp`      VARCHAR(15)  NULL DEFAULT NULL,
    `alamat`    TEXT         NULL DEFAULT NULL,
    `foto`      VARCHAR(255) NULL DEFAULT NULL,
    PRIMARY KEY (`iduser`),
    UNIQUE KEY `uq_user_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 2. PASIEN  (pasien tidak login pada Paket 4,
--    kolom username/password dibiarkan opsional)
-- =====================================================
CREATE TABLE `pasien` (
    `idpasien`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `namapasien` VARCHAR(100) NOT NULL,
    `username`   VARCHAR(50)  NULL DEFAULT NULL,
    `password`   VARCHAR(255) NULL DEFAULT NULL,
    `nohp`       VARCHAR(15)  NULL DEFAULT NULL,
    `alamat`     TEXT         NULL DEFAULT NULL,
    `foto`       VARCHAR(255) NULL DEFAULT NULL,
    PRIMARY KEY (`idpasien`),
    UNIQUE KEY `uq_pasien_username` (`username`),
    KEY `idx_pasien_nama` (`namapasien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 3. MERK
-- =====================================================
CREATE TABLE `merk` (
    `idmerk`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `namamerk` VARCHAR(100) NOT NULL,
    PRIMARY KEY (`idmerk`),
    UNIQUE KEY `uq_merk_nama` (`namamerk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 4. KATEGORI
-- =====================================================
CREATE TABLE `kategori` (
    `idkategori`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `namakategori` VARCHAR(100) NOT NULL,
    PRIMARY KEY (`idkategori`),
    UNIQUE KEY `uq_kategori_nama` (`namakategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 5. OBAT
-- =====================================================
CREATE TABLE `obat` (
    `idobat`      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `idmerk`      INT UNSIGNED NOT NULL,
    `idkategori`  INT UNSIGNED NOT NULL,
    `namaobat`    VARCHAR(150) NOT NULL,
    `harga`       INT          NOT NULL DEFAULT 0,
    `tanggalstok` DATE         NULL DEFAULT NULL,
    `stok`        INT          NOT NULL DEFAULT 0,
    `foto`        VARCHAR(255) NULL DEFAULT NULL,
    PRIMARY KEY (`idobat`),
    KEY `idx_obat_merk` (`idmerk`),
    KEY `idx_obat_kategori` (`idkategori`),
    KEY `idx_obat_nama` (`namaobat`),
    CONSTRAINT `fk_obat_merk` FOREIGN KEY (`idmerk`)
        REFERENCES `merk` (`idmerk`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_obat_kategori` FOREIGN KEY (`idkategori`)
        REFERENCES `kategori` (`idkategori`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `chk_obat_harga` CHECK (`harga` >= 0),
    CONSTRAINT `chk_obat_stok`  CHECK (`stok`  >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 6. DOKTER
-- =====================================================
CREATE TABLE `dokter` (
    `iddokter`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `namadokter` VARCHAR(100) NOT NULL,
    `spesialis`  VARCHAR(100) NOT NULL,
    `nohp`       VARCHAR(15)  NULL DEFAULT NULL,
    `alamat`     TEXT         NULL DEFAULT NULL,
    `foto`       VARCHAR(255) NULL DEFAULT NULL,
    PRIMARY KEY (`iddokter`),
    KEY `idx_dokter_nama` (`namadokter`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 7. JADWAL DOKTER
-- =====================================================
CREATE TABLE `jadwaldokter` (
    `idjadwal`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `iddokter`    INT UNSIGNED NOT NULL,
    `haripraktik` ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu') NOT NULL,
    `jam_mulai`   TIME NOT NULL,
    `jam_selesai` TIME NOT NULL,
    PRIMARY KEY (`idjadwal`),
    KEY `idx_jadwal_dokter_hari` (`iddokter`, `haripraktik`),
    CONSTRAINT `fk_jadwal_dokter` FOREIGN KEY (`iddokter`)
        REFERENCES `dokter` (`iddokter`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `chk_jadwal_jam` CHECK (`jam_selesai` > `jam_mulai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 8. KUNJUNGAN
-- iduser = staf yang mencatat kunjungan.
-- Kolom diagnosis dan pembayaran boleh kosong/0 saat
-- kunjungan dibuat dari pendaftaran checkup.
-- =====================================================
CREATE TABLE `kunjungan` (
    `idkunjungan`      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `iduser`           INT UNSIGNED NOT NULL,
    `idpasien`         INT UNSIGNED NOT NULL,
    `iddokter`         INT UNSIGNED NOT NULL,
    `idjadwal`         INT UNSIGNED NOT NULL,
    `tanggalkunjungan` DATE NOT NULL,
    `keluhan`          TEXT NOT NULL,
    `diagnosis`        TEXT NULL DEFAULT NULL,
    `totalkunjungan`   INT NOT NULL DEFAULT 0,
    `jumlahbayar`      INT NOT NULL DEFAULT 0,
    `kembalian`        INT NOT NULL DEFAULT 0,
    `statuspembayaran` ENUM('Belum Bayar','Lunas') NOT NULL DEFAULT 'Belum Bayar',
    `statuskunjungan`  ENUM('Proses','Selesai')    NOT NULL DEFAULT 'Proses',
    PRIMARY KEY (`idkunjungan`),
    KEY `idx_kunjungan_tanggal` (`tanggalkunjungan`),
    KEY `idx_kunjungan_user` (`iduser`),
    KEY `idx_kunjungan_pasien` (`idpasien`),
    KEY `idx_kunjungan_dokter` (`iddokter`),
    KEY `idx_kunjungan_jadwal` (`idjadwal`),
    CONSTRAINT `fk_kunjungan_user` FOREIGN KEY (`iduser`)
        REFERENCES `user` (`iduser`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_kunjungan_pasien` FOREIGN KEY (`idpasien`)
        REFERENCES `pasien` (`idpasien`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_kunjungan_dokter` FOREIGN KEY (`iddokter`)
        REFERENCES `dokter` (`iddokter`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_kunjungan_jadwal` FOREIGN KEY (`idjadwal`)
        REFERENCES `jadwaldokter` (`idjadwal`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `chk_kunjungan_total` CHECK (`totalkunjungan` >= 0 AND `jumlahbayar` >= 0 AND `kembalian` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 9. DETIL KUNJUNGAN  (obat yang diberikan)
-- =====================================================
CREATE TABLE `detilkunjungan` (
    `iddetilkunjungan` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `idkunjungan`      INT UNSIGNED NOT NULL,
    `idobat`           INT UNSIGNED NOT NULL,
    `jumlah`           INT NOT NULL,
    `harga`            INT NOT NULL,
    `subtotal`         INT NOT NULL,
    `aturanpakai`      VARCHAR(255) NULL DEFAULT NULL,
    PRIMARY KEY (`iddetilkunjungan`),
    KEY `idx_detil_kunjungan` (`idkunjungan`),
    KEY `idx_detil_obat` (`idobat`),
    CONSTRAINT `fk_detil_kunjungan` FOREIGN KEY (`idkunjungan`)
        REFERENCES `kunjungan` (`idkunjungan`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_detil_obat` FOREIGN KEY (`idobat`)
        REFERENCES `obat` (`idobat`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `chk_detil_nilai` CHECK (`jumlah` > 0 AND `harga` >= 0 AND `subtotal` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 10. PENDAFTARAN CHECKUP
-- idkunjungan terisi setelah pendaftaran disetujui.
-- =====================================================
CREATE TABLE `pendaftarancheckup` (
    `idpendaftaran`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `idpasien`         INT UNSIGNED NOT NULL,
    `idjadwal`         INT UNSIGNED NOT NULL,
    `idkunjungan`      INT UNSIGNED NULL DEFAULT NULL,
    `tanggalperiksa`   DATE NOT NULL,
    `keluhan`          TEXT NOT NULL,
    `status`           ENUM('Menunggu','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu',
    `catatanadmin`     TEXT NULL DEFAULT NULL,
    `tanggalpengajuan` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`idpendaftaran`),
    UNIQUE KEY `uq_pendaftaran_kunjungan` (`idkunjungan`),
    KEY `idx_pendaftaran_pasien` (`idpasien`),
    KEY `idx_pendaftaran_jadwal` (`idjadwal`),
    KEY `idx_pendaftaran_status` (`status`, `tanggalpengajuan`),
    CONSTRAINT `fk_pendaftaran_pasien` FOREIGN KEY (`idpasien`)
        REFERENCES `pasien` (`idpasien`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_pendaftaran_jadwal` FOREIGN KEY (`idjadwal`)
        REFERENCES `jadwaldokter` (`idjadwal`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_pendaftaran_kunjungan` FOREIGN KEY (`idkunjungan`)
        REFERENCES `kunjungan` (`idkunjungan`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- DATA CONTOH (dari datacontoh.sql)
-- =====================================================
-- =====================================================
-- DATA CONTOH KLINIKABYADH
-- Import SETELAH strukturdb.sql
-- Database: klinikpaket4abyadh
-- Akun login utama:
--   username : abyadhuser  (atau: abyadh / admin)
--   password : abyadhuser (abyadh=>abyadh, admin=>admin)
-- Akun tambahan:
--   username : sitiadmin / budiadmin
--   password : admin123
-- =====================================================

SET NAMES utf8mb4;
USE `klinikpaket4abyadh`;
SET FOREIGN_KEY_CHECKS = 0;

-- Bersihkan data lama (aman dijalankan ulang)
TRUNCATE TABLE `pendaftarancheckup`;
TRUNCATE TABLE `detilkunjungan`;
TRUNCATE TABLE `kunjungan`;
TRUNCATE TABLE `jadwaldokter`;
TRUNCATE TABLE `dokter`;
TRUNCATE TABLE `obat`;
TRUNCATE TABLE `kategori`;
TRUNCATE TABLE `merk`;
TRUNCATE TABLE `pasien`;
TRUNCATE TABLE `user`;

-- =====================================================
-- USER
-- =====================================================
INSERT INTO `user` (`iduser`, `namauser`, `username`, `password`, `nohp`, `alamat`, `foto`) VALUES
(1, 'Abyadh', 'abyadhuser', '$2y$10$TbsB.j1vNDbTV/2ycq8X.O8V7fX5bPGLzckAgNzRBbEzRkfV7SAPq', '081234567801', 'Jl. Merdeka No. 10, Jakarta', ''),
(2, 'Abyadh', 'abyadh', '$2y$10$pZmZVVMQW2SMwSCXv1nvIusJ9C3TFRjwu20CLdV8qlVDTEFqiVIIG', '081234567801', 'Jl. Merdeka No. 10, Jakarta', ''),
(3, 'Admin Klinik', 'admin', '$2y$10$w.hE.2GkIvNoWiHdIRJz1upQHUTRxKtCjJJkdPGrid2zClAM1MCem', '081234567800', 'Jl. Merdeka No. 1, Jakarta', '');

-- =====================================================
-- PASIEN
-- =====================================================
INSERT INTO `pasien` (`idpasien`, `namapasien`, `username`, `password`, `nohp`, `alamat`, `foto`) VALUES
(1, 'Andi Pratama', NULL, NULL, '08571000000', 'Jl. Mawar No. 3, Jakarta', ''),
(2, 'Rina Wulandari', NULL, NULL, '08571001111', 'Jl. Mawar No. 4, Jakarta', ''),
(3, 'Dewi Lestari', NULL, NULL, '08571002222', 'Jl. Mawar No. 5, Jakarta', ''),
(4, 'Agus Salim', NULL, NULL, '08571003333', 'Jl. Mawar No. 6, Jakarta', ''),
(5, 'Maya Putri', NULL, NULL, '08571004444', 'Jl. Mawar No. 7, Jakarta', ''),
(6, 'Joko Widodo', NULL, NULL, '08571005555', 'Jl. Mawar No. 8, Jakarta', ''),
(7, 'Sari Utami', NULL, NULL, '08571006666', 'Jl. Mawar No. 9, Jakarta', ''),
(8, 'Hendra Gunawan', NULL, NULL, '08571007777', 'Jl. Mawar No. 10, Jakarta', ''),
(9, 'Nadia Safitri', NULL, NULL, '08571008888', 'Jl. Mawar No. 11, Jakarta', ''),
(10, 'Rizky Ramadhan', NULL, NULL, '08571009999', 'Jl. Mawar No. 12, Jakarta', '');

-- =====================================================
-- MERK
-- =====================================================
INSERT INTO `merk` (`idmerk`, `namamerk`) VALUES
(1, 'Kalbe'),
(2, 'Sanbe'),
(3, 'Kimia Farma'),
(4, 'Dexa Medica'),
(5, 'Combiphar'),
(6, 'Bernofarm');

-- =====================================================
-- KATEGORI
-- =====================================================
INSERT INTO `kategori` (`idkategori`, `namakategori`) VALUES
(1, 'Analgesik'),
(2, 'Antibiotik'),
(3, 'Vitamin'),
(4, 'Obat Batuk'),
(5, 'Antasida'),
(6, 'Antihistamin');

-- =====================================================
-- OBAT
-- =====================================================
INSERT INTO `obat` (`idobat`, `idmerk`, `idkategori`, `namaobat`, `harga`, `tanggalstok`, `stok`, `foto`) VALUES
(1, 1, 1, 'Paracetamol 500 mg', 5000, '2026-12-01', 50, ''),
(2, 1, 1, 'Ibuprofen 400 mg', 8000, '2026-12-01', 40, ''),
(3, 2, 2, 'Amoxicillin 500 mg', 12000, '2026-12-01', 60, ''),
(4, 2, 2, 'Ciprofloxacin 500 mg', 15000, '2026-12-01', 30, ''),
(5, 3, 3, 'Vitamin C 500 mg', 7000, '2026-12-01', 100, ''),
(6, 4, 3, 'Vitamin B Complex', 9000, '2026-12-01', 80, ''),
(7, 5, 4, 'OBH Combi Sirup', 14000, '2026-12-01', 35, ''),
(8, 5, 4, 'Woods Peppermint', 16000, '2026-12-01', 25, ''),
(9, 6, 5, 'Promag Tablet', 6000, '2026-12-01', 70, ''),
(10, 4, 5, 'Mylanta Cair', 13000, '2026-12-01', 30, ''),
(11, 3, 6, 'CTM 4 mg', 3000, '2026-12-01', 120, ''),
(12, 6, 6, 'Cetirizine 10 mg', 6500, '2026-12-01', 55, ''),
(13, 1, 1, 'Asam Mefenamat 500 mg', 7500, '2026-12-01', 45, ''),
(14, 2, 2, 'Cefadroxil 500 mg', 18000, '2026-12-01', 28, ''),
(15, 4, 3, 'Zinc 20 mg', 11000, '2026-12-01', 60, '');

-- =====================================================
-- DOKTER
-- =====================================================
INSERT INTO `dokter` (`iddokter`, `namadokter`, `spesialis`, `nohp`, `alamat`, `foto`) VALUES
(1, 'dr. Ahmad Fauzi', 'Umum', '08122000000', 'Jl. Sehat No. 1, Jakarta', ''),
(2, 'dr. Lina Marlina, Sp.A', 'Anak', '08122007919', 'Jl. Sehat No. 2, Jakarta', ''),
(3, 'dr. Bambang Hartono, Sp.PD', 'Penyakit Dalam', '08122015838', 'Jl. Sehat No. 3, Jakarta', ''),
(4, 'dr. Sinta Dewi, Sp.KK', 'Kulit dan Kelamin', '08122023757', 'Jl. Sehat No. 4, Jakarta', ''),
(5, 'dr. Rudi Hermawan, Sp.THT', 'THT', '08122031676', 'Jl. Sehat No. 5, Jakarta', ''),
(6, 'drg. Maya Anggraini', 'Gigi', '08122039595', 'Jl. Sehat No. 6, Jakarta', '');

-- =====================================================
-- JADWAL DOKTER
-- =====================================================
INSERT INTO `jadwaldokter` (`idjadwal`, `iddokter`, `haripraktik`, `jam_mulai`, `jam_selesai`) VALUES
(1, 1, 'Senin', '08:00:00', '12:00:00'),
(2, 1, 'Rabu', '08:00:00', '12:00:00'),
(3, 1, 'Jumat', '13:00:00', '17:00:00'),
(4, 2, 'Selasa', '09:00:00', '13:00:00'),
(5, 2, 'Kamis', '09:00:00', '13:00:00'),
(6, 3, 'Senin', '13:00:00', '17:00:00'),
(7, 3, 'Kamis', '13:00:00', '17:00:00'),
(8, 4, 'Selasa', '14:00:00', '18:00:00'),
(9, 4, 'Sabtu', '09:00:00', '12:00:00'),
(10, 5, 'Rabu', '13:00:00', '17:00:00'),
(11, 5, 'Jumat', '09:00:00', '12:00:00'),
(12, 6, 'Senin', '09:00:00', '15:00:00'),
(13, 6, 'Kamis', '09:00:00', '15:00:00'),
(14, 6, 'Sabtu', '13:00:00', '17:00:00');

-- =====================================================
-- KUNJUNGAN
-- =====================================================
INSERT INTO `kunjungan` (
    `idkunjungan`, `iduser`, `idpasien`, `iddokter`, `idjadwal`,
    `tanggalkunjungan`, `keluhan`, `diagnosis`,
    `totalkunjungan`, `jumlahbayar`, `kembalian`,
    `statuspembayaran`, `statuskunjungan`
) VALUES
(1, 1, 1, 1, 1, '2026-01-12', 'Demam dan sakit kepala', 'Influenza ringan', 120000, 120000, 0, 'Lunas', 'Selesai'),
(2, 1, 2, 2, 4, '2026-02-05', 'Batuk pilek anak', 'ISPA', 44000, 50000, 6000, 'Lunas', 'Selesai'),
(3, 2, 3, 3, 6, '2026-03-18', 'Nyeri ulu hati', 'Gastritis', 73000, 73000, 0, 'Lunas', 'Selesai'),
(4, 1, 4, 4, 8, '2026-04-22', 'Gatal-gatal di kulit', 'Dermatitis', 95000, 100000, 5000, 'Lunas', 'Selesai'),
(5, 2, 5, 5, 10, '2026-05-10', 'Telinga terasa penuh', 'Otitis eksterna', 230000, 250000, 20000, 'Lunas', 'Selesai'),
(6, 3, 6, 6, 12, '2026-06-15', 'Sakit gigi', 'Pulpitis', 255000, 255000, 0, 'Lunas', 'Selesai'),
(7, 1, 7, 1, 2, '2026-07-03', 'Kontrol tekanan darah', 'Hipertensi terkontrol', 600000, 600000, 0, 'Lunas', 'Selesai'),
(8, 1, 8, 3, 7, '2026-09-17', 'Nyeri sendi', 'Artritis', 330000, 330000, 0, 'Lunas', 'Selesai'),
(9, 2, 9, 2, 5, '2026-10-08', 'Demam anak 3 hari', 'Infeksi virus', 230000, 230000, 0, 'Lunas', 'Selesai'),
(10, 1, 10, 1, 3, '2026-11-20', 'Kontrol rutin', 'Sehat', 70000, 70000, 0, 'Lunas', 'Selesai'),
(11, 3, 1, 1, 1, '2026-12-07', 'Batuk berdahak', 'Bronkitis', 80000, 80000, 0, 'Lunas', 'Selesai'),
(12, 2, 3, 6, 13, '2026-12-07', 'Nyeri gigi geraham', 'Karies gigi', 75000, 0, 0, 'Belum Bayar', 'Proses');

-- =====================================================
-- DETIL KUNJUNGAN
-- =====================================================
INSERT INTO `detilkunjungan` (`iddetilkunjungan`, `idkunjungan`, `idobat`, `jumlah`, `harga`, `subtotal`, `aturanpakai`) VALUES
(1, 1, 1, 10, 5000, 50000, '3x1 sesudah makan'),
(2, 1, 5, 10, 7000, 70000, '1x1 pagi'),
(3, 2, 7, 1, 14000, 14000, '3x1 sendok'),
(4, 2, 11, 10, 3000, 30000, '2x1'),
(5, 3, 9, 10, 6000, 60000, '3x1 sebelum makan'),
(6, 3, 10, 1, 13000, 13000, '3x1 sendok'),
(7, 4, 12, 10, 6500, 65000, '1x1 malam'),
(8, 4, 11, 10, 3000, 30000, '2x1'),
(9, 5, 3, 15, 12000, 180000, '3x1 sesudah makan'),
(10, 5, 1, 10, 5000, 50000, '3x1 bila nyeri'),
(11, 6, 13, 10, 7500, 75000, '3x1 sesudah makan'),
(12, 6, 3, 15, 12000, 180000, '3x1'),
(13, 7, 6, 30, 9000, 270000, '1x1 pagi'),
(14, 7, 15, 30, 11000, 330000, '1x1'),
(15, 8, 2, 15, 8000, 120000, '3x1 sesudah makan'),
(16, 8, 5, 30, 7000, 210000, '1x1'),
(17, 9, 1, 10, 5000, 50000, '3x1'),
(18, 9, 14, 10, 18000, 180000, '2x1'),
(19, 10, 5, 10, 7000, 70000, '1x1 pagi'),
(20, 11, 7, 1, 14000, 14000, '3x1 sendok'),
(21, 11, 8, 1, 16000, 16000, '2x1'),
(22, 11, 1, 10, 5000, 50000, '3x1'),
(23, 12, 13, 10, 7500, 75000, '3x1 sesudah makan');

-- =====================================================
-- PENDAFTARAN CHECKUP
-- =====================================================
INSERT INTO `pendaftarancheckup` (
    `idpasien`, `idjadwal`, `tanggalperiksa`, `keluhan`,
    `status`, `catatanadmin`, `idkunjungan`, `tanggalpengajuan`
) VALUES
(1, 1, '2026-12-07', 'Batuk berdahak', 'Disetujui', 'Silakan datang tepat waktu', 11, '2026-12-05 09:15:00'),
(3, 2, '2026-12-08', 'Demam anak', 'Menunggu', NULL, NULL, '2026-12-06 10:30:00'),
(5, 10, '2026-12-10', 'Telinga terasa penuh', 'Menunggu', NULL, NULL, '2026-12-06 14:00:00'),
(9, 3, '2026-12-08', 'Nyeri ulu hati', 'Disetujui', 'Jadwal dikonfirmasi', NULL, '2026-12-04 08:00:00'),
(2, 4, '2026-12-09', 'Ruam di kulit', 'Ditolak', 'Dokter berhalangan, pilih jadwal lain', NULL, '2026-12-03 16:45:00'),
(3, 13, '2026-12-07', 'Nyeri gigi geraham', 'Disetujui', 'Silakan datang', 12, '2026-12-05 11:20:00'),
(8, 5, '2026-12-12', 'Gatal-gatal', 'Menunggu', NULL, NULL, '2026-12-07 07:50:00');

SET FOREIGN_KEY_CHECKS = 1;

-- Reset AUTO_INCREMENT biar rapi
ALTER TABLE `user` AUTO_INCREMENT = 4;
ALTER TABLE `pasien` AUTO_INCREMENT = 11;
ALTER TABLE `merk` AUTO_INCREMENT = 7;
ALTER TABLE `kategori` AUTO_INCREMENT = 7;
ALTER TABLE `obat` AUTO_INCREMENT = 16;
ALTER TABLE `dokter` AUTO_INCREMENT = 7;
ALTER TABLE `jadwaldokter` AUTO_INCREMENT = 15;
ALTER TABLE `kunjungan` AUTO_INCREMENT = 13;
ALTER TABLE `detilkunjungan` AUTO_INCREMENT = 24;
ALTER TABLE `pendaftarancheckup` AUTO_INCREMENT = 8;

SELECT 'Import data contoh berhasil.' AS status;
