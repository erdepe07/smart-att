<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
require_login();

$me = current_admin();
$statusVals = enum_values($conn, 'leave_requests', 'approval_status');
$pendVal = enum_pick($statusVals, 'pending', 'pend');
$apprVal = enum_pick($statusVals, 'approved', 'approv');
$rejVal  = enum_pick($statusVals, 'rejected', 'reject');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf('cuti');
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $newStatus = $action === 'approve' ? $apprVal : ($action === 'reject' ? $rejVal : null);
    try {
        if ($newStatus === null) {
            flash('error', 'Nilai status persetujuan tidak ditemukan di database.');
        } else {
            $n = db_exec($conn,
                "UPDATE leave_requests SET approval_status = ?, approved_by = ?, approved_at = NOW()
                 WHERE id = ? AND approval_status = ?",
                'siis', [$newStatus, (int)$me['employee_id'], $id, $pendVal]);
            flash($n > 0 ? 'success' : 'error', $n > 0
                ? 'Pengajuan cuti ' . ($action === 'approve' ? 'disetujui.' : 'ditolak.')
                : 'Pengajuan tidak ditemukan atau sudah diproses.');
        }
    } catch (mysqli_sql_exception $ex) {
        flash('error', 'Gagal memproses: ' . $ex->getMessage());
    }
    $back = 'cuti';
    if (!empty($_POST['back']) && preg_match('/^[a-z0-9_=&%.-]*$/i', $_POST['back'])) $back .= '?' . $_POST['back'];
    redirect($back);
}

$status = (string)($_GET['status'] ?? '');
$q = trim((string)($_GET['q'] ?? ''));
$where = ['1=1'];
$types = '';
$params = [];
if ($status !== '') {
    $where[] = 'r.approval_status = ?'; $types .= 's'; $params[] = $status;
}
if ($q !== '') {
    $where[] = '(e.full_name LIKE ? OR e.employee_code LIKE ?)';
    $types .= 'ss'; $params[] = '%' . $q . '%'; $params[] = '%' . $q . '%';
}
$W = implode(' AND ', $where);

$counts = [];
$totalAll = 0;
foreach (db_all($conn, "SELECT approval_status AS s, COUNT(*) AS c FROM leave_requests GROUP BY approval_status") as $c) {
    $counts[(string)$c['s']] = (int)$c['c'];
    $totalAll += (int)$c['c'];
}
$tabs = $statusVals ?: array_keys($counts);

$per = 20;
$page = max(1, (int)($_GET['hal'] ?? 1));
$total = (int)db_val($conn, "SELECT COUNT(*) FROM leave_requests r JOIN employees e ON e.id = r.employee_id WHERE $W", $types, $params);
$page = min($page, max(1, (int)ceil($total / $per)));
$offset = ($page - 1) * $per;
$rows = db_all($conn,
    "SELECT r.*, e.full_name, e.employee_code, ap.full_name AS approver
     FROM leave_requests r
     JOIN employees e ON e.id = r.employee_id
     LEFT JOIN employees ap ON ap.id = r.approved_by
     WHERE $W ORDER BY (r.approval_status = ?) DESC, r.created_at DESC LIMIT $per OFFSET $offset",
    $types . 's', array_merge($params, [(string)$pendVal]));

$back = http_build_query(array_filter(['status' => $status, 'q' => $q, 'hal' => $page > 1 ? $page : null]));

page_start('Pengajuan Cuti', 'cuti');
?>
<section class="card">
    <div class="tabs">
        <a href="cuti" class="<?= $status === '' ? 'on' : '' ?>">Semua<small><?= $totalAll ?></small></a>
        <?php foreach ($tabs as $s): ?>
            <a href="?status=<?= e(rawurlencode($s)) ?>" class="<?= $status === $s ? 'on' : '' ?>"><?= e(label($s)) ?><small><?= (int)($counts[$s] ?? 0) ?></small></a>
        <?php endforeach; ?>
    </div>
    <form method="get" class="filters">
        <input type="hidden" name="status" value="<?= e($status) ?>">
        <div class="f"><label for="q">Cari nama / kode</label><input type="search" id="q" name="q" value="<?= e($q) ?>"></div>
        <button class="btn primary" type="submit">Cari</button>
    </form>

    <div class="table-wrap">
    <table>
        <thead><tr><th>Karyawan</th><th>Jenis</th><th>Tanggal</th><th>Hari</th><th>Alasan</th><th>Lampiran</th><th>Status</th><th>Diproses</th><th></th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="9" class="empty">Belum ada pengajuan cuti.</td></tr><?php endif; ?>
        <?php foreach ($rows as $r):
            $att = foto_url($r['attachment_path']);
            $isPending = $pendVal !== null && (string)$r['approval_status'] === $pendVal;
        ?>
            <tr>
                <td><b><?= e($r['full_name']) ?></b><span class="sub"><?= e($r['employee_code']) ?></span></td>
                <td><?= e(label($r['leave_type'])) ?></td>
                <td class="nowrap"><?= e(tgl($r['start_date'])) ?><?= $r['end_date'] !== $r['start_date'] ? '<span class="sub">s/d ' . e(tgl($r['end_date'])) . '</span>' : '' ?></td>
                <td><?= e((string)$r['total_days']) ?></td>
                <td style="max-width:260px;white-space:normal"><?= e($r['reason'] ?: '-') ?></td>
                <td><?= $att ? '<a target="_blank" rel="noopener" href="' . e($att) . '">Buka</a>' : '<span class="muted">-</span>' ?></td>
                <td><?= badge($r['approval_status']) ?></td>
                <td class="nowrap"><?= $r['approved_at'] ? e($r['approver'] ?: '-') . '<span class="sub">' . e(tgl_jam($r['approved_at'])) . '</span>' : '<span class="muted">-</span>' ?></td>
                <td>
                    <?php if ($isPending): ?>
                    <div class="actions">
                        <?php foreach ([['approve', 'Setujui', 'ok', 'Setujui cuti ' . $r['full_name'] . '?'], ['reject', 'Tolak', 'danger', 'Tolak cuti ' . $r['full_name'] . '?']] as $b): ?>
                        <form method="post" data-confirm="<?= e($b[3]) ?>">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <input type="hidden" name="back" value="<?= e($back) ?>">
                            <button class="btn sm <?= e($b[2]) ?>" name="action" value="<?= e($b[0]) ?>" type="submit"><?= e($b[1]) ?></button>
                        </form>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?= pager($total, $page, $per) ?>
</section>
<?php page_end(); ?>
