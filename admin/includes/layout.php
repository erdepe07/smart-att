<?php
// Kerangka halaman (sidebar + topbar) untuk semua halaman setelah login.

function icon(string $name): string {
    static $p = [
        'dash'     => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'users'    => '<path d="M17 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M21 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        'pin'      => '<path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'wallet'   => '<path d="M3 7a2 2 0 0 1 2-2h13v4"/><path d="M3 7v11a2 2 0 0 0 2 2h14a1 1 0 0 0 1-1v-3"/><path d="M21 11v4h-4a2 2 0 0 1 0-4h4z"/>',
        'radio'    => '<path d="M4.9 19.1a10 10 0 0 1 0-14.2"/><path d="M7.8 16.2a6 6 0 0 1 0-8.4"/><circle cx="12" cy="12" r="2"/><path d="M16.2 7.8a6 6 0 0 1 0 8.4"/><path d="M19.1 4.9a10 10 0 0 1 0 14.2"/>',
        'menu'     => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5M12 15V3"/>',
        'edit'     => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'x'        => '<path d="M18 6L6 18M6 6l12 12"/>',
        'shield'   => '<path d="M12 3l8 3v6c0 4.5-3.2 8.2-8 9-4.8-.8-8-4.5-8-9V6l8-3z"/><path d="M9 12l2 2 4-4"/>',
        'timer'    => '<circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2M9 2h6M12 2v3"/>',
    ];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$name] ?? '') . '</svg>';
}

function page_start(string $title, string $active): void {
    global $conn;
    $admin = current_admin();

    $pendingLeave = 0;
    try {
        $pv = enum_pick(enum_values($conn, 'leave_requests', 'approval_status'), 'pending', 'pend');
        if ($pv !== null) {
            $pendingLeave = (int)db_val($conn, "SELECT COUNT(*) FROM leave_requests WHERE approval_status = ?", 's', [$pv]);
        }
    } catch (Throwable $t) {
        $pendingLeave = 0;
    }

    $nav = [
        ['index',     'Dashboard', 'dash',     'dashboard'],
        ['absensi',   'Absensi',   'clock',    'absensi'],
        ['karyawan',  'Karyawan',  'users',    'karyawan'],
        ['lokasi',    'Lokasi',    'pin',      'lokasi'],
        ['jam-kerja', 'Jam Kerja', 'timer',    'jamkerja'],
        ['cuti',      'Cuti',      'calendar', 'cuti'],
        ['slip-gaji', 'Slip Gaji', 'wallet',   'slip'],
        ['broadcast', 'Broadcast', 'radio',    'broadcast'],
        ['audit',     'Log Audit', 'shield',   'audit'],
    ];
    ?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · <?= e(ADMIN_APP_NAME) ?></title>
<link rel="icon" type="image/png" href="assets/favicon.png">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="app">
    <aside class="sidebar" id="sidebar">
        <div class="side-brand">
            <img class="brand-img" src="assets/logo-icon.png" alt="">
            <span>Smart <em>Att</em></span>
        </div>
        <nav>
            <?php foreach ($nav as $n): ?>
                <a href="<?= e($n[0]) ?>" class="<?= $active === $n[3] ? 'active' : '' ?>">
                    <?= icon($n[2]) ?><span><?= e($n[1]) ?></span>
                    <?php if ($n[3] === 'cuti' && $pendingLeave > 0): ?>
                        <b class="count"><?= $pendingLeave ?></b>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="side-user">
            <?php if (!empty($admin['foto'])): ?>
                <img src="<?= e($admin['foto']) ?>" alt="" class="avatar" onerror="this.replaceWith(Object.assign(document.createElement('span'),{className:'avatar ph',textContent:'<?= e(initials((string)($admin['full_name'] ?? ''))) ?>'}))">
            <?php else: ?>
                <span class="avatar ph"><?= e(initials((string)($admin['full_name'] ?? ''))) ?></span>
            <?php endif; ?>
            <div class="who">
                <b><?= e($admin['full_name'] ?? '') ?></b>
                <small><?= e($admin['employee_code'] ?? '') ?> &middot; <?= e($admin['department'] ?? '') ?></small>
            </div>
            <a href="logout" class="icon-btn" title="Keluar" aria-label="Keluar"><?= icon('logout') ?></a>
        </div>
    </aside>
    <div class="scrim" id="scrim"></div>

    <div class="main">
        <header class="topbar">
            <button type="button" class="icon-btn menu-btn" id="menu-btn" aria-label="Menu"><?= icon('menu') ?></button>
            <h1><?= e($title) ?></h1>
            <span class="today"><?= e(date('d') . ' ' . bulan_nama((int)date('n')) . ' ' . date('Y')) ?></span>
        </header>
        <main class="content">
            <?php foreach (flash_pull() as $f): ?>
                <div class="flash <?= e($f['t']) ?>" role="status"><?= e($f['m']) ?></div>
            <?php endforeach; ?>
<?php
}

function page_end(string $extraJs = ''): void {
    ?>
        </main>
    </div>
</div>
<script>
(function () {
    var body = document.body;
    var btn = document.getElementById('menu-btn');
    var scrim = document.getElementById('scrim');
    if (btn) btn.addEventListener('click', function () { body.classList.toggle('nav-open'); });
    if (scrim) scrim.addEventListener('click', function () { body.classList.remove('nav-open'); });

    document.querySelectorAll('form[data-confirm]').forEach(function (f) {
        f.addEventListener('submit', function (ev) {
            if (!confirm(f.getAttribute('data-confirm'))) ev.preventDefault();
        });
    });
    document.querySelectorAll('dialog').forEach(function (d) {
        d.addEventListener('click', function (ev) { if (ev.target === d) d.close(); });
        d.querySelectorAll('[data-close]').forEach(function (b) {
            b.addEventListener('click', function () { d.close(); });
        });
    });
})();
<?= $extraJs ?>
</script>
</body>
</html>
<?php
}