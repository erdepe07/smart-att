<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
require_login();

$dari   = valid_date($_GET['dari'] ?? null) ? $_GET['dari'] : date('Y-m-d');
$sampai = valid_date($_GET['sampai'] ?? null) ? $_GET['sampai'] : date('Y-m-d');
if ($dari > $sampai) { $tmp = $dari; $dari = $sampai; $sampai = $tmp; }
$emp    = (int)($_GET['karyawan'] ?? 0);
$tipe   = (string)($_GET['tipe'] ?? '');
$status = (string)($_GET['status'] ?? '');
$rad    = (string)($_GET['radius'] ?? '');
$q      = trim((string)($_GET['q'] ?? ''));

$where = ['l.attendance_date BETWEEN ? AND ?'];
$types = 'ss';
$params = [$dari, $sampai];
if ($emp > 0)        { $where[] = 'l.employee_id = ?';        $types .= 'i'; $params[] = $emp; }
if ($tipe !== '')    { $where[] = 'l.attendance_type = ?';    $types .= 's'; $params[] = $tipe; }
if ($status !== '')  { $where[] = 'l.status = ?';             $types .= 's'; $params[] = $status; }
if ($rad === 'in')   { $where[] = 'l.is_within_radius = 1'; }
if ($rad === 'out')  { $where[] = 'l.is_within_radius = 0'; }
if ($q !== '') {
    $where[] = '(e.full_name LIKE ? OR e.employee_code LIKE ?)';
    $types .= 'ss'; $params[] = '%' . $q . '%'; $params[] = '%' . $q . '%';
}
$W = implode(' AND ', $where);

$from = "FROM attendance_logs l
         JOIN employees e ON e.id = l.employee_id
         LEFT JOIN attendance_locations loc ON loc.id = l.location_id";
$select = "SELECT l.*, e.full_name, e.employee_code, e.department, loc.location_name";

// Ekspor CSV (semua baris sesuai filter)
if (isset($_GET['export'])) {
    $all = db_all($conn, "$select $from WHERE $W ORDER BY l.recorded_at DESC", $types, $params);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="absensi_' . $dari . '_' . $sampai . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Waktu', 'Kode', 'Nama', 'Departemen', 'Tipe', 'Lokasi', 'Latitude', 'Longitude', 'Jarak (m)', 'Dalam radius', 'Liveness', 'Kemiripan wajah', 'Status', 'Perangkat', 'Catatan']);
    foreach ($all as $r) {
        fputcsv($out, [
            $r['recorded_at'], csv_safe($r['employee_code']), csv_safe($r['full_name']), csv_safe($r['department']),
            label($r['attendance_type']), csv_safe($r['visit_location_name'] ?: $r['location_name']),
            $r['latitude'], $r['longitude'], $r['distance_meters'],
            (int)$r['is_within_radius'] === 1 ? 'Ya' : 'Tidak',
            (int)$r['liveness_verified'] === 1 ? 'Ya' : 'Tidak', pct($r['face_similarity_score']),
            label($r['status']), csv_safe($r['device_info']), csv_safe($r['notes']),
        ]);
    }
    fclose($out);
    exit;
}

