<?php
// Koneksi ke database
$koneksi = require __DIR__ . '/koneksi.php';

// Data akun yang akan dibuat
$namauser = 'abyadh';
$username = 'abyadhuser';
$password = 'abyadhuser123';

// Periksa apakah username sudah digunakan
$stmt = $koneksi->prepare(
    "SELECT iduser FROM user WHERE username = ?"
);

$stmt->bind_param("s", $username);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "<h3>Username sudah terdaftar!</h3>";
    echo "<p>Akun abyadhuser tidak dibuat ulang.</p>";
    exit;
}

$stmt->close();

// Enkripsi password
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

// Simpan akun ke database
$stmt = $koneksi->prepare(
    "INSERT INTO user
    (namauser, username, password, nohp, alamat, foto)
    VALUES (?, ?, ?, '', '', '')"
);

$stmt->bind_param(
    "sss",
    $namauser,
    $username,
    $passwordHash
);

if ($stmt->execute()) {
    echo "<h2>Berhasil!</h2>";
    echo "<p>Akun pengguna berhasil dibuat.</p>";
    echo "<p>Username: <b>abyadhuser</b></p>";
    echo "<p>Password: <b>abyadhuser</b></p>";
} else {
    echo "<h3>Gagal membuat akun!</h3>";
    echo "<p>" . htmlspecialchars($stmt->error) . "</p>";
}

$stmt->close();
$koneksi->close();
?>
Untuk memanggilnya silahkan ketik di url : 
http://localhost/2026/6OOP/PAKET4/ buatuser.php atau 
http://localhost/2026/pathprojectkamu/buatuser.php

`
