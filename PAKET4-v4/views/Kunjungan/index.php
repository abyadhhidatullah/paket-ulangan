<?php

$judul = 'Data Kunjungan';
$zona = 'user';

require_once __DIR__ . '/../component/header.php';

/**
 * Flash message.
 */
$flash = getFlash();

/**
 * Pastikan data kunjungan berbentuk array.
 */
$kunjungan = isset($kunjungan) && is_array($kunjungan)
    ? $kunjungan
    : [];

/**
 * Format rupiah.
 */
if (!function_exists('formatRupiahKunjungan')) {
    function formatRupiahKunjungan($angka): string
    {
        return 'Rp ' . number_format((float) $angka, 0, ',', '.');
    }
}

/**
 * Format tanggal.
 */
if (!function_exists('tanggalKunjungan')) {
    function tanggalKunjungan($tanggal): string
    {
        if (empty($tanggal)) {
            return '-';
        }

        $timestamp = strtotime($tanggal);

        return $timestamp !== false
            ? date('d-m-Y', $timestamp)
            : '-';
    }
}

/**
 * Potong teks agar tabel tetap rapi.
 */
if (!function_exists('ringkasTeksKunjungan')) {
    function ringkasTeksKunjungan($teks, int $panjang = 35): string
    {
        $teks = trim((string) $teks);

        if ($teks === '') {
            return '-';
        }

        return mb_strimwidth($teks, 0, $panjang, '...');
    }
}

?>

