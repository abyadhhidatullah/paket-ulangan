<?php
// =====================================================
// ALAT SEKALI PAKAI: membuat / memperbaiki akun login.
// - Hanya bisa dibuka dari komputer sendiri (localhost).
// - Otomatis memperbaiki kolom `password` jika terlalu pendek.
// - Memverifikasi hasilnya dengan password_verify().
// HAPUS FILE INI SETELAH LOGIN BERHASIL.
// =====================================================
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Akses ditolak. File ini hanya boleh dibuka dari localhost.');
}

$koneksi = require __DIR__ . '/koneksi.php';

$namauser = 'Abyadh';
$username = 'admin';
$password = 'abyadhpass';

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function baris(string $ikon, string $teks): void { echo "<p>{$ikon} {$teks}</p>"; }

echo '<!DOCTYPE html><meta charset="utf-8"><title>Buat User</title>'
   . '<body style="font-family:system-ui,Arial,sans-serif;max-width:720px;margin:30px auto;line-height:1.6">'
   . '<h2>Hasil</h2>';

try {
    // 1. Periksa kolom password. Hash bcrypt panjangnya 60 karakter.
    $kol = $koneksi->query("SHOW COLUMNS FROM `user` LIKE 'password'")->fetch_assoc();
    if (!$kol) {
        throw new RuntimeException("Kolom 'password' tidak ditemukan di tabel user.");
    }
    $tipe = strtolower($kol['Type']);
    $panjang = preg_match('/^(?:var)?char\((\d+)\)/', $tipe, $m) ? (int) $m[1] : null;
    if ($panjang === null || $panjang < 255) {
        $koneksi->query("ALTER TABLE `user` MODIFY `password` VARCHAR(255) NOT NULL");
        baris('🔧', 'Kolom <b>password</b> bertipe <code>' . h($kol['Type'])
            . '</code> (terlalu pendek untuk hash). Sudah diubah menjadi <code>VARCHAR(255)</code>.');
    } else {
        baris('✅', 'Kolom password sudah memadai: <code>' . h($kol['Type']) . '</code>.');
    }

    // 2. Buat / perbarui akun.
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $cek = $koneksi->prepare("SELECT iduser FROM `user` WHERE username = ?");
    $cek->bind_param("s", $username);
    $cek->execute();
    $ada = $cek->get_result()->num_rows > 0;
    $cek->close();

    if ($ada) {
        $stmt = $koneksi->prepare("UPDATE `user` SET password = ?, namauser = ? WHERE username = ?");
        $stmt->bind_param("sss", $hash, $namauser, $username);
        $aksi = 'password diperbarui';
    } else {
        $stmt = $koneksi->prepare(
            "INSERT INTO `user` (namauser, username, password, nohp, alamat, foto)
             VALUES (?, ?, ?, '', '', '')"
        );
        $stmt->bind_param("sss", $namauser, $username, $hash);
        $aksi = 'akun dibuat';
    }
    $stmt->execute();
    $stmt->close();

    // 3. Verifikasi: baca kembali dari database lalu cocokkan.
    $v = $koneksi->prepare("SELECT password FROM `user` WHERE username = ?");
    $v->bind_param("s", $username);
    $v->execute();
    $tersimpan = $v->get_result()->fetch_assoc()['password'] ?? '';
    $v->close();

    if ($tersimpan !== '' && password_verify($password, $tersimpan)) {
        baris('✅', 'Berhasil (' . h($aksi) . '). Username: <b>' . h($username)
            . '</b> | Password: <b>' . h($password) . '</b>. Verifikasi dari database: <b>COCOK</b>.');
    } else {
        baris('❌', 'Akun tersimpan tetapi verifikasi GAGAL (panjang hash di database: '
            . strlen($tersimpan) . ', seharusnya 60). Kirim pesan ini ke pembuat aplikasi.');
    }

    // 4. Daftar akun yang ada (untuk pemeriksaan).
    echo '<table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse">'
       . '<tr><th>ID</th><th>Username</th><th>Panjang hash</th><th>Status</th></tr>';
    foreach ($koneksi->query("SELECT iduser, username, LENGTH(password) AS p FROM `user` ORDER BY iduser") as $r) {
        $ok = ((int) $r['p'] === 60) ? 'OK' : 'TIDAK VALID (bukan hash bcrypt, reset password akun ini)';
        echo '<tr><td>' . (int) $r['iduser'] . '</td><td>' . h($r['username']) . '</td><td>'
           . (int) $r['p'] . '</td><td>' . $ok . '</td></tr>';
    }
    echo '</table>';
} catch (Throwable $e) {
    baris('❌', 'Gagal: ' . h($e->getMessage()));
}

$koneksi->close();
echo '<p><b>Selesai.</b> Silakan login, lalu <b>hapus file buatuser.php</b>.</p></body>';
