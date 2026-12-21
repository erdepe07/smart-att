<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
require_login();

$payOpts = column_options($conn, 'payslips', 'payment_status');
if (!$payOpts) $payOpts = ['pending', 'paid'];
$payVals = enum_values($conn, 'payslips', 'payment_status');
$paidPay = enum_pick($payVals, 'paid', 'paid');
$pendPay = enum_pick($payVals, 'pending', 'pend');
if ($pendPay === null) {
    foreach ($payOpts as $o) { if ($o !== $paidPay) { $pendPay = $o; break; } }
}

function money_in(string $k): float {
    return max(0, (float)($_POST[$k] ?? 0));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf('slip-gaji');
    $action = $_POST['action'] ?? '';
    $back = 'slip-gaji';
    try {
        if ($action === 'save') {
            $id    = (int)($_POST['id'] ?? 0);
            $emp   = (int)($_POST['employee_id'] ?? 0);
            $year  = (int)($_POST['period_year'] ?? 0);
            $month = (int)($_POST['period_month'] ?? 0);
            $basic = money_in('basic_salary');
            $allow = money_in('allowances');
            $ot    = money_in('overtime_pay');
            $ded   = money_in('deductions');
            $stat  = (string)($_POST['payment_status'] ?? '');
            $net   = $basic + $allow + $ot - $ded;

            $err = [];
            if (!db_val($conn, "SELECT id FROM employees WHERE id = ?", 'i', [$emp])) $err[] = 'Karyawan tidak valid.';
            if ($year < 2000 || $year > 2100) $err[] = 'Tahun tidak valid.';
            if ($month < 1 || $month > 12) $err[] = 'Bulan tidak valid.';
            if (!in_array($stat, $payOpts, true)) $err[] = 'Status pembayaran tidak valid.';
            if ($net < 0) $err[] = 'Potongan melebihi total pendapatan.';
            if (!$err && db_val($conn, "SELECT id FROM payslips WHERE employee_id = ? AND period_year = ? AND period_month = ? AND id <> ? LIMIT 1", 'iiii', [$emp, $year, $month, $id])) {
                $err[] = 'Slip gaji karyawan ini untuk ' . bulan_nama($month) . ' ' . $year . ' sudah ada.';
            }
            if ($err) {
                flash('error', implode(' ', $err));
                $_SESSION['old_slip'] = $_POST;
                redirect($back);
            }
            $isPaid = ($paidPay !== null && $stat === $paidPay);
            $paidAt = $isPaid ? date('Y-m-d H:i:s') : null;
            if ($id === 0) {
                db_exec($conn,
                    "INSERT INTO payslips (employee_id, period_year, period_month, basic_salary, allowances, overtime_pay, deductions, payment_status, paid_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    'iiiddddss', [$emp, $year, $month, $basic, $allow, $ot, $ded, $stat, $paidAt]);
                flash('success', 'Slip gaji berhasil dibuat.');
            } else {
                db_exec($conn,
                    "UPDATE payslips SET employee_id=?, period_year=?, period_month=?, basic_salary=?, allowances=?, overtime_pay=?, deductions=?, payment_status=?,
                            paid_at = CASE WHEN ? = 1 THEN COALESCE(paid_at, ?) ELSE NULL END
                     WHERE id=?",
                    'iiiddddsisi', [$emp, $year, $month, $basic, $allow, $ot, $ded, $stat, $isPaid ? 1 : 0, date('Y-m-d H:i:s'), $id]);
                flash('success', 'Slip gaji berhasil diperbarui.');
            }
        } elseif ($action === 'markpaid') {
            if ($paidPay === null) {
                flash('error', 'Nilai status "dibayar" tidak ditemukan di database.');
            } else {
                $n = db_exec($conn, "UPDATE payslips SET payment_status = ?, paid_at = NOW() WHERE id = ? AND payment_status <> ?", 'sis', [$paidPay, (int)($_POST['id'] ?? 0), $paidPay]);
                flash($n > 0 ? 'success' : 'error', $n > 0 ? 'Slip gaji ditandai sudah dibayar.' : 'Slip gaji sudah berstatus dibayar.');
            }
        } elseif ($action === 'delete') {
            $n = db_exec($conn, "DELETE FROM payslips WHERE id = ? AND payment_status <> ?", 'is', [(int)($_POST['id'] ?? 0), (string)$paidPay]);
            flash($n > 0 ? 'success' : 'error', $n > 0 ? 'Slip gaji dihapus.' : 'Slip yang sudah dibayar tidak bisa dihapus.');
        } elseif ($action === 'generate') {
            $year = (int)($_POST['period_year'] ?? 0);
            $month = (int)($_POST['period_month'] ?? 0);
            if ($year < 2000 || $year > 2100 || $month < 1 || $month > 12 || $pendPay === null) {
                flash('error', 'Periode tidak valid.');
            } else {
                $n = db_exec($conn,
                    "INSERT INTO payslips (employee_id, period_year, period_month, basic_salary, allowances, overtime_pay, deductions, payment_status)
                     SELECT e.id, ?, ?, e.base_salary, 0, 0, 0, ? FROM employees e
                     WHERE e.is_active = 1 AND NOT EXISTS (
                        SELECT 1 FROM payslips p WHERE p.employee_id = e.id AND p.period_year = ? AND p.period_month = ?)",
                    'iisii', [$year, $month, $pendPay, $year, $month]);
                flash('success', $n . ' slip gaji dibuat untuk ' . bulan_nama($month) . ' ' . $year . ($n === 0 ? ' (semua karyawan aktif sudah punya slip).' : '.'));
            }
            $back = 'slip-gaji?tahun=' . $year . '&bulan=' . $month;
        }
    } catch (mysqli_sql_exception $ex) {
        flash('error', 'Gagal memproses: ' . $ex->getMessage());
    }
    redirect($back);
}

$tahun = (int)($_GET['tahun'] ?? date('Y'));
$bulan = (int)($_GET['bulan'] ?? 0);
$emp = (int)($_GET['karyawan'] ?? 0);
$stat = (string)($_GET['status'] ?? '');

$where = ['p.period_year = ?'];
$types = 'i';
$params = [$tahun];
if ($bulan >= 1 && $bulan <= 12) { $where[] = 'p.period_month = ?'; $types .= 'i'; $params[] = $bulan; }
if ($emp > 0) { $where[] = 'p.employee_id = ?'; $types .= 'i'; $params[] = $emp; }
if ($stat !== '') { $where[] = 'p.payment_status = ?'; $types .= 's'; $params[] = $stat; }
$W = implode(' AND ', $where);

$sum = db_one($conn,
    "SELECT COUNT(*) AS c, COALESCE(SUM(p.net_salary),0) AS net,
            COALESCE(SUM(CASE WHEN p.payment_status = ? THEN p.net_salary ELSE 0 END),0) AS paid
     FROM payslips p WHERE $W", 's' . $types, array_merge([(string)$paidPay], $params)) ?: [];

$per = 25;
$page = max(1, (int)($_GET['hal'] ?? 1));
$total = (int)($sum['c'] ?? 0);
$page = min($page, max(1, (int)ceil($total / $per)));
$offset = ($page - 1) * $per;
$rows = db_all($conn,
    "SELECT p.*, e.full_name, e.employee_code FROM payslips p JOIN employees e ON e.id = p.employee_id
     WHERE $W ORDER BY p.period_year DESC, p.period_month DESC, e.full_name LIMIT $per OFFSET $offset", $types, $params);

$employees = db_all($conn, "SELECT id, full_name, employee_code, base_salary, is_active FROM employees ORDER BY is_active DESC, full_name");
$years = array_map('intval', array_column(db_all($conn, "SELECT DISTINCT period_year FROM payslips"), 'period_year'));
$years[] = (int)date('Y');
$years[] = $tahun;
$years = array_values(array_unique($years));
rsort($years);

$old = $_SESSION['old_slip'] ?? null;
unset($_SESSION['old_slip']);

page_start('Slip Gaji', 'slip');
?>
<section class="stats">
    <div class="stat"><span class="ic"><?= icon('wallet') ?></span><div><span>Jumlah slip</span><b><?= (int)($sum['c'] ?? 0) ?></b></div></div>
    <div class="stat"><span class="ic warn"><?= icon('wallet') ?></span><div><span>Total gaji bersih</span><b style="font-size:19px"><?= e(rupiah($sum['net'] ?? 0)) ?></b></div></div>
    <div class="stat"><span class="ic ok"><?= icon('wallet') ?></span><div><span>Sudah dibayar</span><b style="font-size:19px"><?= e(rupiah($sum['paid'] ?? 0)) ?></b></div></div>
</section>

<section class="card">
    <div class="card-head">
        <form method="get" class="filters" style="margin:0">
            <div class="f" style="min-width:90px"><label for="tahun">Tahun</label>
                <select id="tahun" name="tahun"><?php foreach ($years as $y): ?><option value="<?= $y ?>" <?= $tahun === $y ? 'selected' : '' ?>><?= $y ?></option><?php endforeach; ?></select></div>
            <div class="f" style="min-width:110px"><label for="bulan">Bulan</label>
                <select id="bulan" name="bulan"><option value="0">Semua</option>
                <?php for ($m = 1; $m <= 12; $m++): ?><option value="<?= $m ?>" <?= $bulan === $m ? 'selected' : '' ?>><?= e(bulan_nama($m)) ?></option><?php endfor; ?></select></div>
            <div class="f"><label for="karyawan">Karyawan</label>
                <select id="karyawan" name="karyawan"><option value="0">Semua</option>
                <?php foreach ($employees as $x): ?><option value="<?= (int)$x['id'] ?>" <?= $emp === (int)$x['id'] ? 'selected' : '' ?>><?= e($x['full_name']) ?></option><?php endforeach; ?></select></div>
            <div class="f"><label for="status">Status</label>
                <select id="status" name="status"><option value="">Semua</option>
                <?php foreach ($payOpts as $o): ?><option value="<?= e($o) ?>" <?= $stat === $o ? 'selected' : '' ?>><?= e(label($o)) ?></option><?php endforeach; ?></select></div>
            <button class="btn primary" type="submit">Terapkan</button>
        </form>
        <div class="actions">
            <button type="button" class="btn" id="btn-gen">Buat massal</button>
            <button type="button" class="btn primary" id="btn-add"><?= icon('plus') ?>Tambah slip</button>
        </div>
    </div>

    <div class="table-wrap">
    <table>
        <thead><tr><th>Periode</th><th>Karyawan</th><th class="right">Gaji pokok</th><th class="right">Tunjangan</th><th class="right">Lembur</th><th class="right">Potongan</th><th class="right">Gaji bersih</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="9" class="empty">Belum ada slip gaji untuk filter ini.</td></tr><?php endif; ?>
        <?php foreach ($rows as $r):
            $isPaid = $paidPay !== null && (string)$r['payment_status'] === $paidPay;
            $data = [
                'id' => (int)$r['id'], 'employee_id' => (int)$r['employee_id'], 'period_year' => (int)$r['period_year'], 'period_month' => (int)$r['period_month'],
                'basic_salary' => (float)$r['basic_salary'], 'allowances' => (float)$r['allowances'], 'overtime_pay' => (float)$r['overtime_pay'],
                'deductions' => (float)$r['deductions'], 'payment_status' => $r['payment_status'],
            ];
        ?>
            <tr>
                <td class="nowrap"><?= e(bulan_nama((int)$r['period_month'])) ?> <?= (int)$r['period_year'] ?></td>
                <td><b><?= e($r['full_name']) ?></b><span class="sub"><?= e($r['employee_code']) ?></span></td>
                <td class="right nowrap"><?= e(rupiah($r['basic_salary'])) ?></td>
                <td class="right nowrap"><?= e(rupiah($r['allowances'])) ?></td>
                <td class="right nowrap"><?= e(rupiah($r['overtime_pay'])) ?></td>
                <td class="right nowrap"><?= e(rupiah($r['deductions'])) ?></td>
                <td class="right nowrap"><b><?= e(rupiah($r['net_salary'])) ?></b></td>
                <td><?= badge($r['payment_status']) ?><?= $r['paid_at'] ? '<span class="sub">' . e(tgl($r['paid_at'])) . '</span>' : '' ?></td>
                <td>
                    <div class="actions">
                        <button type="button" class="btn sm" data-edit="<?= json_attr($data) ?>"><?= icon('edit') ?>Ubah</button>
                        <?php if (!$isPaid && $paidPay !== null): ?>
                        <form method="post" data-confirm="Tandai slip <?= e($r['full_name']) ?> sudah dibayar?">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="markpaid"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn sm ok" type="submit">Tandai dibayar</button>
                        </form>
                        <?php endif; ?>
                        <?php if (!$isPaid): ?>
                        <form method="post" data-confirm="Hapus slip gaji ini?">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn sm danger" type="submit">Hapus</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?= pager($total, $page, $per) ?>
</section>

<dialog id="dlg">
    <form method="post" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" id="f-id" value="0">
        <div class="dlg-head"><h3 id="dlg-title">Tambah slip gaji</h3><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
        <div class="dlg-body">
            <div class="form-grid">
                <div class="f full"><label for="f-emp">Karyawan *</label>
                    <select id="f-emp" name="employee_id" required>
                        <option value="">Pilih karyawan</option>
                        <?php foreach ($employees as $x): ?>
                            <option value="<?= (int)$x['id'] ?>" data-salary="<?= e((string)(float)$x['base_salary']) ?>"><?= e($x['full_name']) ?> (<?= e($x['employee_code']) ?>)<?= (int)$x['is_active'] === 1 ? '' : ' - nonaktif' ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="f"><label for="f-month">Bulan *</label>
                    <select id="f-month" name="period_month" required><?php for ($m = 1; $m <= 12; $m++): ?><option value="<?= $m ?>" <?= $m === (int)date('n') ? 'selected' : '' ?>><?= e(bulan_nama($m)) ?></option><?php endfor; ?></select></div>
                <div class="f"><label for="f-year">Tahun *</label><input type="number" id="f-year" name="period_year" min="2000" max="2100" required value="<?= (int)date('Y') ?>"></div>
                <div class="f"><label for="f-basic">Gaji pokok (Rp)</label><input type="number" id="f-basic" name="basic_salary" min="0" step="1" value="0" data-calc></div>
                <div class="f"><label for="f-allow">Tunjangan (Rp)</label><input type="number" id="f-allow" name="allowances" min="0" step="1" value="0" data-calc></div>
                <div class="f"><label for="f-ot">Lembur (Rp)</label><input type="number" id="f-ot" name="overtime_pay" min="0" step="1" value="0" data-calc></div>
                <div class="f"><label for="f-ded">Potongan (Rp)</label><input type="number" id="f-ded" name="deductions" min="0" step="1" value="0" data-calc></div>
                <div class="f"><label for="f-net">Gaji bersih</label><input type="text" id="f-net" readonly value="Rp 0"></div>
                <div class="f"><label for="f-stat">Status pembayaran</label>
                    <select id="f-stat" name="payment_status"><?php foreach ($payOpts as $o): ?><option value="<?= e($o) ?>" <?= $o === $pendPay ? 'selected' : '' ?>><?= e(label($o)) ?></option><?php endforeach; ?></select></div>
            </div>
        </div>
        <div class="dlg-foot"><button type="button" class="btn" data-close>Batal</button><button type="submit" class="btn primary">Simpan</button></div>
    </form>
</dialog>

<dialog id="dlg-gen">
    <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="generate">
        <div class="dlg-head"><h3>Buat slip gaji massal</h3><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
        <div class="dlg-body">
            <p class="muted" style="margin-top:0">Membuat slip berstatus <b><?= e(label((string)$pendPay)) ?></b> untuk semua karyawan aktif yang belum punya slip di periode ini, memakai gaji pokok masing-masing. Tunjangan, lembur, dan potongan bisa diubah per slip setelahnya.</p>
            <div class="form-grid">
                <div class="f"><label for="g-month">Bulan</label>
                    <select id="g-month" name="period_month"><?php for ($m = 1; $m <= 12; $m++): ?><option value="<?= $m ?>" <?= $m === (int)date('n') ? 'selected' : '' ?>><?= e(bulan_nama($m)) ?></option><?php endfor; ?></select></div>
                <div class="f"><label for="g-year">Tahun</label><input type="number" id="g-year" name="period_year" min="2000" max="2100" value="<?= (int)date('Y') ?>"></div>
            </div>
        </div>
        <div class="dlg-foot"><button type="button" class="btn" data-close>Batal</button><button type="submit" class="btn primary">Buat slip</button></div>
    </form>
</dialog>
<?php
$oldJson = json_encode($old, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
$pendJson = json_encode((string)$pendPay);
$js = <<<JS
(function () {
    var dlg = document.getElementById('dlg');
    function f(id) { return document.getElementById(id); }
    function rp(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
    function calc() {
        var v = function (id) { return parseFloat(f(id).value) || 0; };
        f('f-net').value = rp(v('f-basic') + v('f-allow') + v('f-ot') - v('f-ded'));
    }
    document.querySelectorAll('[data-calc]').forEach(function (i) { i.addEventListener('input', calc); });
    f('f-emp').addEventListener('change', function () {
        var o = f('f-emp').selectedOptions[0];
        if (f('f-id').value === '0' && o && o.dataset.salary) { f('f-basic').value = o.dataset.salary; calc(); }
    });
    function fill(d, isNew) {
        f('dlg-title').textContent = isNew ? 'Tambah slip gaji' : 'Ubah slip gaji';
        f('f-id').value = d.id || 0;
        f('f-emp').value = d.employee_id || '';
        f('f-month').value = d.period_month || new Date().getMonth() + 1;
        f('f-year').value = d.period_year || new Date().getFullYear();
        f('f-basic').value = d.basic_salary || 0;
        f('f-allow').value = d.allowances || 0;
        f('f-ot').value = d.overtime_pay || 0;
        f('f-ded').value = d.deductions || 0;
        f('f-stat').value = d.payment_status || $pendJson;
        if (!f('f-stat').value && f('f-stat').options.length) { f('f-stat').selectedIndex = 0; }
        calc();
        dlg.showModal();
    }
    f('btn-add').addEventListener('click', function () { fill({}, true); });
    f('btn-gen').addEventListener('click', function () { f('dlg-gen').showModal(); });
    document.querySelectorAll('[data-edit]').forEach(function (b) {
        b.addEventListener('click', function () { fill(JSON.parse(b.getAttribute('data-edit')), false); });
    });
    var old = $oldJson;
    if (old) { fill(old, !old.id || old.id === '0'); }
})();
JS;
page_end($js);