<?php
// =====================================================
// HALAMAN LOGIN - KLINIK ABYADH
// Halaman mandiri (tanpa navbar/footer landing) agar fokus.
// =====================================================
$flash = getFlash();

// Username terakhir yang diketik (dipertahankan saat login gagal).
$usernameLama = (string) ($_SESSION['login_old'] ?? '');
unset($_SESSION['login_old']);

// Sisa waktu kunci sementara (detik) setelah terlalu banyak percobaan.
$sisaKunci = max(0, (int) ($_SESSION['login_lock_until'] ?? 0) - time());

// Hanya tipe alert yang dikenal yang boleh dipakai sebagai class.
$tipeAlert = ['success', 'danger', 'warning', 'info'];
$ikonAlert = [
    'success' => 'bi-check-circle-fill',
    'danger'  => 'bi-exclamation-octagon-fill',
    'warning' => 'bi-exclamation-triangle-fill',
    'info'    => 'bi-info-circle-fill',
];
if ($flash && !in_array($flash['type'], $tipeAlert, true)) {
    $flash['type'] = 'info';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <meta name="robots" content="noindex">
    <title>Masuk | <?= htmlspecialchars(APP_NAME); ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root{
            --brand:#059669; --brand-dark:#047857; --brand-deep:#0f766e;
            --bg:#f6f8fb; --surface:#ffffff; --text:#0f172a; --muted:#64748b;
            --line:#e2e8f0; --field:#ffffff; --field-focus:rgba(5,150,105,.16);
            --danger:#dc2626;
        }
        @media (prefers-color-scheme:dark){
            :root{
                --bg:#0b1220; --surface:#0f1a2e; --text:#e8eef7; --muted:#94a3b8;
                --line:#1f2d45; --field:#0b1424; --field-focus:rgba(52,211,153,.22);
                --brand:#10b981; --brand-dark:#059669;
            }
        }
        *{box-sizing:border-box}
        html,body{height:100%}
        body{
            margin:0;font-family:'Inter',system-ui,-apple-system,'Segoe UI',Arial,sans-serif;
            font-size:15px;color:var(--text);background:var(--bg);
            -webkit-font-smoothing:antialiased;
        }

        .auth-shell{display:grid;grid-template-columns:1.05fr 1fr;min-height:100vh;min-height:100dvh}

        /* ---------- PANEL KIRI (BRAND) ---------- */
        .auth-aside{
            position:relative;overflow:hidden;color:#e2e8f0;
            display:flex;flex-direction:column;justify-content:space-between;
            padding:44px 56px;
            background:
                radial-gradient(900px 500px at 12% -10%,rgba(16,185,129,.38),transparent 60%),
                radial-gradient(700px 480px at 110% 110%,rgba(20,184,166,.28),transparent 55%),
                linear-gradient(160deg,#04201a 0%,#0b1f2e 55%,#0a1424 100%);
        }
        .auth-aside::before{
            content:"";position:absolute;inset:0;pointer-events:none;
            background-image:
                linear-gradient(rgba(255,255,255,.045) 1px,transparent 1px),
                linear-gradient(90deg,rgba(255,255,255,.045) 1px,transparent 1px);
            background-size:44px 44px;
            -webkit-mask-image:radial-gradient(ellipse at 30% 20%,#000 20%,transparent 75%);
                    mask-image:radial-gradient(ellipse at 30% 20%,#000 20%,transparent 75%);
        }
        .auth-aside > *{position:relative;z-index:1}
        .brand{display:flex;align-items:center;gap:12px;text-decoration:none;color:#fff}
        .brand img{width:42px;height:42px;object-fit:contain;border-radius:12px;background:rgba(255,255,255,.08);padding:4px}
        .brand-name{font-weight:800;letter-spacing:1.2px;font-size:18px;line-height:1}
        .brand-name span{color:#34d399}
        .chip{
            display:inline-flex;align-items:center;gap:8px;margin-bottom:22px;
            padding:6px 12px;border:1px solid rgba(52,211,153,.35);border-radius:999px;
            background:rgba(16,185,129,.10);color:#a7f3d0;
            font:500 12px/1 'JetBrains Mono',ui-monospace,monospace;letter-spacing:.2px;
        }
        .chip .dot{width:7px;height:7px;border-radius:50%;background:#34d399;box-shadow:0 0 0 4px rgba(52,211,153,.18)}
        .aside-title{font-size:clamp(28px,3.1vw,42px);line-height:1.15;font-weight:800;letter-spacing:-.8px;color:#fff;margin:0 0 14px}
        .aside-title em{font-style:normal;background:linear-gradient(90deg,#34d399,#5eead4);-webkit-background-clip:text;background-clip:text;color:transparent}
        .aside-text{max-width:460px;color:#b6c2d4;line-height:1.7;margin:0 0 30px}
        .feature-list{display:grid;gap:12px;max-width:460px;padding:0;margin:0;list-style:none}
        .feature-list li{
            display:flex;align-items:center;gap:14px;padding:13px 15px;
            border:1px solid rgba(255,255,255,.09);border-radius:14px;
            background:rgba(255,255,255,.045);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);
            transition:transform .25s ease,border-color .25s ease,background .25s ease;
        }
        .feature-list li:hover{transform:translateX(4px);border-color:rgba(52,211,153,.4);background:rgba(255,255,255,.07)}
        .feature-list .ico{
            flex:0 0 38px;height:38px;display:grid;place-items:center;border-radius:11px;
            background:linear-gradient(135deg,rgba(16,185,129,.30),rgba(20,184,166,.18));
            color:#6ee7b7;font-size:18px;
        }
        .feature-list strong{display:block;color:#f1f5f9;font-size:14px;font-weight:600}
        .feature-list small{color:#94a3b8;font-size:12.5px}
        .aside-foot{font-size:12.5px;color:#7c8aa0}

        /* ---------- PANEL KANAN (FORM) ---------- */
        .auth-main{display:flex;align-items:center;justify-content:center;padding:40px 24px;background:var(--bg)}
        .auth-card{width:100%;max-width:410px}
        .auth-card h1{font-size:28px;font-weight:800;letter-spacing:-.6px;margin:0 0 6px}
        .auth-card .lead{color:var(--muted);margin:0 0 26px;font-size:14.5px}

        .alert-box{
            display:flex;gap:11px;align-items:flex-start;padding:12px 14px;margin-bottom:20px;
            border-radius:12px;border:1px solid;font-size:13.5px;line-height:1.5;
            animation:slideIn .35s ease both;
        }
        .alert-box i{font-size:17px;margin-top:1px}
        .alert-box .msg{flex:1}
        .alert-box.danger{background:rgba(220,38,38,.08);border-color:rgba(220,38,38,.3);color:#b91c1c}
        .alert-box.success{background:rgba(5,150,105,.09);border-color:rgba(5,150,105,.3);color:#047857}
        .alert-box.warning{background:rgba(217,119,6,.09);border-color:rgba(217,119,6,.32);color:#b45309}
        .alert-box.info{background:rgba(37,99,235,.08);border-color:rgba(37,99,235,.28);color:#1d4ed8}
        @media (prefers-color-scheme:dark){
            .alert-box.danger{color:#fca5a5}.alert-box.success{color:#6ee7b7}
            .alert-box.warning{color:#fcd34d}.alert-box.info{color:#93c5fd}
        }
        @keyframes slideIn{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:none}}

        .field{margin-bottom:18px}
        .field label{display:block;font-size:13px;font-weight:600;margin-bottom:7px}
        .control{position:relative}
        .control > .lead-ico{
            position:absolute;left:14px;top:50%;transform:translateY(-50%);
            color:var(--muted);font-size:17px;pointer-events:none;transition:color .2s ease;
        }
        .control input{
            width:100%;height:50px;padding:0 14px 0 44px;font:inherit;color:var(--text);
            background:var(--field);border:1.5px solid var(--line);border-radius:12px;
            outline:none;transition:border-color .2s ease,box-shadow .2s ease;
        }
        .control input::placeholder{color:#94a3b8}
        .control input:hover{border-color:#cbd5e1}
        @media (prefers-color-scheme:dark){.control input:hover{border-color:#2c3f60}}
        .control input:focus{border-color:var(--brand);box-shadow:0 0 0 4px var(--field-focus)}
        .control:focus-within > .lead-ico{color:var(--brand)}
        .control.has-toggle input{padding-right:48px}
        .control.invalid input{border-color:var(--danger)}
        .control.invalid input:focus{box-shadow:0 0 0 4px rgba(220,38,38,.16)}
        .toggle-pass{
            position:absolute;right:6px;top:50%;transform:translateY(-50%);
            width:38px;height:38px;border:0;border-radius:9px;background:transparent;
            color:var(--muted);font-size:18px;display:grid;place-items:center;cursor:pointer;
            transition:background .2s ease,color .2s ease;
        }
        .toggle-pass:hover{background:rgba(100,116,139,.12);color:var(--text)}
        .toggle-pass:focus-visible{outline:2px solid var(--brand);outline-offset:1px}
        .hint{display:none;margin-top:7px;font-size:12.5px;color:var(--danger)}
        .control.invalid ~ .hint.err{display:block}
        .hint.caps{color:#b45309;align-items:center;gap:6px}
        .hint.caps.show{display:flex}
        @media (prefers-color-scheme:dark){.hint.caps{color:#fcd34d}}

        .btn-login{
            width:100%;height:52px;margin-top:6px;border:0;border-radius:12px;color:#fff;
            font:700 15px 'Inter',sans-serif;letter-spacing:.2px;cursor:pointer;
            display:flex;align-items:center;justify-content:center;gap:10px;
            background:linear-gradient(135deg,var(--brand),var(--brand-deep));
            box-shadow:0 10px 24px -8px rgba(5,150,105,.55);
            transition:transform .2s ease,box-shadow .2s ease,filter .2s ease;
        }
        .btn-login:hover:not(:disabled){transform:translateY(-2px);box-shadow:0 14px 28px -8px rgba(5,150,105,.6);filter:brightness(1.05)}
        .btn-login:active:not(:disabled){transform:scale(.985)}
        .btn-login:focus-visible{outline:3px solid var(--field-focus);outline-offset:3px}
        .btn-login:disabled{cursor:not-allowed;opacity:.72;box-shadow:none}
        .spinner{width:18px;height:18px;border:2.5px solid rgba(255,255,255,.4);border-top-color:#fff;border-radius:50%;animation:spin .7s linear infinite;display:none}
        .is-loading .spinner{display:block}
        @keyframes spin{to{transform:rotate(360deg)}}

        .divider{display:flex;align-items:center;gap:12px;margin:26px 0 18px;color:var(--muted);font-size:12px}
        .divider::before,.divider::after{content:"";flex:1;height:1px;background:var(--line)}
        .back-link{
            display:flex;align-items:center;justify-content:center;gap:8px;height:46px;
            border:1.5px solid var(--line);border-radius:12px;color:var(--text);
            font-weight:600;font-size:14px;text-decoration:none;transition:all .2s ease;
        }
        .back-link:hover{border-color:var(--brand);color:var(--brand);background:rgba(16,185,129,.06)}
        .copy{margin-top:26px;text-align:center;font-size:12px;color:var(--muted)}

        /* ---------- RESPONSIF ---------- */
        @media (max-width:991.98px){
            .auth-shell{grid-template-columns:1fr}
            .auth-aside{padding:26px 24px 30px}
            .auth-aside .aside-text,.auth-aside .feature-list,.auth-aside .aside-foot,.auth-aside .chip{display:none}
            .aside-title{font-size:23px;margin:22px 0 0}
            .auth-main{align-items:flex-start;padding:28px 20px 40px;margin-top:-18px;border-radius:22px 22px 0 0;position:relative;background:var(--bg)}
        }
        @media (max-width:420px){.auth-card h1{font-size:25px}.auth-main{padding-left:16px;padding-right:16px}}
        @media (prefers-reduced-motion:reduce){*,*::before,*::after{animation:none!important;transition:none!important}}
    </style>
</head>
<body>
<div class="auth-shell">

    <!-- ================= PANEL BRAND ================= -->
    <aside class="auth-aside">
        <a class="brand" href="index.php?module=landing&action=home" aria-label="Kembali ke beranda">
            <img src="assets/images/logo.png" alt="Logo Klinik Abyadh">
            <span class="brand-name"><span>KLINIK</span> ABYADH</span>
        </a>

        <div>
            <span class="chip"><span class="dot"></span>akses khusus staf klinik</span>
            <h2 class="aside-title">Kelola klinik dengan <em>rapi, cepat,</em> dan terpusat.</h2>
            <p class="aside-text">
                Satu sistem untuk data pasien, kunjungan, jadwal dokter, stok obat,
                hingga laporan klinik.
            </p>
            <ul class="feature-list">
                <li>
                    <span class="ico"><i class="bi bi-clipboard2-pulse"></i></span>
                    <span><strong>Pasien &amp; kunjungan</strong><small>Pendaftaran, pemeriksaan, dan riwayat.</small></span>
                </li>
                <li>
                    <span class="ico"><i class="bi bi-capsule-pill"></i></span>
                    <span><strong>Dokter &amp; obat</strong><small>Jadwal praktik, kategori, merk, dan stok.</small></span>
                </li>
                <li>
                    <span class="ico"><i class="bi bi-graph-up-arrow"></i></span>
                    <span><strong>Laporan</strong><small>Harian, bulanan, tahunan, dan laporan obat.</small></span>
                </li>
            </ul>
        </div>

        <div class="aside-foot">&copy; <?= date('Y'); ?> Klinik Abyadh</div>
    </aside>

    <!-- ================= PANEL FORM ================= -->
    <main class="auth-main">
        <div class="auth-card">
            <h1>Masuk ke akun</h1>
            <p class="lead">Gunakan username dan password yang terdaftar.</p>

            <?php if ($flash): ?>
                <div class="alert-box <?= htmlspecialchars($flash['type']); ?>" role="alert">
                    <i class="bi <?= $ikonAlert[$flash['type']]; ?>"></i>
                    <div class="msg"><?= htmlspecialchars($flash['message']); ?></div>
                </div>
            <?php endif; ?>

            <form id="formLogin"
                  action="index.php?module=auth&action=login"
                  method="POST"
                  novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()); ?>">

                <!-- USERNAME -->
                <div class="field">
                    <label for="username">Username</label>
                    <div class="control">
                        <i class="bi bi-person lead-ico"></i>
                        <input type="text" id="username" name="username"
                               value="<?= htmlspecialchars($usernameLama); ?>"
                               placeholder="Masukkan username"
                               maxlength="50"
                               autocomplete="username"
                               autocapitalize="none"
                               autocorrect="off"
                               spellcheck="false"
                               required>
                    </div>
                    <div class="hint err">Username wajib diisi.</div>
                </div>

                <!-- PASSWORD -->
                <div class="field">
                    <label for="password">Password</label>
                    <div class="control has-toggle">
                        <i class="bi bi-lock lead-ico"></i>
                        <input type="password" id="password" name="password"
                               placeholder="Masukkan password"
                               maxlength="255"
                               autocomplete="current-password"
                               required>
                        <button type="button" class="toggle-pass" id="togglePass"
                                aria-label="Tampilkan password" aria-pressed="false">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <div class="hint err">Password wajib diisi.</div>
                    <div class="hint caps" id="capsHint">
                        <i class="bi bi-capslock-fill"></i> Caps Lock sedang aktif.
                    </div>
                </div>

                <button type="submit" class="btn-login" id="btnLogin"
                        <?= $sisaKunci > 0 ? 'disabled' : ''; ?>
                        data-lock="<?= $sisaKunci; ?>">
                    <span class="spinner" aria-hidden="true"></span>
                    <i class="bi bi-box-arrow-in-right icon-go"></i>
                    <span id="btnText">Masuk</span>
                </button>
            </form>

            <div class="divider">atau</div>
            <a class="back-link" href="index.php?module=landing&action=home">
                <i class="bi bi-arrow-left"></i> Kembali ke beranda
            </a>

            <p class="copy">Lupa password? Hubungi administrator klinik.</p>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    var form = document.getElementById('formLogin');
    var user = document.getElementById('username');
    var pass = document.getElementById('password');
    var btn  = document.getElementById('btnLogin');
    var txt  = document.getElementById('btnText');
    var tog  = document.getElementById('togglePass');
    var caps = document.getElementById('capsHint');

    // Fokus otomatis: ke password jika username sudah terisi.
    (user.value ? pass : user).focus();

    // Tampilkan / sembunyikan password.
    tog.addEventListener('click', function () {
        var show = pass.type === 'password';
        pass.type = show ? 'text' : 'password';
        tog.setAttribute('aria-pressed', show ? 'true' : 'false');
        tog.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
        tog.firstElementChild.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
        pass.focus();
    });

    // Peringatan Caps Lock.
    function cekCaps(e) {
        if (typeof e.getModifierState === 'function') {
            caps.classList.toggle('show', e.getModifierState('CapsLock'));
        }
    }
    pass.addEventListener('keydown', cekCaps);
    pass.addEventListener('keyup', cekCaps);
    pass.addEventListener('blur', function () { caps.classList.remove('show'); });

    // Validasi sederhana di sisi browser.
    function tandai(input) {
        var kosong = input.value.trim() === '';
        input.closest('.control').classList.toggle('invalid', kosong);
        return !kosong;
    }
    [user, pass].forEach(function (el) {
        el.addEventListener('input', function () {
            if (el.closest('.control').classList.contains('invalid')) { tandai(el); }
        });
    });

    function setLoading(on) {
        btn.disabled = on;
        btn.classList.toggle('is-loading', on);
        txt.textContent = on ? 'Memproses…' : 'Masuk';
    }

    form.addEventListener('submit', function (e) {
        var ok = tandai(user);
        ok = tandai(pass) && ok;
        if (!ok) {
            e.preventDefault();
            (user.value.trim() === '' ? user : pass).focus();
            return;
        }
        setLoading(true);
    });

    // Hitung mundur jika akun dikunci sementara.
    var sisa = parseInt(btn.getAttribute('data-lock'), 10) || 0;
    if (sisa > 0) {
        var timer = setInterval(function () {
            sisa--;
            if (sisa <= 0) {
                clearInterval(timer);
                btn.disabled = false;
                txt.textContent = 'Masuk';
            } else {
                txt.textContent = 'Coba lagi dalam ' + sisa + ' dtk';
            }
        }, 1000);
        txt.textContent = 'Coba lagi dalam ' + sisa + ' dtk';
    }

    // Tombol kembali normal saat halaman dipulihkan dari cache browser.
    window.addEventListener('pageshow', function (e) {
        if (e.persisted && sisa <= 0) { setLoading(false); }
    });
})();
</script>
</body>
</html>
