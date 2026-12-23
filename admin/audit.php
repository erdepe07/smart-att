<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
require_login();

$ready = ensure_audit_tables($conn);

$q    = trim((string)($_GET['q'] ?? ''));
$page_ = trim((string)($_GET['halaman'] ?? ''));
$out  = (string)($_GET['hasil'] ?? '');
$dari = valid_date($_GET['dari'] ?? '') ? $_GET['dari'] : date('Y-m-d', strtotime('-30 days'));
$samp = valid_date($_GET['sampai'] ?? '') ? $_GET['sampai'] : date('Y-m-d');

$rows = [];
$total = 0;
$per = 30;
$pg = max(1, (int)($_GET['hal'] ?? 1));
$pages = [];
if ($ready) {
    $where = ['DATE(created_at) BETWEEN ? AND ?'];
    $types = 'ss';
    $params = [$dari, $samp];
    if ($q !== '') {
        $where[] = '(admin_name LIKE ? OR detail LIKE ? OR action LIKE ?)';
        $types .= 'sss';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like);
    }
    if ($page_ !== '') { $where[] = 'page = ?'; $types .= 's'; $params[] = $page_; }
    if ($out === 'berhasil' || $out === 'gagal') { $where[] = 'outcome = ?'; $types .= 's'; $params[] = $out; }
    $W = implode(' AND ', $where);
    $total = (int)db_val($conn, "SELECT COUNT(*) FROM admin_audit_log WHERE $W", $types, $params);
    $pg = min($pg, max(1, (int)ceil($total / $per)));
    $off = ($pg - 1) * $per;
    $rows = db_all($conn, "SELECT * FROM admin_audit_log WHERE $W ORDER BY id DESC LIMIT $per OFFSET $off", $types, $params);
    $pages = array_column(db_all($conn, "SELECT DISTINCT page FROM admin_audit_log ORDER BY page"), 'page');
}

page_start('Log Audit', 'audit');
?>
<?php if (!$ready): ?>
<section class="card"><div class="card-body">
    <p>Tabel log audit belum bisa dibuat. Beri akun database izin <code>CREATE</code> atau buat tabel <code>admin_audit_log</code> secara manual.</p>
</div></section>
<?php else: ?>
<section class="card">
    <div class="card-head">
        <form method="get" class="filters" style="margin:0">
            <div class="f"><label for="dari">Dari</label><input type="date" id="dari" name="dari" value="<?= e($dari) ?>"></div>
            <div class="f"><label for="sampai">Sampai</label><input type="date" id="sampai" name="sampai" value="<?= e($samp) ?>"></div>
            <div class="f"><label for="halaman">Menu</label>
                <select id="halaman" name="halaman"><option value="">Semua</option>
                <?php foreach ($pages as $x): ?><option value="<?= e($x) ?>" <?= $page_ === $x ? 'selected' : '' ?>><?= e($x) ?></option><?php endforeach; ?></select></div>
            <div class="f"><label for="hasil">Hasil</label>
                <select id="hasil" name="hasil"><option value="">Semua</option>
                <option value="berhasil" <?= $out === 'berhasil' ? 'selected' : '' ?>>Berhasil</option>
                <option value="gagal" <?= $out === 'gagal' ? 'selected' : '' ?>>Gagal</option></select></div>
            <div class="f"><label for="q">Cari</label><input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Nama admin / isi perubahan"></div>
            <button class="btn primary" type="submit">Terapkan</button>
        </form>
    </div>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Waktu</th><th>Admin</th><th>Menu</th><th>Aksi</th><th>Hasil</th><th>Rincian</th><th>IP</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="7" class="empty">Belum ada catatan pada rentang ini.</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td class="nowrap"><?= e(tgl_jam($r['created_at'])) ?></td>
                <td><b><?= e($r['admin_name'] ?? '-') ?></b></td>
                <td><?= e($r['page']) ?></td>
                <td><?= e($r['action']) ?></td>
                <td><?= $r['outcome'] === 'berhasil' ? '<span class="badge ok">Berhasil</span>' : '<span class="badge bad">Gagal</span>' ?></td>
                <td style="max-width:420px;word-break:break-word;font-size:12px"><?= e((string)$r['detail']) ?></td>
                <td class="nowrap"><?= e($r['ip']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?= pager($total, $pg, $per) ?>
</section>
<?php endif; ?>
<?php page_end(); ?>
