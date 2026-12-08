-- =====================================================
-- DATABASE UJIAN PRAKTIK PBO PAKET 4
-- APLIKASI: RumahSakitabyadh
-- NAMA DATABASE: klinikpaket4abyadh
-- JUMLAH TABEL: 10
-- =====================================================

CREATE DATABASE IF NOT EXISTS klinikpaket4abyadh
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE klinikpaket4abyadh; 


-- =====================================================
-- 1. TABEL USER
-- Menyimpan akun pengguna/admin aplikasi
-- =====================================================

CREATE TABLE user (
    iduser INT AUTO_INCREMENT PRIMARY KEY,
    namauser VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nohp VARCHAR(15),
    alamat TEXT,
    foto VARCHAR(255)
) ENGINE=InnoDB;


-- =====================================================
-- 2. TABEL PASIEN
-- Menyimpan data pasien
-- Pasien tidak memiliki hak login pada Paket 4
-- =====================================================

CREATE TABLE pasien (
    idpasien INT AUTO_INCREMENT PRIMARY KEY,
    namapasien VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE,
    password VARCHAR(255),
    nohp VARCHAR(15),
    alamat TEXT,
    foto VARCHAR(255)
) ENGINE=InnoDB;


-- =====================================================
-- 3. TABEL MERK
-- Menyimpan data merk obat
-- =====================================================

CREATE TABLE merk (
    idmerk INT AUTO_INCREMENT PRIMARY KEY,
    namamerk VARCHAR(100) NOT NULL
) ENGINE=InnoDB;


-- =====================================================
-- 4. TABEL KATEGORI
-- Menyimpan kategori obat
-- =====================================================

CREATE TABLE kategori (
    idkategori INT AUTO_INCREMENT PRIMARY KEY,
    namakategori VARCHAR(100) NOT NULL
) ENGINE=InnoDB;


-- =====================================================
-- 5. TABEL OBAT
-- Menyimpan data obat
-- Berelasi dengan tabel merk dan kategori
-- =====================================================

CREATE TABLE obat (
    idobat INT AUTO_INCREMENT PRIMARY KEY,
    idmerk INT NOT NULL,
    idkategori INT NOT NULL,
    namaobat VARCHAR(100) NOT NULL,
    harga INT DEFAULT 0,
    tanggalstok DATE,
    stok INT DEFAULT 0,
    foto VARCHAR(255),

    CONSTRAINT fk_obat_merk
        FOREIGN KEY (idmerk)
        REFERENCES merk(idmerk)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_obat_kategori
        FOREIGN KEY (idkategori)
        REFERENCES kategori(idkategori)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;


-- =====================================================
-- 6. TABEL DOKTER
-- Menyimpan data dokter
-- =====================================================

CREATE TABLE dokter (
    iddokter INT AUTO_INCREMENT PRIMARY KEY,
    namadokter VARCHAR(100) NOT NULL,
    spesialis VARCHAR(100),
    nohp VARCHAR(15),
    alamat TEXT,
    foto VARCHAR(255)
) ENGINE=InnoDB;


-- =====================================================
-- 7. TABEL JADWALDOKTER
-- Menyimpan jadwal praktik dokter
-- Berelasi dengan tabel dokter
-- =====================================================

CREATE TABLE jadwaldokter (
    idjadwal INT AUTO_INCREMENT PRIMARY KEY,
    iddokter INT NOT NULL,
    haripraktik VARCHAR(15) NOT NULL,
    jam_mulai TIME NOT NULL,
    jam_selesai TIME NOT NULL,

    CONSTRAINT fk_jadwal_dokter
        FOREIGN KEY (iddokter)
        REFERENCES dokter(iddokter)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;


-- =====================================================
-- 8. TABEL KUNJUNGAN
-- Menyimpan transaksi kunjungan pasien
-- Berelasi dengan user, pasien, dokter, dan jadwal dokter
-- =====================================================

CREATE TABLE kunjungan (
    idkunjungan INT AUTO_INCREMENT PRIMARY KEY,
    iduser INT NOT NULL,
    idpasien INT NOT NULL,
    iddokter INT NOT NULL,
    idjadwal INT NOT NULL,
    tanggalkunjungan DATE NOT NULL,
    keluhan TEXT,
    diagnosis TEXT,
    totalkunjungan INT DEFAULT 0,
    jumlahbayar INT NOT NULL DEFAULT 0,
    kembalian INT NOT NULL DEFAULT 0,
    statuspembayaran ENUM('Belum Bayar', 'Lunas')
        NOT NULL DEFAULT 'Belum Bayar',
    statuskunjungan ENUM('Proses', 'Selesai')
        NOT NULL DEFAULT 'Proses',

    CONSTRAINT fk_kunjungan_user
        FOREIGN KEY (iduser)
        REFERENCES user(iduser)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_kunjungan_pasien
        FOREIGN KEY (idpasien)
        REFERENCES pasien(idpasien)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_kunjungan_dokter
        FOREIGN KEY (iddokter)
        REFERENCES dokter(iddokter)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_kunjungan_jadwal
        FOREIGN KEY (idjadwal)
        REFERENCES jadwaldokter(idjadwal)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;


-- =====================================================
-- 9. TABEL DETILKUNJUNGAN
-- Menyimpan rincian obat dalam suatu kunjungan
-- Berelasi dengan tabel kunjungan dan obat
-- =====================================================

CREATE TABLE detilkunjungan (
    iddetilkunjungan INT AUTO_INCREMENT PRIMARY KEY,
    idkunjungan INT NOT NULL,
    idobat INT NOT NULL,
    jumlah INT NOT NULL DEFAULT 1,
    harga INT NOT NULL DEFAULT 0,
    subtotal INT NOT NULL DEFAULT 0,
    aturanpakai VARCHAR(255),

    CONSTRAINT fk_detil_kunjungan
        FOREIGN KEY (idkunjungan)
        REFERENCES kunjungan(idkunjungan)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_detil_obat
        FOREIGN KEY (idobat)
        REFERENCES obat(idobat)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;


-- =====================================================
-- 10. TABEL PENDAFTARANCHECKUP
-- Menyimpan pengajuan pendaftaran checkup pasien
-- Berelasi dengan pasien, jadwal dokter, dan kunjungan
-- =====================================================

CREATE TABLE pendaftarancheckup (
    idpendaftaran INT AUTO_INCREMENT PRIMARY KEY,
    idpasien INT NOT NULL,
    idjadwal INT NOT NULL,
    idkunjungan INT UNIQUE,
    tanggalperiksa DATE NOT NULL,
    keluhan TEXT NOT NULL,
    status ENUM('Menunggu', 'Disetujui', 'Ditolak')
        NOT NULL DEFAULT 'Menunggu',
    catatanadmin TEXT,
    tanggalpengajuan DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_pendaftaran_pasien
        FOREIGN KEY (idpasien)
        REFERENCES pasien(idpasien)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_pendaftaran_jadwal
        FOREIGN KEY (idjadwal)
        REFERENCES jadwaldokter(idjadwal)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_pendaftaran_kunjungan
        FOREIGN KEY (idkunjungan)
        REFERENCES kunjungan(idkunjungan)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;


-- =====================================================
-- SELESAI
-- DATABASE KLINIKABYADHPAKET4 BERISI 10 TABEL
-- =====================================================

SHOW TABLES;
