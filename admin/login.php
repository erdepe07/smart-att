<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    header('Location: index');
    exit;
}

$error = '';
$identifier = '';
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

// Pembatasan percobaan login: disimpan di database (per akun dan per IP),
// jadi tidak bisa dilewati dengan membuang cookie/session.
$locked = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $locked = login_is_locked($conn, trim((string)($_POST['identifier'] ?? '')), $ip);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim((string)($_POST['identifier'] ?? ''));
    $password   = (string)($_POST['password'] ?? '');

    if (!csrf_check($_POST['csrf'] ?? null)) {
        $error = 'Sesi tidak valid, silakan muat ulang halaman.';
    } elseif ($locked) {
        $error = 'Terlalu banyak percobaan gagal. Coba lagi dalam beberapa menit.';
    } elseif ($identifier === '' || $password === '') {
        $error = 'Email/kode karyawan dan password wajib diisi.';
    } else {
        $stmt = $conn->prepare(
            "SELECT id, employee_code, full_name, email, foto_profile, password,
                    department, position, employee_type, is_active
             FROM employees
             WHERE email = ? OR employee_code = ?
             LIMIT 1"
        );
        $stmt->bind_param('ss', $identifier, $identifier);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        $stored = (string)($row['password'] ?? '');
        $valid  = $row && verify_password_value($password, $stored);

        if (!$valid) {
            login_record_failure($conn, $identifier, $ip);
            audit_write($conn, 'login', 'login', 'gagal', ['identifier' => mb_substr($identifier, 0, 100)], ['employee_id' => $row['id'] ?? null, 'full_name' => $row['full_name'] ?? null]);
            $error = 'Email/kode karyawan atau password salah.';
        } elseif ((int)$row['is_active'] !== 1) {
            $error = 'Akun karyawan tidak aktif.';
        } elseif (!in_array(strtoupper((string)$row['department']), array_map('strtoupper', ADMIN_ALLOWED_DEPARTMENTS), true)) {
            $error = 'Akun ini tidak memiliki akses ke panel admin.';
        } else {
            upgrade_password_hash($conn, (int)$row['id'], $password, $stored);
            login_clear_failures($conn, $identifier);
            session_regenerate_id(true);
            $_SESSION['admin'] = [
                'employee_id'   => (int)$row['id'],
                'employee_code' => (string)$row['employee_code'],
                'full_name'     => (string)$row['full_name'],
                'email'         => (string)$row['email'],
                'department'    => (string)$row['department'],
                'position'      => (string)$row['position'],
                'foto'          => foto_url($row['foto_profile'] ?? null),
            ];
            audit_write($conn, 'login', 'login', 'berhasil', [], $_SESSION['admin']);
            header('Location: index');
            exit;
        }
    }
}
?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk · <?= e(ADMIN_APP_NAME) ?></title>
<link rel="icon" type="image/png" href="assets/favicon.png">
<link rel="stylesheet" href="assets/login.css">
</head>
<body class="login-page">

<div class="bg-deco" aria-hidden="true">
    <i class="ring"></i><i class="dot-a"></i><i class="dot-b"></i><i class="block"></i><i class="plus"></i>
    <i class="bars"><b></b><b></b><b></b><b></b></i>
</div>

