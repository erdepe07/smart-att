<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
require_login();

$me = current_admin();
$typeOpts = ['back_office', 'sales'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf('karyawan');
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'save') {
            $id        = (int)($_POST['id'] ?? 0);
            $code      = trim((string)($_POST['employee_code'] ?? ''));
            $name      = trim((string)($_POST['full_name'] ?? ''));
            $email     = trim((string)($_POST['email'] ?? ''));
            $dept      = trim((string)($_POST['department'] ?? ''));
            $pos       = trim((string)($_POST['position'] ?? ''));
            $managerId = (isset($_POST['manager_id']) && $_POST['manager_id'] !== '') ? (int)$_POST['manager_id'] : null;
            $type      = (string)($_POST['employee_type'] ?? 'back_office');
            $sal       = max(0, (float)($_POST['base_salary'] ?? 0));
            $act       = isset($_POST['is_active']) ? 1 : 0;
            $pass      = (string)($_POST['password'] ?? '');

            $err = [];
            if ($code === '') $err[] = 'Kode karyawan wajib diisi.';
            if ($name === '') $err[] = 'Nama wajib diisi.';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = 'Format email tidak valid.';
            if (!in_array($type, $typeOpts, true)) $err[] = 'Tipe karyawan tidak valid.';
            if ($id > 0 && $managerId !== null && $managerId === $id) $err[] = 'Atasan tidak boleh sama dengan karyawan itu sendiri.';
            if ($managerId !== null) {
                $mgrExists = db_val($conn, "SELECT id FROM employees WHERE id = ? LIMIT 1", 'i', [$managerId]);
                if (!$mgrExists) $err[] = 'Atasan yang dipilih tidak ditemukan.';
            }
            if ($id === 0 && strlen($pass) < 6) $err[] = 'Password minimal 6 karakter.';
            if ($id > 0 && $pass !== '' && strlen($pass) < 6) $err[] = 'Password baru minimal 6 karakter.';
            if ($id === (int)$me['employee_id'] && $act === 0) $err[] = 'Anda tidak bisa menonaktifkan akun sendiri.';
            if (!$err) {
                $dup = db_val($conn, "SELECT id FROM employees WHERE (employee_code = ? OR email = ?) AND id <> ? LIMIT 1", 'ssi', [$code, $email, $id]);
                if ($dup) $err[] = 'Kode karyawan atau email sudah dipakai karyawan lain.';
            }
            if ($err) {
                flash('error', implode(' ', $err));
                $_SESSION['old_emp'] = array_diff_key($_POST, ['password' => 1, 'csrf' => 1]);
                redirect('karyawan');
            }

            if ($id === 0) {
                db_exec($conn,
                    "INSERT INTO employees (employee_code, full_name, email, foto_profile, password, department, position, manager_id, employee_type, base_salary, is_active)
                     VALUES (?, ?, ?, '', ?, ?, ?, ?, ?, ?, ?)",
                    'ssssssisdi', [$code, $name, $email, password_hash($pass, PASSWORD_DEFAULT), $dept, $pos, $managerId, $type, $sal, $act]);
                flash('success', 'Karyawan ' . $name . ' berhasil ditambahkan.');
            } elseif ($pass !== '') {
                db_exec($conn,
                    "UPDATE employees SET employee_code=?, full_name=?, email=?, department=?, position=?, manager_id=?, employee_type=?, base_salary=?, is_active=?, password=? WHERE id=?",
                    'sssssisdisi', [$code, $name, $email, $dept, $pos, $managerId, $type, $sal, $act, password_hash($pass, PASSWORD_DEFAULT), $id]);
                flash('success', 'Data dan password ' . $name . ' berhasil diperbarui.');
            } else {
                db_exec($conn,
                    "UPDATE employees SET employee_code=?, full_name=?, email=?, department=?, position=?, manager_id=?, employee_type=?, base_salary=?, is_active=? WHERE id=?",
                    'sssssisdii', [$code, $name, $email, $dept, $pos, $managerId, $type, $sal, $act, $id]);
                flash('success', 'Data ' . $name . ' berhasil diperbarui.');
            }
        } elseif ($action === 'toggle') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id === (int)$me['employee_id']) {
                flash('error', 'Anda tidak bisa menonaktifkan akun sendiri.');
            } else {
                db_exec($conn, "UPDATE employees SET is_active = 1 - is_active WHERE id = ?", 'i', [$id]);
                flash('success', 'Status karyawan diperbarui.');
            }
        }
    } catch (mysqli_sql_exception $ex) {
        flash('error', 'Gagal menyimpan: ' . $ex->getMessage());
    }
    redirect('karyawan');
}

