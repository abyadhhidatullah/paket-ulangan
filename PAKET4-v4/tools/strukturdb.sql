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
