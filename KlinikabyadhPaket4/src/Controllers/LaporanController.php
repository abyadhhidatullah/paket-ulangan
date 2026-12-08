<?php
namespace App\Controllers;

use mysqli;

class LaporanController
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    private function guard(): void
    {
        if (empty($_SESSION['iduser'])) {
            header('Location: index.php?module=auth&action=login');
            exit;
        }
    }

    private function rows(string $sql, string $types = '', array $params = []): array
    {
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return [];
        if ($types !== '') $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $data;
    }

    private function render(string $file, array $data = []): void
    {
        extract($data);
        require VIEW_PATH . $file;
    }

    private function laporanKunjungan(string $where, string $types, array $params): array
    {
        $rows = $this->rows(
            "SELECT k.*, p.namapasien, d.namadokter
             FROM kunjungan k
             JOIN pasien p ON p.idpasien=k.idpasien
             JOIN dokter d ON d.iddokter=k.iddokter
             $where ORDER BY k.tanggalkunjungan DESC, k.idkunjungan DESC",
            $types,
            $params
        );
        $ringkasan = ['total_kunjungan'=>count($rows), 'total_pendapatan'=>0, 'kunjungan_lunas'=>0];
        foreach ($rows as $row) {
            $ringkasan['total_pendapatan'] += (int)($row['totalkunjungan'] ?? 0);
            if (($row['statuspembayaran'] ?? '') === 'Lunas') $ringkasan['kunjungan_lunas']++;
        }
        return [$rows, $ringkasan];
    }

    public function laporanharian(): void
    {
        $this->guard();
        $tanggal = $_GET['tanggal'] ?? date('Y-m-d');
        [$rows, $ringkasan] = $this->laporanKunjungan('WHERE DATE(k.tanggalkunjungan)=?', 's', [$tanggal]);
        $this->render('laporan/laporanharian/index.php', compact('tanggal','rows','ringkasan'));
    }

    public function cetaklaporanharian(): void
    {
        $this->guard();
        $tanggal = $_GET['tanggal'] ?? date('Y-m-d');
        [$rows, $ringkasan] = $this->laporanKunjungan('WHERE DATE(k.tanggalkunjungan)=?', 's', [$tanggal]);
        $this->cetak('Laporan Harian '.$tanggal, $rows, $ringkasan);
    }

    public function laporanbulanan(): void
    {
        $this->guard();
        $bulan = $_GET['bulan'] ?? date('Y-m');
        [$rows, $ringkasan] = $this->laporanKunjungan("WHERE DATE_FORMAT(k.tanggalkunjungan,'%Y-%m')=?", 's', [$bulan]);
        $this->render('laporan/laporanbulanan/index.php', compact('bulan','rows','ringkasan'));
    }

    public function cetaklaporanbulanan(): void
    {
        $this->guard();
        $bulan = $_GET['bulan'] ?? date('Y-m');
        [$rows, $ringkasan] = $this->laporanKunjungan("WHERE DATE_FORMAT(k.tanggalkunjungan,'%Y-%m')=?", 's', [$bulan]);
        $this->cetak('Laporan Bulanan '.$bulan, $rows, $ringkasan);
    }

    public function laporantahunan(): void
    {
        $this->guard();
        $tahun = $_GET['tahun'] ?? date('Y');
        [$rows, $ringkasan] = $this->laporanKunjungan('WHERE YEAR(k.tanggalkunjungan)=?', 's', [$tahun]);
        $rekapBulanan = [];
        foreach ($rows as $row) {
            $m = (int)date('n', strtotime($row['tanggalkunjungan']));
            $rekapBulanan[$m] ??= ['jumlahkunjungan'=>0,'totalbiaya'=>0];
            $rekapBulanan[$m]['jumlahkunjungan']++;
            $rekapBulanan[$m]['totalbiaya'] += (int)$row['totalkunjungan'];
        }
        $this->render('laporan/laporantahunan/index.php', compact('tahun','rows','ringkasan','rekapBulanan'));
    }

    public function cetaklaporantahunan(): void
    {
        $this->guard();
        $tahun = $_GET['tahun'] ?? date('Y');
        [$rows, $ringkasan] = $this->laporanKunjungan('WHERE YEAR(k.tanggalkunjungan)=?', 's', [$tahun]);
        $this->cetak('Laporan Tahunan '.$tahun, $rows, $ringkasan);
    }

    public function laporanobat(): void
    {
        $this->guard();
        $tahun = (int)($_GET['tahun'] ?? date('Y'));
        $rows = $this->rows(
            "SELECT o.namaobat, SUM(d.jumlah) AS total_pemakaian,
                    COUNT(DISTINCT d.idkunjungan) AS total_transaksi,
                    SUM(d.subtotal) AS total_nilai_obat
             FROM detilkunjungan d JOIN obat o ON o.idobat=d.idobat
             JOIN kunjungan k ON k.idkunjungan=d.idkunjungan
             WHERE YEAR(k.tanggalkunjungan)=?
             GROUP BY o.idobat, o.namaobat ORDER BY total_pemakaian DESC",
            'i', [$tahun]
        );
        $ringkasanObat = ['total_jenis_obat'=>count($rows),'total_pemakaian'=>0,'total_transaksi'=>0,'total_nilai_obat'=>0];
        foreach ($rows as $r) {
            $ringkasanObat['total_pemakaian'] += (int)$r['total_pemakaian'];
            $ringkasanObat['total_transaksi'] += (int)$r['total_transaksi'];
            $ringkasanObat['total_nilai_obat'] += (int)$r['total_nilai_obat'];
        }
        $this->render('laporan/laporanobat/index.php', compact('tahun','rows','ringkasanObat'));
    }

    public function cetaklaporanobat(): void
    {
        $this->guard();
        $tahun = (int)($_GET['tahun'] ?? date('Y'));
        $rows = $this->rows(
            "SELECT o.namaobat, SUM(d.jumlah) AS total_pemakaian, SUM(d.subtotal) AS total_nilai_obat
             FROM detilkunjungan d JOIN obat o ON o.idobat=d.idobat
             JOIN kunjungan k ON k.idkunjungan=d.idkunjungan
             WHERE YEAR(k.tanggalkunjungan)=? GROUP BY o.idobat,o.namaobat",
            'i', [$tahun]
        );
        $this->cetak('Laporan Pemakaian Obat '.$tahun, $rows, []);
    }

    private function cetak(string $judul, array $rows, array $ringkasan): void
    {
        echo '<!doctype html><html lang="id"><meta charset="utf-8"><title>'.htmlspecialchars($judul).'</title>';
        echo '<style>body{font:14px Arial;margin:30px}table{border-collapse:collapse;width:100%}th,td{border:1px solid #bbb;padding:8px;text-align:left}th{background:#eee}@media print{button{display:none}}</style>';
        echo '<h2>Klinik Abaydh</h2><h3>'.htmlspecialchars($judul).'</h3>';
        echo '<p>Total data: '.count($rows).'</p><button onclick="window.print()">Cetak</button>';
        echo '<table><thead><tr><th>No</th><th>Pasien/Obat</th><th>Tanggal</th><th>Dokter/Jumlah</th><th>Total</th><th>Status</th></tr></thead><tbody>';
        foreach ($rows as $i=>$r) {
            echo '<tr><td>'.($i+1).'</td><td>'.htmlspecialchars((string)($r['namapasien'] ?? $r['namaobat'] ?? '-')).'</td>';
            echo '<td>'.htmlspecialchars((string)($r['tanggalkunjungan'] ?? '-')).'</td>';
            echo '<td>'.htmlspecialchars((string)($r['namadokter'] ?? $r['total_pemakaian'] ?? '-')).'</td>';
            echo '<td>Rp '.number_format((int)($r['totalkunjungan'] ?? $r['total_nilai_obat'] ?? 0),0,',','.').'</td>';
            echo '<td>'.htmlspecialchars((string)($r['statuspembayaran'] ?? '-')).'</td></tr>';
        }
        echo '</tbody></table></html>';
    }
}