<div class="login-shell">

    <section class="hero" aria-label="Ringkasan">
        <div class="logo">
            <img class="brand-img" src="assets/logo-icon.png" alt="">
            <span class="logo-name">Smart <em>Att</em></span>
        </div>

        <h1>Pantau kehadiran tim <span>tepat waktu</span>, dari satu panel.</h1>

        <div class="stage">
            <div class="chip c1">
                <span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg></span>
                <span>Lokasi absen<small>Terverifikasi</small></span>
            </div>

            <div class="phone">
                <span class="notch"></span>
                <span class="label">Presensi</span>
                <svg class="clock" viewBox="0 0 200 200" role="img" aria-label="Jam analog">
                    <circle class="face" cx="100" cy="100" r="94"/>
                    <?php for ($i = 0; $i < 12; $i++): $major = ($i % 3 === 0); ?>
                        <line class="tick<?= $major ? ' major' : '' ?>" x1="100" y1="<?= $major ? 18 : 16 ?>" x2="100" y2="<?= $major ? 34 : 26 ?>" transform="rotate(<?= $i * 30 ?> 100 100)"/>
                    <?php endfor; ?>
                    <line id="hand-h" class="h" x1="100" y1="106" x2="100" y2="62"/>
                    <line id="hand-m" class="m" x1="100" y1="108" x2="100" y2="40"/>
                    <line id="hand-s" class="s" x1="100" y1="116" x2="100" y2="30"/>
                    <circle class="pin" cx="100" cy="100" r="7"/>
                </svg>
                <div class="digital"><span id="clock-digital">--:--:--</span> <small>WIB</small></div>
                <div class="date" id="clock-date">&nbsp;</div>
                <span class="pill">Hadir</span>
            </div>

            <div class="chip c2">
                <span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M21 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/></svg></span>
                <span>Karyawan<small>Terpantau real-time</small></span>
            </div>
        </div>

        <div class="note">
            <b>Terhubung dengan aplikasi mobile</b>
            Data kehadiran, lokasi, dan cuti karyawan dikelola dari satu tempat.
        </div>
    </section>

    <main class="panel">
        <img class="brand-img lg" src="assets/logo-icon.png" alt="<?= e(ADMIN_APP_NAME) ?>">
        <h2>Selamat datang kembali</h2>
        <p class="sub">Smart Attendance &middot; masuk untuk mengelola absensi karyawan</p>

        <?php if ($error): ?>
            <div class="alert" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" autocomplete="on" novalidate>
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

            <label for="identifier">Email atau kode karyawan</label>
            <div class="field">
                <input id="identifier" name="identifier" type="text" value="<?= e($identifier) ?>" autocomplete="username" required autofocus>
            </div>

            <label for="password">Password</label>
            <div class="field has-toggle">
                <input id="password" name="password" type="password" autocomplete="current-password" required>
                <button type="button" class="toggle" id="toggle-pass" aria-label="Tampilkan password" aria-pressed="false">
                    <svg class="on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg class="off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.9 17.9A10.9 10.9 0 0 1 12 19C5 19 1 12 1 12a18.5 18.5 0 0 1 5.1-5.9M9.9 5.2A10.7 10.7 0 0 1 12 5c7 0 11 7 11 7a18.6 18.6 0 0 1-2.2 3.2M14.1 14.1a3 3 0 1 1-4.2-4.2"/><path d="M1 1l22 22"/></svg>
                </button>
            </div>

            <button type="submit" class="submit" <?= $locked ? 'disabled' : '' ?>>Masuk</button>
        </form>

        <p class="hint">Hanya untuk akun dengan akses admin.</p>

        <?php
        $apkOk = is_file(APK_PATH);
        $apkSize = $apkOk ? filesize(APK_PATH) : 0;
        $apkInfo = [];
        if ($apkOk) {
            if (APK_VERSION !== '') $apkInfo[] = 'v' . APK_VERSION;
            $apkInfo[] = number_format($apkSize / 1048576, 1, ',', '.') . ' MB';
            $apkInfo[] = 'diperbarui ' . tgl(date('Y-m-d', (int)filemtime(APK_PATH)));
        }
        ?>
        <div class="apk-wrap">
            <span class="apk-label">Karyawan? Pasang aplikasi absensi</span>
            <?php if ($apkOk): ?>
                <a class="apk-btn" href="download-apk">
                    <span class="apk-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M12 7v7m0 0l-3-3m3 3l3-3M10.5 18h3"/></svg></span>
                    <span class="apk-txt"><b>Unduh APK Android</b><small><?= e(implode(' · ', $apkInfo)) ?></small></span>
                </a>
            <?php else: ?>
                <span class="apk-btn off" aria-disabled="true">
                    <span class="apk-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M12 7v7m0 0l-3-3m3 3l3-3M10.5 18h3"/></svg></span>
                    <span class="apk-txt"><b>APK belum tersedia</b><small>File belum diunggah ke server</small></span>
                </span>
            <?php endif; ?>
        </div>
    </main>
</div>

<div class="foot">&copy; <?= date('Y') ?> <?= e(ADMIN_APP_NAME) ?></div>

<script>
(function () {
    // Tampilkan / sembunyikan password
    var input = document.getElementById('password');
    var btn = document.getElementById('toggle-pass');
    btn.addEventListener('click', function () {
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-pressed', show ? 'true' : 'false');
        btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
        input.focus();
    });

    // Jam analog + digital (WIB)
    var TZ = 'Asia/Jakarta';
    var hH = document.getElementById('hand-h');
    var hM = document.getElementById('hand-m');
    var hS = document.getElementById('hand-s');
    var dig = document.getElementById('clock-digital');
    var dat = document.getElementById('clock-date');
    var fmt = new Intl.DateTimeFormat('en-GB', {
        timeZone: TZ, hour12: false, hour: '2-digit', minute: '2-digit', second: '2-digit'
    });
    var dateFmt = new Intl.DateTimeFormat('id-ID', {
        timeZone: TZ, weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'
    });
    function rot(el, deg) { el.setAttribute('transform', 'rotate(' + deg + ' 100 100)'); }
    function tick() {
        var now = new Date();
        var p = {};
        fmt.formatToParts(now).forEach(function (x) { p[x.type] = x.value; });
        var h = parseInt(p.hour, 10) % 12, m = parseInt(p.minute, 10), s = parseInt(p.second, 10);
        var sm = s + now.getMilliseconds() / 1000;
        rot(hS, sm * 6);
        rot(hM, (m + sm / 60) * 6);
        rot(hH, (h + m / 60) * 30);
        dig.textContent = p.hour + ':' + p.minute + ':' + p.second;
        dat.textContent = dateFmt.format(now);
        requestAnimationFrame(tick);
    }
    tick();
})();
</script>
</body>
</html>