$per = 25;
$page = max(1, (int)($_GET['hal'] ?? 1));
$sum = db_one($conn,
    "SELECT COUNT(*) AS total, COUNT(DISTINCT l.employee_id) AS orang,
            SUM(l.is_within_radius = 1) AS dalam, SUM(l.is_within_radius = 0) AS luar
     $from WHERE $W", $types, $params) ?: [];
$total = (int)($sum['total'] ?? 0);
$page = min($page, max(1, (int)ceil($total / $per)));
$offset = ($page - 1) * $per;
$rows = db_all($conn, "$select $from WHERE $W ORDER BY l.recorded_at DESC LIMIT $per OFFSET $offset", $types, $params);

$employees = db_all($conn, "SELECT id, full_name, employee_code FROM employees ORDER BY full_name");
$typeOpts = column_options($conn, 'attendance_logs', 'attendance_type');
$statusOpts = column_options($conn, 'attendance_logs', 'status');

page_start('Absensi', 'absensi');
?>
<section class="card">
    <form method="get" class="filters">
        <div class="f"><label for="dari">Dari</label><input type="date" id="dari" name="dari" value="<?= e($dari) ?>"></div>
        <div class="f"><label for="sampai">Sampai</label><input type="date" id="sampai" name="sampai" value="<?= e($sampai) ?>"></div>
        <div class="f"><label for="karyawan">Karyawan</label>
            <select id="karyawan" name="karyawan"><option value="0">Semua</option>
            <?php foreach ($employees as $x): ?>
                <option value="<?= (int)$x['id'] ?>" <?= $emp === (int)$x['id'] ? 'selected' : '' ?>><?= e($x['full_name']) ?> (<?= e($x['employee_code']) ?>)</option>
            <?php endforeach; ?></select></div>
        <div class="f"><label for="tipe">Tipe</label>
            <select id="tipe" name="tipe"><option value="">Semua</option>
            <?php foreach ($typeOpts as $o): ?><option value="<?= e($o) ?>" <?= $tipe === $o ? 'selected' : '' ?>><?= e(label($o)) ?></option><?php endforeach; ?></select></div>
        <div class="f"><label for="status">Status</label>
            <select id="status" name="status"><option value="">Semua</option>
            <?php foreach ($statusOpts as $o): ?><option value="<?= e($o) ?>" <?= $status === $o ? 'selected' : '' ?>><?= e(label($o)) ?></option><?php endforeach; ?></select></div>
        <div class="f"><label for="radius">Radius</label>
            <select id="radius" name="radius">
                <option value="">Semua</option>
                <option value="in" <?= $rad === 'in' ? 'selected' : '' ?>>Dalam radius</option>
                <option value="out" <?= $rad === 'out' ? 'selected' : '' ?>>Di luar radius</option>
            </select></div>
        <div class="f"><label for="q">Cari nama / kode</label><input type="search" id="q" name="q" value="<?= e($q) ?>"></div>
        <button class="btn primary" type="submit">Terapkan</button>
        <a class="btn" href="absensi">Reset</a>
        <a class="btn" href="?<?= e(http_build_query(array_merge($_GET, ['export' => 1]))) ?>"><?= icon('download') ?>Ekspor CSV</a>
    </form>

    <p class="muted small" style="margin:0 0 12px">
        <?= e(tgl($dari)) ?><?= $dari !== $sampai ? ' &ndash; ' . e(tgl($sampai)) : '' ?>
        &middot; <b><?= $total ?></b> catatan &middot; <b><?= (int)($sum['orang'] ?? 0) ?></b> karyawan
        &middot; dalam radius <b><?= (int)($sum['dalam'] ?? 0) ?></b> &middot; di luar radius <b><?= (int)($sum['luar'] ?? 0) ?></b>
    </p>

    <div class="table-wrap">
    <table>
        <thead><tr><th>Waktu</th><th>Karyawan</th><th>Tipe</th><th>Lokasi</th><th>Jarak</th><th>Radius</th><th>Wajah</th><th>Status</th><th>Foto</th><th></th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="10" class="empty">Tidak ada data absensi untuk filter ini.</td></tr><?php endif; ?>
        <?php foreach ($rows as $r):
            $detail = [
                'nama' => $r['full_name'], 'kode' => $r['employee_code'], 'dept' => $r['department'],
                'waktu' => tgl_jam($r['recorded_at']) . date(':s', strtotime($r['recorded_at'])),
                'tipe' => label($r['attendance_type']), 'status' => label($r['status']),
                'lokasi' => $r['location_name'], 'kunjungan' => $r['visit_location_name'],
                'lat' => $r['latitude'], 'lng' => $r['longitude'],
                'akurasi' => $r['gps_accuracy_meters'] !== null ? $r['gps_accuracy_meters'] . ' m' : '-',
                'jarak' => $r['distance_meters'] !== null ? number_format((float)$r['distance_meters'], 0, ',', '.') . ' m' : '-',
                'radius' => $r['applied_radius_meters'] !== null ? $r['applied_radius_meters'] . ' m' : '-',
                'dalam' => (int)$r['is_within_radius'] === 1 ? 'Ya' : 'Tidak',
                'liveness' => (int)$r['liveness_verified'] === 1 ? 'Terverifikasi' : 'Tidak',
                'liveness_skor' => pct($r['liveness_score']), 'wajah' => pct($r['face_similarity_score']),
                'perangkat' => $r['device_info'], 'catatan' => $r['notes'],
                'foto' => foto_url($r['photo_path']), 'foto_lokasi' => foto_url($r['location_photo_path']),
            ];
            $fotoUrl = foto_url($r['photo_path']);
        ?>
            <tr>
                <td class="nowrap"><?= e(tgl($r['recorded_at'])) ?><span class="sub"><?= e(date('H:i:s', strtotime($r['recorded_at']))) ?></span></td>
                <td><b><?= e($r['full_name']) ?></b><span class="sub"><?= e($r['employee_code']) ?></span></td>
                <td><?= e(label($r['attendance_type'])) ?></td>
                <td><?= e($r['visit_location_name'] ?: ($r['location_name'] ?: '-')) ?></td>
                <td class="nowrap"><?= $r['distance_meters'] !== null ? e(number_format((float)$r['distance_meters'], 0, ',', '.')) . ' m' : '-' ?></td>
                <td><?= (int)$r['is_within_radius'] === 1 ? '<span class="badge ok">Dalam</span>' : '<span class="badge bad">Luar</span>' ?></td>
                <td class="nowrap"><?= e(pct($r['face_similarity_score'])) ?><span class="sub"><?= (int)$r['liveness_verified'] === 1 ? 'Liveness ✓' : 'Liveness ✗' ?></span></td>
                <td><?= badge($r['status']) ?></td>
                <td><?php if ($fotoUrl): ?><img class="thumb" loading="lazy" src="<?= e($fotoUrl) ?>" alt="Foto" data-detail="<?= json_attr($detail) ?>" onerror="this.style.visibility='hidden'"><?php endif; ?></td>
                <td><button type="button" class="btn sm" data-detail="<?= json_attr($detail) ?>">Detail</button></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?= pager($total, $page, $per) ?>
</section>

<dialog id="dlg">
    <div class="dlg-head"><h3>Detail absensi</h3><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
    <div class="dlg-body" id="dlg-body"></div>
</dialog>
<?php
$js = <<<'JS'
(function () {
    var dlg = document.getElementById('dlg'), body = document.getElementById('dlg-body');
    function esc(s) { var d = document.createElement('div'); d.textContent = s == null || s === '' ? '-' : s; return d.innerHTML.replace(/"/g, '&quot;'); }
    function row(k, v) { return '<dt>' + k + '</dt><dd>' + v + '</dd>'; }
    function open(d) {
        var h = '<div class="photos">';
        if (d.foto) h += '<figure><img src="' + esc(d.foto) + '" alt=""><figcaption>Foto absen</figcaption></figure>';
        if (d.foto_lokasi) h += '<figure><img src="' + esc(d.foto_lokasi) + '" alt=""><figcaption>Foto lokasi</figcaption></figure>';
        h += '</div><dl class="detail-grid">';
        h += row('Karyawan', esc(d.nama) + ' (' + esc(d.kode) + ')') + row('Departemen', esc(d.dept));
        h += row('Waktu', esc(d.waktu)) + row('Tipe', esc(d.tipe)) + row('Status', esc(d.status));
        h += row('Lokasi kantor', esc(d.lokasi)) + row('Lokasi kunjungan', esc(d.kunjungan));
        h += row('Koordinat', esc(d.lat) + ', ' + esc(d.lng) + ' &middot; <a target="_blank" rel="noopener" href="https://www.google.com/maps?q=' + encodeURIComponent(d.lat + ',' + d.lng) + '">Buka peta</a>');
        h += row('Akurasi GPS', esc(d.akurasi)) + row('Jarak ke kantor', esc(d.jarak)) + row('Radius berlaku', esc(d.radius)) + row('Dalam radius', esc(d.dalam));
        h += row('Liveness', esc(d.liveness) + ' (' + esc(d.liveness_skor) + ')') + row('Kemiripan wajah', esc(d.wajah));
        h += row('Perangkat', esc(d.perangkat)) + row('Catatan', esc(d.catatan)) + '</dl>';
        body.innerHTML = h;
        dlg.showModal();
    }
    document.querySelectorAll('[data-detail]').forEach(function (el) {
        el.addEventListener('click', function () { open(JSON.parse(el.getAttribute('data-detail'))); });
    });
})();
JS;
page_end($js);
