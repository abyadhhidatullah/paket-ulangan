<?php
namespace App\Controllers;

use App\Models\User;

class AuthController
{
    // Batas percobaan login gagal sebelum dikunci sementara.
    private const MAKS_PERCOBAAN = 5;
    // Lama penguncian sementara (detik).
    private const DURASI_KUNCI = 60;
    // Hash cadangan agar waktu proses sama baik username ada maupun tidak
    // (mencegah penebakan username lewat selisih waktu respons).
    private const HASH_CADANGAN = '$2y$10$w.hE.2GkIvNoWiHdIRJz1upQHUTRxKtCjJJkdPGrid2zClAM1MCem';

    private User $userModel;

    public function __construct(User $userModel)
    {
        $this->userModel = $userModel;
    }

    /**
     * Menampilkan halaman login dan memproses autentikasi pengguna.
     */
    public function login(): void
    {
        // Jika pengguna sudah login, arahkan ke dashboard.
        if (!empty($_SESSION['iduser'])) {
            header('Location: index.php?module=dashboard');
            exit;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->prosesLogin();
            return;
        }

        // Tampilkan halaman login.
        require VIEW_PATH . '/Auth/login.php';
    }

    /**
     * Memproses form login.
     */
    private function prosesLogin(): void
    {
        // Validasi token CSRF. Dicek langsung di sini (tanpa exit bawaan)
        // supaya pengguna mendapat pesan yang ramah saat sesi kedaluwarsa.
        $token = (string) ($_POST['csrf_token'] ?? '');
        if (
            empty($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            $this->gagal('warning', 'Sesi formulir telah berakhir. Silakan coba masuk kembali.');
        }

        // Tolak jika sedang dikunci sementara.
        $sisa = max(0, (int) ($_SESSION['login_lock_until'] ?? 0) - time());
        if ($sisa > 0) {
            $this->gagal(
                'warning',
                "Terlalu banyak percobaan gagal. Coba lagi dalam {$sisa} detik."
            );
        }

        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        // Validasi input.
        if ($username === '' || $password === '') {
            $this->gagal('danger', 'Username dan password wajib diisi.', $username);
        }
        if (mb_strlen($username) > 50 || strlen($password) > 255) {
            $this->gagal('danger', 'Username atau password salah.', $username);
        }

        // Cari pengguna lalu verifikasi password.
        // password_verify selalu dijalankan agar waktu respons konsisten.
        $user  = $this->userModel->getByUsername($username);
        $hash  = $user['password'] ?? self::HASH_CADANGAN;
        $cocok = password_verify($password, $hash);

        if ($user === null || !$cocok) {
            $this->catatDebug(
                $user === null
                    ? "username '{$username}' tidak ditemukan di tabel user"
                    : "password tidak cocok untuk '{$username}' (panjang hash di database: "
                        . strlen($user['password']) . ", seharusnya 60)"
            );
            if ($this->catatGagal()) {
                $this->gagal(
                    'warning',
                    'Terlalu banyak percobaan gagal. Coba lagi dalam ' . self::DURASI_KUNCI . ' detik.',
                    $username
                );
            }
            $this->gagal('danger', 'Username atau password salah.', $username);
        }

        // Login berhasil: bersihkan penghitung percobaan.
        unset($_SESSION['login_attempts'], $_SESSION['login_lock_until'], $_SESSION['login_old']);

        // Perbarui hash jika algoritma default PHP sudah berubah.
        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $this->userModel->updatePassword(
                (int) $user['iduser'],
                password_hash($password, PASSWORD_DEFAULT)
            );
        }

        // Perbarui ID session dan token CSRF untuk keamanan.
        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);

        // Simpan informasi pengguna ke session.
        $_SESSION['iduser']   = (int) $user['iduser'];
        $_SESSION['namauser'] = $user['namauser'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['foto']     = $user['foto'] ?? null;

        header('Location: index.php?module=dashboard');
        exit;
    }

    /**
     * Mencatat percobaan gagal dan mengunci sementara jika melewati batas.
     * Catatan: berbasis session, sehingga cukup sebagai pengaman dasar.
     */
    private function catatGagal(): bool
    {
        $_SESSION['login_attempts'] = (int) ($_SESSION['login_attempts'] ?? 0) + 1;

        if ($_SESSION['login_attempts'] >= self::MAKS_PERCOBAAN) {
            $_SESSION['login_lock_until'] = time() + self::DURASI_KUNCI;
            $_SESSION['login_attempts']   = 0;
            return true;
        }

        return false;
    }

    /**
     * Mencatat alasan login gagal ke log PHP, hanya saat APP_DEBUG aktif.
     * Alasan tidak pernah ditampilkan ke pengunjung.
     */
    private function catatDebug(string $alasan): void
    {
        if (defined('APP_DEBUG') && APP_DEBUG === true) {
            error_log('[KlinikAbyadh][Login] ' . preg_replace('/[\r\n]+/', ' ', $alasan));
        }
    }

    /**
     * Menyimpan pesan, mengingat username yang diketik, lalu kembali ke login.
     */
    private function gagal(string $tipe, string $pesan, string $username = ''): void
    {
        if ($username !== '') {
            $_SESSION['login_old'] = mb_substr($username, 0, 50);
        }
        setFlash($tipe, $pesan);
        header('Location: index.php?module=auth&action=login');
        exit;
    }

    /**
     * Mengakhiri session pengguna.
     */
    public function logout(): void
    {
        // Logout hanya boleh dilakukan melalui POST.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            exit('Metode tidak diizinkan.');
        }

        // Validasi token CSRF.
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            exit('Token keamanan tidak valid.');
        }

        // Kosongkan seluruh data session.
        $_SESSION = [];

        // Hapus cookie session jika digunakan.
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        // Hancurkan session.
        session_destroy();

        // Kembali ke halaman login.
        header('Location: index.php?module=auth&action=login');
        exit;
    }
}
