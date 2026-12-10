# KlinikAbyadh Paket 4

Aplikasi web ujian praktik PBO menggunakan PHP Native OOP, MySQLi, Composer PSR-4, MVC sederhana, dan Bootstrap 5 CDN.

## Persiapan
1. Jalankan Laragon (Apache dan MySQL).
2. Buka phpMyAdmin.
3. Import file `tools/strukturdb.sql`. Database `klinikpaket4abyadh` dan 10 tabel akan dibuat.
   Lalu import juga `tools/datacontoh.sql` untuk mengisi data contoh semua tabel.
4. Simpan folder `klinikabyadhpaket4` di `C:\laragon\www\`.
5. Buka Terminal/CMD pada folder project, jalankan:
   ```bash
   composer dump-autoload
   ```
6. Pastikan konfigurasi database pada `koneksi.php` sesuai Laragon:
   - host: `localhost`
   - user: `root`
   - password: kosong
   - database: `klinikpaket4abyadh`
7. Buka:
   `http://localhost/klinikabyadhpaket4/`
8. Buat akun awal dengan membuka:
   `http://localhost/klinikabyadhpaket4/buatuser.php`
   Akun contoh (otomatis ada jika `datacontoh.sql` diimport; `buatuser.php` opsional): `abyadhuser` / `abyadhuser`, `abyadh` / `abyadh`, `admin` / `admin`. Jika memakai `buatuser.php` (hanya bisa dibuka dari localhost), akun yang dibuat/diperbarui: `admin` / `abyadhpass`; skrip ini juga memperbaiki kolom `password` yang terlalu pendek dan memverifikasi hasilnya.
9. Setelah akun berhasil dibuat, hapus `buatuser.php` demi keamanan.

## Catatan
- Aplikasi ini adalah website PHP, bukan APK Android.
- Pasien tidak login pada Paket 4; autentikasi menggunakan tabel `user`.
- Struktur database mengikuti SQL Paket 4 yang berisi 10 tabel.
- Bootstrap dan Bootstrap Icons dimuat melalui CDN sehingga browser perlu koneksi internet untuk tampilan CDN.
- Folder `vendor/` dibuat oleh Composer dan tidak disertakan dalam ZIP.
- Jika project diletakkan pada subfolder Laragon yang berbeda, sesuaikan URL localhost.

## Modul
Landing page, autentikasi, dashboard, user, pasien, merk, kategori, obat, dokter, jadwal dokter, kunjungan, detail kunjungan, pendaftaran checkup, dan laporan.
