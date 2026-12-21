<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
require_login();

$today = date('Y-m-d');
$typeVals = enum_values($conn, 'attendance_logs', 'attendance_type');
$inType = enum_pick($typeVals, 'clock_in', 'in') ?? 'clock_in';
$pendVal = enum_pick(enum_values($conn, 'leave_requests', 'approval_status'), 'pending', 'pend');

$activeEmp = (int)db_val($conn, "SELECT COUNT(*) FROM employees WHERE is_active = 1");
$hadir = (int)db_val($conn,
    "SELECT COUNT(DISTINCT employee_id) FROM attendance_logs WHERE attendance_date = ? AND attendance_type = ?",
    'ss', [$today, $inType]);
$belum = max(0, $activeEmp - $hadir);
$luar = (int)db_val($conn,
    "SELECT COUNT(*) FROM attendance_logs WHERE attendance_date = ? AND is_within_radius = 0", 's', [$today]);
$cutiPending = $pendVal === null ? 0 : (int)db_val($conn,
    "SELECT COUNT(*) FROM leave_requests WHERE approval_status = ?", 's', [$pendVal]);

$hadirPct = $activeEmp > 0 ? round(($hadir / $activeEmp) * 100) : 0;

// Tren 7 hari terakhir (karyawan unik yang absen masuk per hari)
$from = date('Y-m-d', strtotime('-6 days'));
$rows = db_all($conn,
    "SELECT attendance_date AS d, COUNT(DISTINCT employee_id) AS c
     FROM attendance_logs WHERE attendance_type = ? AND attendance_date BETWEEN ? AND ?
     GROUP BY attendance_date", 'sss', [$inType, $from, $today]);
$byDay = [];
foreach ($rows as $r) $byDay[$r['d']] = (int)$r['c'];
$trend = [];
$max = max(1, $activeEmp);
foreach ($byDay as $c) $max = max($max, $c);
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $trend[] = ['d' => $d, 'c' => $byDay[$d] ?? 0];
}
$dayShort = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

$recent = db_all($conn,
    "SELECT l.recorded_at, l.attendance_type, l.is_within_radius, l.status, e.full_name, e.employee_code,
            COALESCE(NULLIF(l.visit_location_name,''), loc.location_name) AS lokasi
     FROM attendance_logs l
     JOIN employees e ON e.id = l.employee_id
     LEFT JOIN attendance_locations loc ON loc.id = l.location_id
     WHERE l.attendance_date = ? ORDER BY l.recorded_at DESC LIMIT 8", 's', [$today]);

$leaves = $pendVal === null ? [] : db_all($conn,
    "SELECT r.id, r.leave_type, r.start_date, r.end_date, r.total_days, e.full_name
     FROM leave_requests r JOIN employees e ON e.id = r.employee_id
     WHERE r.approval_status = ? ORDER BY r.created_at DESC LIMIT 5", 's', [$pendVal]);

page_start('Dashboard', 'dashboard');
?>
<section class="sa-banner">
    <div>
        <h2>SmartAtt Workforce Command</h2>
        <p>Presensi akurat berbasis GPS Geolocation, Face Recognition &amp; Liveness Detection dalam satu panel terpadu.</p>
    </div>
    <div class="sa-banner-pills">
        <span class="sa-pill">Kehadiran <?= $hadirPct ?>% (<?= $hadir ?>/<?= $activeEmp ?>)</span>
        <span class="sa-pill">GPS &amp; Face Liveness Aktif</span>
    </div>
</section>

<section class="stats">
    <div class="stat"><span class="ic"><?= icon('users') ?></span><div><span>Karyawan aktif</span><b><?= $activeEmp ?></b></div></div>
    <div class="stat"><span class="ic ok"><?= icon('clock') ?></span><div><span>Sudah absen masuk</span><b><?= $hadir ?></b></div></div>
    <div class="stat"><span class="ic cyan"><?= icon('clock') ?></span><div><span>Belum absen masuk</span><b><?= $belum ?></b></div></div>
    <div class="stat"><span class="ic bad"><?= icon('pin') ?></span><div><span>Absen di luar radius</span><b><?= $luar ?></b></div></div>
    <div class="stat"><span class="ic warn"><?= icon('calendar') ?></span><div><span>Cuti menunggu</span><b><?= $cutiPending ?></b></div></div>
</section>

<div class="grid-2">
    <section class="card">
        <div class="card-head"><h3>Absen masuk 7 hari terakhir</h3><span class="sa-tag">karyawan unik per hari</span></div>
        <div class="bars">
            <?php foreach ($trend as $t): ?>
                <div class="col <?= $t['d'] === $today ? 'today' : '' ?>" title="<?= e(tgl($t['d'])) ?>">
                    <b><?= (int)$t['c'] ?></b>
                    <i style="height:<?= max(3, round($t['c'] / $max * 100)) ?>%"></i>
                    <small><?= e($dayShort[(int)date('w', strtotime($t['d']))]) ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="card">
        <div class="card-head"><h3>Cuti menunggu persetujuan</h3><a href="cuti" class="small">Lihat semua</a></div>
        <?php if (!$leaves): ?>
            <div class="empty">Tidak ada pengajuan yang menunggu.</div>
        <?php else: ?>
            <?php foreach ($leaves as $l): ?>
                <div class="sa-leave-row">
                    <b><?= e($l['full_name']) ?></b>
                    <span class="sub muted small"><?= e(label($l['leave_type'])) ?> &middot; <?= e(tgl($l['start_date'])) ?> &ndash; <?= e(tgl($l['end_date'])) ?> (<?= e((string)$l['total_days']) ?> hari)</span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</div>

<section class="card">
    <div class="card-head"><h3>Absensi hari ini</h3><a href="absensi" class="small">Lihat semua</a></div>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Waktu</th><th>Karyawan</th><th>Tipe</th><th>Lokasi</th><th>Radius</th><th>Status</th></tr></thead>
        <tbody>
        <?php if (!$recent): ?>
            <tr><td colspan="6" class="empty">Belum ada absensi hari ini.</td></tr>
        <?php endif; ?>
        <?php foreach ($recent as $r): ?>
            <tr>
                <td class="nowrap"><?= e(date('H:i:s', strtotime($r['recorded_at']))) ?></td>
                <td><b><?= e($r['full_name']) ?></b><span class="sub"><?= e($r['employee_code']) ?></span></td>
                <td><?= e(label($r['attendance_type'])) ?></td>
                <td><?= e($r['lokasi'] ?: '-') ?></td>
                <td><?= (int)$r['is_within_radius'] === 1 ? '<span class="badge ok">Dalam</span>' : '<span class="badge bad">Luar</span>' ?></td>
                <td><?= badge($r['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>
<?php page_end(); ?>