<style>
body{background:#f4f6f9}
.dashboard-layout{display:flex;min-height:100vh;width:100%}
.dashboard-main{flex:1;min-width:0;display:flex;flex-direction:column}
.dashboard-content{flex:1;min-width:0;padding:25px;width:100%}
.page-header{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;margin-bottom:25px}
.page-title{font-size:24px;font-weight:700;color:#212529;margin-bottom:5px}
.page-subtitle{color:#6c757d;font-size:14px;margin-bottom:0}
.card{border:none;border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,.05)}
.card-header{background:#fff;border-bottom:1px solid #eee;padding:18px 20px;border-radius:12px 12px 0 0!important}
.card-body{padding:20px}
.table{vertical-align:middle;margin-bottom:0}
.table thead th{background:#f8f9fa;color:#495057;font-size:12px;font-weight:700;text-transform:uppercase;white-space:nowrap;padding:14px 12px;border-bottom:1px solid #dee2e6}
.table tbody td{font-size:13px;padding:14px 12px}
.table tbody tr:hover{background:#f8faff}
.badge{font-weight:500;padding:7px 10px;font-size:11px}
.btn-action{min-width:30px;height:30px;display:inline-flex;align-items:center;justify-content:center;padding:0 8px;border-radius:7px}
.search-box{max-width:280px}
.table-responsive{border-radius:8px}
.empty-state{padding:45px 15px;text-align:center;color:#6c757d}
.empty-state i{font-size:42px;color:#adb5bd;margin-bottom:12px}
.action-buttons{display:flex;align-items:center;justify-content:center;gap:5px}
@media (max-width:768px){.dashboard-content{padding:15px}.page-title{font-size:20px}.page-header{align-items:flex-start}.search-box{max-width:100%;width:100%}}
</style>

<div class="dashboard-layout">

    <?php require_once __DIR__ . '/../component/user/sidebar.php'; ?>

    <div class="dashboard-main">

        <?php require_once __DIR__ . '/../component/user/navbar.php'; ?>

        <div class="dashboard-content">

            <!-- Header Halaman -->
            <div class="page-header">
                <div>
                    <h4 class="page-title">
                        <i class="bi bi-clipboard2-pulse text-primary me-2"></i>
                        Data Kunjungan
                    </h4>
                    <p class="page-subtitle">
                        Kelola pemeriksaan, obat, dan pembayaran kunjungan pasien.
                    </p>
                </div>
            </div>

            <!-- Flash Message -->
            <?php if ($flash): ?>
                <div class="alert alert-<?= htmlspecialchars($flash['type'] ?? 'info', ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($flash['message'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Card Data Kunjungan -->
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                        <div>
                            <h6 class="mb-1 fw-bold">
                                <i class="bi bi-table me-2 text-primary"></i>
                                Daftar Kunjungan Pasien
                            </h6>
                            <small class="text-muted">
                                Total <?= count($kunjungan) ?> data kunjungan
                            </small>
                        </div>
                        <div class="search-box">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white">
                                    <i class="bi bi-search"></i>
                                </span>
                                <input type="text"
                                       id="searchKunjungan"
                                       class="form-control"
                                       placeholder="Cari pasien atau dokter..."
                                       autocomplete="off">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <?php if (!empty($kunjungan)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover" id="tableKunjungan">
                                <thead>
                                    <tr>
                                        <th width="50">No.</th>
                                        <th>Pasien</th>
                                        <th>Dokter</th>
                                        <th>Tanggal</th>
                                        <th>Keluhan</th>
                                        <th>Diagnosis</th>
                                        <th>Total Biaya</th>
                                        <th>Pembayaran</th>
                                        <th>Kunjungan</th>
                                        <th width="190" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($kunjungan as $index => $item): ?>
                                        <?php
                                        $idkunjungan = (int) ($item['idkunjungan'] ?? 0);
                                        $idpasien = (int) ($item['idpasien'] ?? 0);
                                        $statusPembayaran = $item['statuspembayaran'] ?? 'Belum Bayar';
                                        $statusKunjungan = $item['statuskunjungan'] ?? 'Proses';
                                        $sudahLunas = $statusPembayaran === 'Lunas';
                                        $kunjunganSelesai = $statusKunjungan === 'Selesai';
                                        ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td>
                                                <div class="fw-semibold">
                                                    <?= htmlspecialchars($item['namapasien'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                                </div>
                                                <small class="text-muted">ID: <?= $idpasien ?></small>
                                            </td>
                                            <td>
                                                <div class="fw-semibold">
                                                    <?= htmlspecialchars($item['namadokter'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                                </div>
                                                <small class="text-muted">
                                                    <?= htmlspecialchars($item['spesialis'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                                </small>
                                            </td>
                                            <td class="text-nowrap">
                                                <?= tanggalKunjungan($item['tanggalkunjungan'] ?? '') ?>
                                            </td>
                                            <td>
                                                <span title="<?= htmlspecialchars($item['keluhan'] ?? '-', ENT_QUOTES, 'UTF-8') ?>">
                                                    <?= htmlspecialchars(ringkasTeksKunjungan($item['keluhan'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span title="<?= htmlspecialchars($item['diagnosis'] ?? '-', ENT_QUOTES, 'UTF-8') ?>">
                                                    <?= htmlspecialchars(ringkasTeksKunjungan($item['diagnosis'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            </td>
                                            <td class="text-nowrap fw-semibold">
                                                <?= formatRupiahKunjungan($item['totalkunjungan'] ?? 0) ?>
                                            </td>
                                            <td>
                                                <?php if ($sudahLunas): ?>
                                                    <span class="badge bg-success">
                                                        <i class="bi bi-check-circle me-1"></i>
                                                        Lunas
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning text-dark">
                                                        <i class="bi bi-clock me-1"></i>
                                                        Belum Bayar
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($kunjunganSelesai): ?>
                                                    <span class="badge bg-success">
                                                        <i class="bi bi-check-circle me-1"></i>
                                                        Selesai
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-info text-dark">
                                                        <i class="bi bi-arrow-repeat me-1"></i>
                                                        Proses
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center text-nowrap">
                                                <div class="action-buttons">
                                                    <?php if ($idkunjungan > 0): ?>
                                                        <?php if (!$sudahLunas): ?>
                                                            <a href="index.php?module=kunjungan&action=proses&id=<?= $idkunjungan ?>"
                                                               class="btn btn-sm btn-success btn-action"
                                                               title="Proses Pemeriksaan dan Pembayaran">
                                                                <i class="bi bi-cash-coin me-1"></i>
                                                                Bayar
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="badge bg-success">
                                                                <i class="bi bi-check-circle me-1"></i>
                                                                Lunas
                                                            </span>
                                                        <?php endif; ?>
                                                        <a href="index.php?module=kunjungan&action=show&id=<?= $idkunjungan ?>"
                                                           class="btn btn-sm btn-info text-white btn-action"
                                                           title="Detail Kunjungan">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                        <a href="index.php?module=kunjungan&action=edit&id=<?= $idkunjungan ?>"
                                                           class="btn btn-sm btn-warning text-dark btn-action"
                                                           title="Edit Kunjungan">
                                                            <i class="bi bi-pencil-square"></i>
                                                        </a>
                                                        <button type="button"
                                                                class="btn btn-sm btn-danger btn-action"
                                                                title="Hapus Kunjungan"
                                                                onclick="konfirmasiHapus(<?= $idkunjungan ?>)">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    <?php else: ?>
                                                        <span class="text-danger small">ID tidak valid</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div id="hasilPencarianKosong" class="empty-state d-none">
                            <i class="bi bi-search d-block"></i>
                            <h6 class="fw-bold text-dark">Data Tidak Ditemukan</h6>
                            <p class="mb-0">Tidak ada kunjungan yang sesuai dengan pencarian.</p>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="bi bi-clipboard2-x d-block"></i>
                            <h6 class="fw-bold text-dark">Belum Ada Data Kunjungan</h6>
                            <p class="mb-0">Belum ada data kunjungan pasien yang tersedia.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php require_once __DIR__ . '/../component/user/footer.php'; ?>

    </div>

</div>

<form id="formHapus"
      action="index.php?module=kunjungan&action=delete"
      method="POST"
      class="d-none">
    <input type="hidden"
           name="csrf_token"
           value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden"
           name="idkunjungan"
           id="idkunjunganHapus">
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('searchKunjungan');
    const table = document.getElementById('tableKunjungan');
    const emptySearch = document.getElementById('hasilPencarianKosong');

    if (searchInput && table) {
        searchInput.addEventListener('input', function () {
            const keyword = this.value.toLowerCase().trim();
            const rows = table.querySelectorAll('tbody tr');
            let jumlahTampil = 0;

            rows.forEach(function (row) {
                const text = row.textContent.toLowerCase();
                const cocok = text.includes(keyword);
                row.style.display = cocok ? '' : 'none';
                if (cocok) {
                    jumlahTampil++;
                }
            });

            if (emptySearch) {
                emptySearch.classList.toggle('d-none', jumlahTampil > 0);
                table.style.display = jumlahTampil > 0 ? '' : 'none';
            }
        });
    }
});

function konfirmasiHapus(id) {
    if (!Number.isInteger(id) || id <= 0) {
        alert('ID kunjungan tidak valid.');
        return;
    }

    if (confirm('Apakah Anda yakin ingin menghapus data kunjungan ini?')) {
        document.getElementById('idkunjunganHapus').value = id;
        document.getElementById('formHapus').submit();
    }
}
</script>

<?php require_once __DIR__ . '/../component/footerjs.php'; ?>
