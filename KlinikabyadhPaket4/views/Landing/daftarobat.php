<?php
$judul = 'Daftar Obat - Klinik abyadh';
$zona = 'public';
require_once __DIR__ . '/../component/header.php';
require_once __DIR__ . '/../component/landing/navbar.php';
?>
<style>
.hero{background:linear-gradient(120deg,#0d6efd,#084298);color:white;padding:45px 30px;border-radius:12px;margin-bottom:25px}
.section-title{font-weight:700;color:#084298}
.info-card{border:none;border-radius:10px;box-shadow:0 3px 12px rgba(0,0,0,0.08);transition:transform .2s ease,box-shadow .2s ease;height:100%}
.info-card:hover{transform:translateY(-5px);box-shadow:0 6px 18px rgba(0,0,0,0.13)}
.medicine-photo{width:100%;height:190px;object-fit:contain;background:#f8f9fa;border-radius:8px;padding:10px}
.medicine-placeholder{width:100%;height:190px;background:#f1f3f5;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#adb5bd;font-size:65px}
.price{color:#198754;font-size:18px;font-weight:700}
.section-space{margin-bottom:25px}
</style>
<div class="container-fluid px-3 px-md-4 py-4">
    <!-- HERO -->
    <section class="hero">
        <h2 class="fw-bold mb-2">
            <i class="bi bi-capsule me-2"></i>
            Daftar Obat
        </h2>
        <p class="mb-0">
            Informasi obat yang tersedia di Klinik abyadh.
        </p>
    </section>
    <!-- DAFTAR OBAT -->
    <div class="section-space">
        <div class="mb-4">
            <h4 class="section-title">Obat yang Tersedia</h4>
            <p class="text-muted mb-0">
                Pilih obat untuk melihat informasi lebih lengkap.
            </p>
        </div>
        <div class="row g-3">
            <?php if (!empty($obat)): ?>
                <?php foreach ($obat as $row): ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="card info-card p-2">
                            <div class="card-body p-2">
                                <!-- FOTO OBAT -->
                                <?php if (!empty($row['foto'])): ?>
                                    <img
                                        src="assets/images/obat/<?= htmlspecialchars(basename($row['foto'])) ?>"
                                        class="medicine-photo mb-3"
                                        alt="<?= htmlspecialchars($row['namaobat']) ?>"
                                    >
                                <?php else: ?>
                                    <div class="medicine-placeholder mb-3">
                                        <i class="bi bi-capsule"></i>
                                    </div>
                                <?php endif; ?>
                                <!-- INFORMASI OBAT -->
                                <h6 class="fw-bold mb-2">
                                    <?= htmlspecialchars($row['namaobat']) ?>
                                </h6>
                                <p class="text-muted small mb-1">
                                    <i class="bi bi-tag me-1"></i>
                                    <?= htmlspecialchars($row['namamerk'] ?? '-') ?>
                                </p>
                                <p class="text-muted small mb-2">
                                    <i class="bi bi-grid me-1"></i>
                                    <?= htmlspecialchars($row['namakategori'] ?? '-') ?>
                                </p>
                                <div class="price mb-2">
                                    Rp <?= number_format((int) $row['harga'], 0, ',', '.') ?>
                                </div>
                                <p class="small mb-3">
                                    <span class="badge bg-success">
                                        Stok: <?= (int) $row['stok'] ?>
                                    </span>
                                </p>
                                    <a
                                        href="index.php?module=landing&action=detilobat&id=<?= (int) $row['idobat'] ?>"
                                        class="btn btn-primary btn-sm w-100"
                                    >
                                        <i class="bi bi-eye me-1"></i>
                                        Detil Obat
                                    </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        Belum ada data obat yang tersedia.
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php
require_once __DIR__ . '/../component/landing/footer.php';
require_once __DIR__ . '/../component/footerjs.php';
?>
