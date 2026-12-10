<?php
$judul = 'Tambah Dokter';
$zona = 'user';
require_once __DIR__ . '/../component/header.php';
$flash = getFlash();
?>
<style>
body{background:#f4f6f9}
.dashboard-layout{display:flex;min-height:100vh;width:100%}
.dashboard-main{flex:1;min-width:0;display:flex;flex-direction:column}
.dashboard-content{flex:1;min-width:0;padding:25px;width:100%}
.page-heading{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;margin-bottom:22px}
.page-heading h4{font-weight:700;color:#333;margin-bottom:5px}
.page-heading p{color:#888;font-size:13px;margin-bottom:0}
.form-card{border:0;border-radius:12px;box-shadow:0 3px 12px rgba(0,0,0,.06);margin-bottom:22px}
.form-card .card-header{background:#fff;border-bottom:1px solid #eee;padding:17px 20px;font-weight:700}
.form-card .card-body{padding:25px}
.form-label{font-size:13px;font-weight:600;color:#444}
.form-control{font-size:13px}
.form-text{font-size:11px;color:#888}
.required{color:#dc3545}
.photo-preview,.photo-placeholder{width:130px;height:130px;border-radius:10px}
.photo-preview{object-fit:cover;border:1px solid #dee2e6}
.photo-placeholder{border:1px dashed #adb5bd;background:#f8f9fa;display:flex;align-items:center;justify-content:center;flex-direction:column;color:#999;font-size:12px}
@media(max-width:768px){.dashboard-content{padding:15px}.form-card .card-body{padding:18px}}
</style>
<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../component/user/sidebar.php'; ?>
    <main class="dashboard-main">
        <?php require_once __DIR__ . '/../component/user/navbar.php'; ?>
        <div class="dashboard-content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show">
                    <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endif; ?>
            <div class="page-heading">
                <div>
                    <h4><i class="bi bi-person-plus text-primary me-2"></i>Tambah Dokter</h4>
                    <p>Masukkan informasi dokter baru Klinik Abyadh.</p>
                </div>
                <a href="index.php?module=dokter&action=index" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i>Kembali
                </a>
            </div>
            <div class="card form-card">
                <div class="card-header"><i class="bi bi-person-vcard text-primary me-2"></i>Form Data Dokter</div>
                <div class="card-body">
                    <form action="index.php?module=dokter&action=store" method="POST" enctype="multipart/form-data" id="formDokter">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="namadokter" class="form-label">Nama Lengkap <span class="required">*</span></label>
                                <input type="text" name="namadokter" id="namadokter" class="form-control" maxlength="100" required autocomplete="name" placeholder="Masukkan nama dokter">
                            </div>
                            <div class="col-md-6">
                                <label for="spesialis" class="form-label">Spesialis</label>
                                <input type="text" name="spesialis" id="spesialis" class="form-control" maxlength="100" placeholder="Contoh: Dokter Umum">
                            </div>
                            <div class="col-md-6">
                                <label for="nohp" class="form-label">Nomor HP</label>
                                <input type="tel" name="nohp" id="nohp" class="form-control" maxlength="15" placeholder="Masukkan nomor HP">
                            </div>
                            <div class="col-md-6">
                                <label for="foto" class="form-label">Foto Dokter</label>
                                <input type="file" name="foto" id="foto" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                                <div class="form-text">Format JPG, PNG, atau WEBP. Maksimal 2 MB.</div>
                            </div>
                            <div class="col-12">
                                <label for="alamat" class="form-label">Alamat</label>
                                <textarea name="alamat" id="alamat" class="form-control" rows="3" placeholder="Masukkan alamat dokter"></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label d-block">Pratinjau Foto</label>
                                <img id="previewFoto" class="photo-preview d-none" alt="Pratinjau foto dokter">
                                <div id="placeholderFoto" class="photo-placeholder">
                                    <i class="bi bi-person-circle fs-2 mb-1"></i>Belum ada foto
                                </div>
                            </div>
                        </div>
                        <hr class="my-4">
                        <div class="d-flex flex-wrap justify-content-end gap-2">
                            <a href="index.php?module=dokter&action=index" class="btn btn-light border">Batal</a>
                            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Dokter</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>
</div>
<script>
document.getElementById('foto')?.addEventListener('change', function () {
    const file = this.files && this.files[0];
    const preview = document.getElementById('previewFoto');
    const placeholder = document.getElementById('placeholderFoto');
    if (!file) { preview.src = ''; preview.classList.add('d-none'); placeholder.classList.remove('d-none'); return; }
    if (!['image/jpeg','image/png','image/webp'].includes(file.type) || file.size > 2 * 1024 * 1024) {
        alert('Pilih foto JPG, PNG, atau WEBP dengan ukuran maksimal 2 MB.');
        this.value = ''; preview.src = ''; preview.classList.add('d-none'); placeholder.classList.remove('d-none'); return;
    }
    preview.src = URL.createObjectURL(file);
    preview.classList.remove('d-none');
    placeholder.classList.add('d-none');
});
</script>
<?php require_once __DIR__ . '/../component/footerjs.php'; ?>
