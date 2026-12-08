<?php

namespace App\Controllers;

use App\Models\Pasien;

class PasienController
{
    private $pasien;

    public function __construct($koneksi)
    {
        $this->pasien = new Pasien($koneksi);
    }

    public function index()
    {
        $dataPasien = $this->pasien->tampil();
        require 'views/Pasien/index.php';
    }

    public function create()
    {
        require 'views/Pasien/create.php';
    }

    public function store()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            die("Akses tidak diizinkan.");
        }

        if (
            !isset($_FILES['foto']) ||
            $_FILES['foto']['error'] !== UPLOAD_ERR_OK
        ) {
            die("Foto pasien wajib diunggah.");
        }

        $file = $_FILES['foto'];
        $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $ekstensiDiizinkan = ['jpg', 'jpeg', 'png', 'webp'];

        if (!in_array($ekstensi, $ekstensiDiizinkan)) {
            die("Format foto harus JPG, JPEG, PNG, atau WEBP.");
        }

        if ($file['size'] > 2 * 1024 * 1024) {
            die("Ukuran foto maksimal 2 MB.");
        }

        $mime = mime_content_type($file['tmp_name']);
        $mimeDiizinkan = ['image/jpeg', 'image/png', 'image/webp'];

        if (!in_array($mime, $mimeDiizinkan)) {
            die("File yang diunggah bukan gambar yang valid.");
        }

        $namaFoto = uniqid('pasien_', true) . '.' . $ekstensi;
        $lokasiFoto = 'assets/images/pasien/' . $namaFoto;

        if (!move_uploaded_file($file['tmp_name'], $lokasiFoto)) {
            die("Gagal mengunggah foto.");
        }

        $data = [
            'namapasien' => trim($_POST['namapasien']),
            'username' => trim($_POST['username']),
            'password' => $_POST['password'],
            'usia' => (int) $_POST['usia'],
            'alergi' => trim($_POST['alergi']),
            'jeniskelamin' => $_POST['jeniskelamin'],
            'alamat' => trim($_POST['alamat']),
            'nohp' => trim($_POST['nohp']),
            'foto' => $namaFoto
        ];

        try {
            $hasil = $this->pasien->tambah($data);

            if ($hasil) {
                header("Location: index.php?module=pasien&action=index");
                exit;
            }

            if (file_exists($lokasiFoto)) {
                unlink($lokasiFoto);
            }

            die("Gagal menyimpan data pasien.");
        } catch (\Throwable $e) {
            if (file_exists($lokasiFoto)) {
                unlink($lokasiFoto);
            }
            die("Terjadi kesalahan: " . $e->getMessage());
        }
    }

    public function edit($id)
    {
        $pasien = $this->pasien->ambil($id);

        if (!$pasien) {
            die("Data pasien tidak ditemukan.");
        }

        require 'views/Pasien/edit.php';
    }

    public function update($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            die("Akses tidak diizinkan.");
        }

        $pasienLama = $this->pasien->ambil($id);

        if (!$pasienLama) {
            die("Data pasien tidak ditemukan.");
        }

        $namaFoto = $pasienLama['foto'];
        $fotoBaru = false;
        $lokasiFotoBaru = null;

        if (
            isset($_FILES['foto']) &&
            $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE
        ) {
            if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
                die("Gagal mengunggah foto.");
            }

            $file = $_FILES['foto'];
            $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $ekstensiDiizinkan = ['jpg', 'jpeg', 'png', 'webp'];

            if (!in_array($ekstensi, $ekstensiDiizinkan)) {
                die("Format foto harus JPG, JPEG, PNG, atau WEBP.");
            }

            if ($file['size'] > 2 * 1024 * 1024) {
                die("Ukuran foto maksimal 2 MB.");
            }

            $mime = mime_content_type($file['tmp_name']);
            $mimeDiizinkan = ['image/jpeg', 'image/png', 'image/webp'];

            if (!in_array($mime, $mimeDiizinkan)) {
                die("File yang diunggah bukan gambar yang valid.");
            }

            $namaFoto = uniqid('pasien_', true) . '.' . $ekstensi;
            $lokasiFotoBaru = 'assets/images/pasien/' . $namaFoto;

            if (!move_uploaded_file($file['tmp_name'], $lokasiFotoBaru)) {
                die("Gagal mengunggah foto baru.");
            }

            $fotoBaru = true;
        }

        $data = [
            'namapasien' => trim($_POST['namapasien']),
            'username' => trim($_POST['username']),
            'password' => $_POST['password'] ?? '',
            'usia' => (int) $_POST['usia'],
            'alergi' => trim($_POST['alergi']),
            'jeniskelamin' => $_POST['jeniskelamin'],
            'alamat' => trim($_POST['alamat']),
            'nohp' => trim($_POST['nohp']),
            'foto' => $namaFoto
        ];

        try {
            $hasil = $this->pasien->ubah($id, $data);

            if ($hasil) {
                if ($fotoBaru) {
                    $fotoLama = 'assets/images/pasien/' . $pasienLama['foto'];
                    if (file_exists($fotoLama)) {
                        unlink($fotoLama);
                    }
                }

                header("Location: index.php?module=pasien&action=index");
                exit;
            }

            if ($fotoBaru && file_exists($lokasiFotoBaru)) {
                unlink($lokasiFotoBaru);
            }

            die("Gagal memperbarui data pasien.");
        } catch (\Throwable $e) {
            if ($fotoBaru && file_exists($lokasiFotoBaru)) {
                unlink($lokasiFotoBaru);
            }
            die("Terjadi kesalahan: " . $e->getMessage());
        }
    }

    public function show($id)
    {
        $pasien = $this->pasien->ambil($id);

        if (!$pasien) {
            die("Data pasien tidak ditemukan.");
        }

        require 'views/Pasien/show.php';
    }

    public function delete($id)
    {
        try {
            $pasien = $this->pasien->ambil($id);

            if (!$pasien) {
                die("Data pasien tidak ditemukan.");
            }

            $hasil = $this->pasien->hapus($id);

            if ($hasil) {
                $foto = 'assets/images/pasien/' . $pasien['foto'];
                if (file_exists($foto)) {
                    unlink($foto);
                }

                header("Location: index.php?module=pasien&action=index");
                exit;
            }

            die("Gagal menghapus data pasien.");
        } catch (\mysqli_sql_exception $e) {
            die("Data pasien tidak dapat dihapus karena masih memiliki riwayat kunjungan. Hapus data kunjungan terlebih dahulu.");
        } catch (\Throwable $e) {
            die("Terjadi kesalahan: " . $e->getMessage());
        }
    }
}