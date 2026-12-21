<?php
// Kerangka halaman (sidebar + topbar) untuk semua halaman setelah login.

function icon(string $name): string {
    static $p = [
        'dash'     => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'users'    => '<path d="M17 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M21 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        'pin'      => '<path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'wallet'   => '<path d="M3 7a2 2 0 0 1 2-2h13v4"/><path d="M3 7v11a2 2 0 0 0 2 2h14a1 1 0 0 0 1-1v-3"/><path d="M21 11v4h-4a2 2 0 0 1 0-4h4z"/>',
        'menu'     => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5M12 15V3"/>',
        'edit'     => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'x'        => '<path d="M18 6L6 18M6 6l12 12"/>',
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
    ];
    ?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · <?= e(ADMIN_APP_NAME) ?></title>
<link rel="icon" type="image/png" href="assets/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=20261215b">
<style>
:root {
  --sa-canvas: #f3f7fc;
  --sa-surface: #ffffff;
  --sa-line: #dce7f3;
  --sa-ink: #0f172a;
  --sa-muted: #5c6f88;
  --sa-blue: #2563eb;
  --sa-cyan: #06b6d4;
  --sa-teal: #0d9488;
  --sa-emerald: #10b981;
  --sa-amber: #f59e0b;
  --sa-rose: #f43f5e;
}

body.sa-modern {
  margin: 0;
  font-family: "Plus Jakarta Sans", system-ui, -apple-system, sans-serif;
  color: var(--sa-ink);
  background:
    radial-gradient(900px 420px at 8% -6%, rgba(6, 182, 212, 0.16), transparent 60%),
    radial-gradient(850px 420px at 94% 0%, rgba(37, 99, 235, 0.15), transparent 62%),
    var(--sa-canvas);
}

.sa-modern .app { display: flex; min-height: 100vh; width: 100%; }

/* Sidebar mengambang lembut di kiri */
.sa-modern .sidebar {
  position: sticky;
  top: 0;
  height: 100vh;
  width: 248px;
  flex-shrink: 0;
  background: rgba(255, 255, 255, 0.94);
  backdrop-filter: blur(12px);
  border-right: 1px solid var(--sa-line);
  padding: 18px 14px;
  display: flex;
  flex-direction: column;
  z-index: 30;
}

.sa-modern .side-brand {
  display: flex;
  align-items: center;
  gap: 11px;
  padding: 10px 12px;
  margin-bottom: 14px;
  border-radius: 14px;
  background: linear-gradient(135deg, #eff6ff 0%, #ecfeff 100%);
  border: 1px solid #cfe4fa;
  font-size: 18px;
  font-weight: 800;
  letter-spacing: -0.02em;
  color: var(--sa-ink);
}
.sa-modern .brand-img {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  object-fit: cover;
  box-shadow: 0 6px 14px rgba(37, 99, 235, 0.25);
}
.sa-modern .side-brand em {
  font-style: normal;
  background: linear-gradient(90deg, #2563eb, #06b6d4);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}

.sa-modern .sidebar nav {
  display: flex;
  flex-direction: column;
  gap: 5px;
  flex: 1;
}
.sa-modern .sidebar nav a {
  display: flex;
  align-items: center;
  gap: 11px;
  padding: 10px 13px;
  border-radius: 12px;
  color: #475569;
  text-decoration: none;
  font-size: 13.5px;
  font-weight: 600;
  transition: transform .15s ease, background .15s ease, color .15s ease;
}
.sa-modern .sidebar nav a:hover {
  background: #eff6ff;
  color: var(--sa-blue);
  transform: translateX(2px);
}
.sa-modern .sidebar nav a.active {
  background: linear-gradient(135deg, #2563eb 0%, #0891b2 100%);
  color: #ffffff;
  box-shadow: 0 10px 20px -8px rgba(37, 99, 235, 0.65);
}
.sa-modern .sidebar nav svg { width: 18px; height: 18px; }
.sa-modern .sidebar nav .count {
  margin-left: auto;
  background: #fef3c7;
  color: #b45309;
  font-size: 11px;
  font-weight: 700;
  padding: 2px 8px;
  border-radius: 999px;
}
.sa-modern .sidebar nav a.active .count {
  background: rgba(255, 255, 255, 0.25);
  color: #fff;
}

.sa-modern .side-user {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-top: 12px;
  padding: 12px;
  border-radius: 14px;
  background: #f8fbff;
  border: 1px solid var(--sa-line);
}
.sa-modern .avatar {
  width: 36px;
  height: 36px;
  border-radius: 11px;
  object-fit: cover;
  border: 2px solid #93c5fd;
}
.sa-modern .avatar.ph {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: #dbeafe;
  color: var(--sa-blue);
  font-weight: 700;
  font-size: 12.5px;
}
.sa-modern .who { min-width: 0; flex: 1; }
.sa-modern .who b { display: block; font-size: 12.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.sa-modern .who small { display: block; font-size: 11px; color: var(--sa-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

/* Area utama full lebar */
.sa-modern .main {
  margin-left: 0;
  flex: 1;
  min-width: 0;
  width: 100%;
  display: flex;
  flex-direction: column;
}
.sa-modern .topbar {
  height: 66px;
  padding: 0 28px;
  background: rgba(255, 255, 255, 0.85);
  backdrop-filter: blur(12px);
  border-bottom: 1px solid var(--sa-line);
  display: flex;
  align-items: center;
  gap: 12px;
  position: sticky;
  top: 0;
  z-index: 20;
}
.sa-modern .topbar h1 { margin: 0; font-size: 20px; font-weight: 800; letter-spacing: -0.02em; }
.sa-modern .topbar .today {
  margin-left: auto;
  padding: 7px 14px;
  border-radius: 999px;
  font-size: 12.5px;
  font-weight: 700;
  color: #0369a1;
  background: linear-gradient(90deg, #e0f2fe, #cffafe);
  border: 1px solid #bae6fd;
}

.sa-modern .content {
  width: 100%;
  max-width: none;
  flex: 1;
  padding: 22px 28px 36px;
}

/* Showcase banner cerah berkarakter */
.sa-banner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 18px;
  padding: 20px 24px;
  margin-bottom: 18px;
  border-radius: 20px;
  color: #ffffff;
  background: linear-gradient(115deg, #2563eb 0%, #0284c7 48%, #0d9488 100%);
  box-shadow: 0 16px 32px -14px rgba(37, 99, 235, 0.45);
}
.sa-banner h2 { margin: 0 0 4px; font-size: 18px; font-weight: 800; letter-spacing: -0.015em; }
.sa-banner p { margin: 0; font-size: 13px; color: rgba(255, 255, 255, 0.9); }
.sa-banner-pills { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.sa-pill {
  padding: 7px 13px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 700;
  background: rgba(255, 255, 255, 0.18);
  border: 1px solid rgba(255, 255, 255, 0.32);
  white-space: nowrap;
}

/* Bento 5 metrik */
.sa-modern .stats {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 14px;
  margin-bottom: 18px;
}
.sa-modern .stat {
  background: var(--sa-surface);
  border: 1px solid var(--sa-line);
  border-radius: 18px;
  padding: 16px 18px;
  display: flex;
  align-items: center;
  gap: 13px;
  box-shadow: 0 8px 20px -14px rgba(15, 23, 42, 0.16);
  transition: transform .15s ease, box-shadow .15s ease;
}
.sa-modern .stat:hover {
  transform: translateY(-2px);
  box-shadow: 0 12px 24px -14px rgba(37, 99, 235, 0.25);
}
.sa-modern .stat .ic {
  width: 44px;
  height: 44px;
  border-radius: 14px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
  background: #dbeafe;
  color: #2563eb;
}
.sa-modern .stat .ic svg { width: 20px; height: 20px; }
.sa-modern .stat .ic.ok { background: #d1fae5; color: #059669; }
.sa-modern .stat .ic.cyan { background: #cffafe; color: #0891b2; }
.sa-modern .stat .ic.warn { background: #fef3c7; color: #d97706; }
.sa-modern .stat .ic.bad { background: #ffe4e6; color: #e11d48; }
.sa-modern .stat span { display: block; font-size: 12px; font-weight: 600; color: var(--sa-muted); }
.sa-modern .stat b { display: block; font-size: 24px; font-weight: 800; line-height: 1.15; margin-top: 2px; }

/* Grid utama & kartu */
.sa-modern .grid-2 {
  display: grid;
  grid-template-columns: 1.4fr 1fr;
  gap: 18px;
  margin-bottom: 18px;
}
.sa-modern .card {
  background: var(--sa-surface);
  border: 1px solid var(--sa-line);
  border-radius: 20px;
  padding: 20px 22px;
  box-shadow: 0 8px 22px -16px rgba(15, 23, 42, 0.16);
  margin-top: 0;
}
.sa-modern .card + .card { margin-top: 18px; }
.sa-modern .card-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 14px;
}
.sa-modern .card-head h3 { margin: 0; font-size: 15.5px; font-weight: 700; }
.sa-tag {
  padding: 4px 11px;
  border-radius: 999px;
  font-size: 11.5px;
  font-weight: 700;
  background: #e0f2fe;
  color: #0369a1;
}

/* Grafik batang cerah */
.sa-modern .bars {
  display: grid;
  grid-template-columns: repeat(7, minmax(0, 1fr));
  gap: 10px;
  align-items: end;
  height: 168px;
  padding: 16px 10px 8px;
  border-radius: 14px;
  background: linear-gradient(180deg, #f8fbff 0%, #eef6ff 100%);
  border: 1px solid #e3eef9;
}
.sa-modern .bars .col {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: flex-end;
  height: 100%;
  gap: 6px;
}
.sa-modern .bars .col b { font-size: 12px; font-weight: 800; color: var(--sa-ink); }
.sa-modern .bars .col i {
  display: block;
  width: 100%;
  max-width: 36px;
  min-height: 5px;
  border-radius: 9px 9px 4px 4px;
  background: linear-gradient(180deg, #06b6d4 0%, #2563eb 100%);
  box-shadow: 0 6px 14px -4px rgba(37, 99, 235, 0.38);
}
.sa-modern .bars .col.today i {
  background: linear-gradient(180deg, #10b981 0%, #0284c7 100%);
}
.sa-modern .bars .col small { font-size: 11.5px; font-weight: 700; color: var(--sa-muted); }
.sa-modern .bars .col.today small { color: var(--sa-blue); }

.sa-leave-row {
  padding: 11px 0;
  border-bottom: 1px solid #edf3fa;
}
.sa-leave-row:last-child { border-bottom: 0; padding-bottom: 0; }

/* Tabel bersih */
.sa-modern .table-wrap { width: 100%; overflow-x: auto; }
.sa-modern table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
.sa-modern th {
  text-align: left;
  padding: 11px 14px;
  font-size: 11.5px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: #1e40af;
  background: #eff6ff;
  border-bottom: 1px solid var(--sa-line);
}
.sa-modern th:first-child { border-top-left-radius: 12px; }
.sa-modern th:last-child { border-top-right-radius: 12px; }
.sa-modern td {
  padding: 12px 14px;
  border-bottom: 1px solid #eef4fa;
  vertical-align: middle;
}
.sa-modern tbody tr:last-child td { border-bottom: 0; }
.sa-modern tbody tr:hover { background: #f5f9ff; }

.sa-modern .badge {
  display: inline-flex;
  align-items: center;
  padding: 3px 10px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 700;
}
.sa-modern .badge.ok { background: #d1fae5; color: #047857; }
.sa-modern .badge.warn { background: #fef3c7; color: #b45309; }
.sa-modern .badge.bad { background: #ffe4e6; color: #be123c; }
.sa-modern .badge.info { background: #dbeafe; color: #1d4ed8; }

@media (max-width: 1180px) {
  .sa-modern .stats { grid-template-columns: repeat(3, minmax(0, 1fr)); }
  .sa-modern .grid-2 { grid-template-columns: 1fr; }
}
@media (max-width: 860px) {
  .sa-modern .menu-btn { display: grid; }
  .sa-modern .sidebar { position: fixed; left: -252px; transform: none; transition: left .2s ease; }
  body.nav-open .sa-modern .sidebar { left: 0; }
  body.nav-open .sa-modern .scrim { display: block; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.35); opacity: 1; pointer-events: auto; z-index: 25; }
  .sa-modern .topbar { padding: 0 16px; }
  .sa-modern .content { padding: 16px; }
  .sa-modern .stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .sa-banner { flex-direction: column; align-items: flex-start; }
}
@media (max-width: 480px) {
  .sa-modern .stats { grid-template-columns: 1fr; }
  .sa-modern .topbar .today { display: none; }
}
</style>
</head>
<body class="sa-modern">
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