$q = trim((string)($_GET['q'] ?? ''));
$tipe = (string)($_GET['tipe'] ?? '');
$st = (string)($_GET['status'] ?? '');
$where = ['1=1'];
$types = '';
$params = [];
if ($q !== '') {
    $where[] = '(e.full_name LIKE ? OR e.employee_code LIKE ? OR e.email LIKE ? OR e.department LIKE ?)';
    $types .= 'ssss';
    for ($i = 0; $i < 4; $i++) $params[] = '%' . $q . '%';
}
if (in_array($tipe, $typeOpts, true)) { $where[] = 'e.employee_type = ?'; $types .= 's'; $params[] = $tipe; }
if ($st === '1' || $st === '0') { $where[] = 'e.is_active = ?'; $types .= 'i'; $params[] = (int)$st; }
$W = implode(' AND ', $where);

$per = 20;
$page = max(1, (int)($_GET['hal'] ?? 1));
$total = (int)db_val($conn, "SELECT COUNT(*) FROM employees e WHERE $W", $types, $params);
$page = min($page, max(1, (int)ceil($total / $per)));
$offset = ($page - 1) * $per;
$rows = db_all($conn,
    "SELECT e.id, e.employee_code, e.full_name, e.email, e.foto_profile, e.department, e.position,
            e.manager_id, m.full_name AS manager_name, m.position AS manager_position,
            e.employee_type, e.base_salary, e.is_active,
            (SELECT MAX(a.recorded_at) FROM attendance_logs a WHERE a.employee_id = e.id) AS last_att
     FROM employees e
     LEFT JOIN employees m ON m.id = e.manager_id
     WHERE $W ORDER BY e.full_name LIMIT $per OFFSET $offset", $types, $params);
$depts = db_all($conn, "SELECT DISTINCT department FROM employees WHERE department <> '' ORDER BY department");
$managers = db_all($conn, "SELECT id, employee_code, full_name, position, department, is_active FROM employees ORDER BY full_name");

$old = $_SESSION['old_emp'] ?? null;
unset($_SESSION['old_emp']);

page_start('Karyawan', 'karyawan');
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<style>
#dlg .select2-container { width: 100% !important; }
#dlg .select2-container .select2-selection--single {
    height: 38px;
    border: 1px solid var(--border, #cbd5e1);
    border-radius: 8px;
    display: flex;
    align-items: center;
}
#dlg .select2-container--default .select2-selection--single .select2-selection__arrow { height: 36px; }
</style>
<section class="card">
    <div class="card-head">
        <form method="get" class="filters" style="margin:0">
            <div class="f"><label for="q">Cari</label><input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Nama, kode, email, departemen"></div>
            <div class="f"><label for="tipe">Tipe</label>
                <select id="tipe" name="tipe"><option value="">Semua</option>
                <?php foreach ($typeOpts as $o): ?><option value="<?= e($o) ?>" <?= $tipe === $o ? 'selected' : '' ?>><?= e(label($o)) ?></option><?php endforeach; ?></select></div>
            <div class="f"><label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Semua</option>
                    <option value="1" <?= $st === '1' ? 'selected' : '' ?>>Aktif</option>
                    <option value="0" <?= $st === '0' ? 'selected' : '' ?>>Nonaktif</option>
                </select></div>
            <button class="btn primary" type="submit">Terapkan</button>
            <a class="btn" href="karyawan">Reset</a>
        </form>
        <button type="button" class="btn primary" id="btn-add"><?= icon('plus') ?>Tambah karyawan</button>
    </div>

    <p class="muted small" style="margin:0 0 10px"><b><?= $total ?></b> karyawan</p>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Karyawan</th><th>Departemen</th><th>Posisi</th><th>Atasan</th><th>Tipe</th><th class="right">Gaji pokok</th><th>Absen terakhir</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="9" class="empty">Tidak ada karyawan.</td></tr><?php endif; ?>
        <?php foreach ($rows as $r):
            $foto = foto_url($r['foto_profile']);
            $data = [
                'id' => (int)$r['id'], 'employee_code' => $r['employee_code'], 'full_name' => $r['full_name'],
                'email' => $r['email'], 'department' => $r['department'], 'position' => $r['position'],
                'manager_id' => $r['manager_id'] !== null ? (int)$r['manager_id'] : '',
                'employee_type' => $r['employee_type'], 'base_salary' => (float)$r['base_salary'], 'is_active' => (int)$r['is_active'],
            ];
        ?>
            <tr>
                <td>
                    <div class="person">
                        <?php if ($foto): ?>
                            <img class="avatar" loading="lazy" src="<?= e($foto) ?>" alt="" onerror="this.replaceWith(Object.assign(document.createElement('span'),{className:'avatar ph',textContent:'<?= e(initials($r['full_name'])) ?>'}))">
                        <?php else: ?>
                            <span class="avatar ph"><?= e(initials($r['full_name'])) ?></span>
                        <?php endif; ?>
                        <div><b><?= e($r['full_name']) ?></b><span class="sub"><?= e($r['employee_code']) ?> &middot; <?= e($r['email']) ?></span></div>
                    </div>
                </td>
                <td><?= e($r['department'] ?: '-') ?></td>
                <td><?= e($r['position'] ?: '-') ?></td>
                <td>
                    <?php if (!empty($r['manager_name'])): ?>
                        <div><b><?= e($r['manager_name']) ?></b><?php if (!empty($r['manager_position'])): ?><span class="sub"><?= e($r['manager_position']) ?></span><?php endif; ?></div>
                    <?php else: ?>
                        <span class="muted">-</span>
                    <?php endif; ?>
                </td>
                <td><?= e(label($r['employee_type'])) ?></td>
                <td class="right nowrap"><?= e(rupiah($r['base_salary'])) ?></td>
                <td class="nowrap"><?= $r['last_att'] ? e(tgl_jam($r['last_att'])) : '<span class="muted">Belum pernah</span>' ?></td>
                <td><?= (int)$r['is_active'] === 1 ? '<span class="badge ok">Aktif</span>' : '<span class="badge bad">Nonaktif</span>' ?></td>
                <td>
                    <div class="actions">
                        <button type="button" class="btn sm" data-edit="<?= json_attr($data) ?>"><?= icon('edit') ?>Ubah</button>
                        <?php if ((int)$r['id'] !== (int)$me['employee_id']): ?>
                        <form method="post" data-confirm="<?= (int)$r['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?> <?= e($r['full_name']) ?>?">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn sm <?= (int)$r['is_active'] === 1 ? 'danger' : 'ok' ?>" type="submit"><?= (int)$r['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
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
        <div class="dlg-head"><h3 id="dlg-title">Tambah karyawan</h3><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
        <div class="dlg-body">
            <div class="form-grid">
                <div class="f"><label for="f-code">Kode karyawan *</label><input type="text" id="f-code" name="employee_code" required maxlength="50"></div>
                <div class="f"><label for="f-name">Nama lengkap *</label><input type="text" id="f-name" name="full_name" required maxlength="150"></div>
                <div class="f full"><label for="f-email">Email *</label><input type="email" id="f-email" name="email" required maxlength="150"></div>
                <div class="f"><label for="f-dept">Departemen</label><input type="text" id="f-dept" name="department" list="dept-list" maxlength="100">
                    <datalist id="dept-list"><?php foreach ($depts as $d): ?><option value="<?= e($d['department']) ?>"><?php endforeach; ?></datalist></div>
                <div class="f"><label for="f-pos">Posisi</label><input type="text" id="f-pos" name="position" maxlength="100"></div>
                <div class="f full"><label for="f-manager">Atasan (SPV / Manager)</label>
                    <select id="f-manager" name="manager_id">
                        <option value="">-- Tidak ada atasan --</option>
                        <?php foreach ($managers as $m): ?>
                            <option value="<?= (int)$m['id'] ?>">
                                <?= e($m['full_name']) ?> (<?= e($m['employee_code']) ?><?= !empty($m['position']) ? ' - ' . e($m['position']) : '' ?><?= (int)$m['is_active'] === 0 ? ', Nonaktif' : '' ?>)
                            </option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="f"><label for="f-type">Tipe karyawan</label>
                    <select id="f-type" name="employee_type"><?php foreach ($typeOpts as $o): ?><option value="<?= e($o) ?>"><?= e(label($o)) ?></option><?php endforeach; ?></select></div>
                <div class="f"><label for="f-sal">Gaji pokok (Rp)</label><input type="number" id="f-sal" name="base_salary" min="0" step="1000" value="0"></div>
                <div class="f full"><label for="f-pass" id="l-pass">Password *</label><input type="password" id="f-pass" name="password" autocomplete="new-password">
                    <span class="hint" id="h-pass">Minimal 6 karakter.</span></div>
                <div class="f full"><label class="check"><input type="checkbox" id="f-active" name="is_active" value="1" checked> Akun aktif</label></div>
            </div>
        </div>
        <div class="dlg-foot"><button type="button" class="btn" data-close>Batal</button><button type="submit" class="btn primary">Simpan</button></div>
    </form>
</dialog>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<?php
$oldJson = json_encode($old, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
$js = <<<JS
(function () {
    var dlg = document.getElementById('dlg');
    function f(id) { return document.getElementById(id); }

    var hasSelect2 = !!(window.jQuery && jQuery.fn && jQuery.fn.select2);
    if (hasSelect2) {
        jQuery('#f-manager').select2({
            dropdownParent: jQuery('#dlg'),
            placeholder: '-- Tidak ada atasan --',
            allowClear: true,
            width: '100%'
        });
    }

    function setManagerOptions(currentId, selectedManagerId) {
        var sel = f('f-manager');
        var selfId = String(currentId || '');
        Array.prototype.forEach.call(sel.options, function (opt) {
            if (!opt.value) return;
            opt.disabled = (selfId !== '' && opt.value === selfId);
        });
        var val = (selectedManagerId && String(selectedManagerId) !== selfId) ? String(selectedManagerId) : '';
        sel.value = val;
        if (hasSelect2) {
            jQuery('#f-manager').val(val).trigger('change');
        }
    }

    function fill(d, isNew) {
        f('dlg-title').textContent = isNew ? 'Tambah karyawan' : 'Ubah karyawan';
        f('f-id').value = d.id || 0;
        f('f-code').value = d.employee_code || '';
        f('f-name').value = d.full_name || '';
        f('f-email').value = d.email || '';
        f('f-dept').value = d.department || '';
        f('f-pos').value = d.position || '';
        f('f-type').value = d.employee_type || 'back_office';
        f('f-sal').value = d.base_salary || 0;
        f('f-active').checked = isNew ? true : String(d.is_active) === '1';
        f('f-pass').value = '';
        f('f-pass').required = isNew;
        f('l-pass').textContent = isNew ? 'Password *' : 'Password baru';
        f('h-pass').textContent = isNew ? 'Minimal 6 karakter.' : 'Kosongkan jika tidak ingin mengubah password.';
        dlg.showModal();
        setManagerOptions(isNew ? '' : d.id, d.manager_id || '');
    }
    f('btn-add').addEventListener('click', function () { fill({}, true); });
    document.querySelectorAll('[data-edit]').forEach(function (b) {
        b.addEventListener('click', function () { fill(JSON.parse(b.getAttribute('data-edit')), false); });
    });
    var old = $oldJson;
    if (old) { fill(old, !old.id || old.id === '0'); f('f-active').checked = !!old.is_active; }
})();
JS;
page_end($js);