<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/schedule.php';
require_login();

$ready = schedule_tables_ready($conn);

/* ------------------------------------------------------------------ */
/* Aksi (POST)                                                        */
/* ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf('jam-kerja');
    $action = (string)($_POST['action'] ?? '');
    $back = 'jam-kerja';
    try {
        if ($action === 'install') {
            schedule_install($conn);
            flash('success', 'Tabel jam kerja dibuat dan shift reguler (08:00 - 17:00) ditambahkan.');
        } elseif (!$ready) {
            flash('error', 'Tabel jam kerja belum dibuat.');
        } elseif ($action === 'save') {
            $id    = (int)($_POST['id'] ?? 0);
            $code  = strtoupper(trim((string)($_POST['schedule_code'] ?? '')));
            $name  = trim((string)($_POST['schedule_name'] ?? ''));
            $start = norm_time($_POST['start_time'] ?? '');
            $end   = norm_time($_POST['end_time'] ?? '');
            $bsRaw = trim((string)($_POST['break_start'] ?? ''));
            $beRaw = trim((string)($_POST['break_end'] ?? ''));
            $bs    = norm_time($bsRaw);
            $be    = norm_time($beRaw);
            $tol   = (int)($_POST['late_tolerance_minutes'] ?? 0);
            $days  = parse_days(implode(',', array_filter((array)($_POST['work_days'] ?? []), 'is_scalar')));
            $isDef = isset($_POST['is_default']) ? 1 : 0;
            $isAct = isset($_POST['is_active']) ? 1 : 0;

            $existing = $id > 0 ? db_one($conn, "SELECT * FROM work_schedules WHERE id = ?", 'i', [$id]) : null;
            $totalRows = (int)db_val($conn, "SELECT COUNT(*) FROM work_schedules");
            if ($totalRows === 0) { $isDef = 1; $isAct = 1; }

            $err = [];
            if ($id > 0 && !$existing) $err[] = 'Shift tidak ditemukan.';
            if (!preg_match('/^[A-Z0-9_-]{1,30}$/', $code)) $err[] = 'Kode hanya boleh huruf, angka, - dan _ (maks. 30 karakter).';
            if ($name === '' || mb_strlen($name) > 100) $err[] = 'Nama shift wajib diisi (maks. 100 karakter).';
            if ($start === null || $end === null) $err[] = 'Jam masuk dan jam pulang wajib diisi dengan benar.';
            elseif ($start === $end) $err[] = 'Jam masuk dan jam pulang tidak boleh sama.';
            if (($bsRaw !== '') !== ($beRaw !== '')) $err[] = 'Isi kedua jam istirahat, atau kosongkan keduanya.';
            elseif ($bsRaw !== '' && ($bs === null || $be === null)) $err[] = 'Format jam istirahat tidak valid.';
            if ($tol < 0 || $tol > 240) $err[] = 'Toleransi terlambat harus antara 0 dan 240 menit.';
            if (!$days) $err[] = 'Pilih minimal satu hari kerja.';
            if ($isDef && !$isAct) $err[] = 'Shift default harus berstatus aktif.';
            if ($existing && (int)$existing['is_default'] === 1 && !$isDef) {
                $err[] = 'Harus ada satu shift default. Jadikan shift lain sebagai default untuk memindahkannya.';
            }
            if ($existing && (int)$existing['is_active'] === 1 && !$isAct) {
                $used = (int)db_val($conn, "SELECT COUNT(*) FROM employee_work_schedules WHERE schedule_id = ?", 'i', [$id]);
                if ($used > 0) $err[] = 'Shift masih dipakai ' . $used . ' karyawan, pindahkan mereka dulu sebelum menonaktifkan.';
            }
            if (!$err && db_val($conn, "SELECT id FROM work_schedules WHERE schedule_code = ? AND id <> ? LIMIT 1", 'si', [$code, $id])) {
                $err[] = 'Kode shift sudah dipakai.';
            }
            if ($err) {
                flash('error', implode(' ', $err));
                $_SESSION['old_sch'] = array_diff_key($_POST, ['csrf' => 1]);
                redirect($back);
            }

            $daysStr = implode(',', $days);
            $conn->begin_transaction();
            try {
                if ($isDef) {
                    db_exec($conn, "UPDATE work_schedules SET is_default = 0 WHERE id <> ?", 'i', [$id]);
                }
                if ($id === 0) {
                    db_exec($conn,
                        "INSERT INTO work_schedules (schedule_code, schedule_name, start_time, end_time, break_start, break_end, late_tolerance_minutes, work_days, is_default, is_active)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                        'ssssssisii', [$code, $name, $start, $end, $bs, $be, $tol, $daysStr, $isDef, $isAct]);
                } else {
                    db_exec($conn,
                        "UPDATE work_schedules SET schedule_code=?, schedule_name=?, start_time=?, end_time=?, break_start=?, break_end=?, late_tolerance_minutes=?, work_days=?, is_default=?, is_active=?
                         WHERE id=?",
                        'ssssssisiii', [$code, $name, $start, $end, $bs, $be, $tol, $daysStr, $isDef, $isAct, $id]);
                }
                $conn->commit();
            } catch (Throwable $t) {
                $conn->rollback();
                throw $t;
            }
            flash('success', 'Shift ' . $name . ($id === 0 ? ' berhasil ditambahkan.' : ' berhasil diperbarui.'));
        } elseif ($action === 'toggle') {
            $id = (int)($_POST['id'] ?? 0);
            $row = db_one($conn, "SELECT * FROM work_schedules WHERE id = ?", 'i', [$id]);
            if (!$row) {
                flash('error', 'Shift tidak ditemukan.');
            } elseif ((int)$row['is_default'] === 1) {
                flash('error', 'Shift default tidak bisa dinonaktifkan. Jadikan shift lain sebagai default dulu.');
            } else {
                $used = (int)db_val($conn, "SELECT COUNT(*) FROM employee_work_schedules WHERE schedule_id = ?", 'i', [$id]);
                if ((int)$row['is_active'] === 1 && $used > 0) {
                    flash('error', 'Shift masih dipakai ' . $used . ' karyawan, pindahkan mereka dulu sebelum menonaktifkan.');
                } else {
                    db_exec($conn, "UPDATE work_schedules SET is_active = 1 - is_active WHERE id = ?", 'i', [$id]);
                    flash('success', 'Status shift diperbarui.');
                }
            }
        } elseif ($action === 'setdefault') {
            $id = (int)($_POST['id'] ?? 0);
            $row = db_one($conn, "SELECT * FROM work_schedules WHERE id = ?", 'i', [$id]);
            if (!$row || (int)$row['is_active'] !== 1) {
                flash('error', 'Hanya shift aktif yang bisa dijadikan default.');
            } else {
                $conn->begin_transaction();
                try {
                    db_exec($conn, "UPDATE work_schedules SET is_default = 0 WHERE id <> ?", 'i', [$id]);
                    db_exec($conn, "UPDATE work_schedules SET is_default = 1 WHERE id = ?", 'i', [$id]);
                    $conn->commit();
                } catch (Throwable $t) {
                    $conn->rollback();
                    throw $t;
                }
                flash('success', 'Shift ' . $row['schedule_name'] . ' dijadikan default.');
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $row = db_one($conn, "SELECT * FROM work_schedules WHERE id = ?", 'i', [$id]);
            $used = (int)db_val($conn, "SELECT COUNT(*) FROM employee_work_schedules WHERE schedule_id = ?", 'i', [$id]);
            if (!$row) {
                flash('error', 'Shift tidak ditemukan.');
            } elseif ((int)$row['is_default'] === 1) {
                flash('error', 'Shift default tidak bisa dihapus.');
            } elseif ($used > 0) {
                flash('error', 'Shift masih dipakai ' . $used . ' karyawan, tidak bisa dihapus.');
            } else {
                db_exec($conn, "DELETE FROM work_schedules WHERE id = ?", 'i', [$id]);
                flash('success', 'Shift dihapus.');
            }
        } elseif ($action === 'assign') {
            $sid = (int)($_POST['schedule_id'] ?? 0);   // 0 = kembali ke default
            $ids = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['employee_ids'] ?? [])), function ($v) { return $v > 0; })));
            if (!$ids) {
                flash('error', 'Pilih minimal satu karyawan.');
            } elseif ($sid > 0 && !db_val($conn, "SELECT id FROM work_schedules WHERE id = ? AND is_active = 1", 'i', [$sid])) {
                flash('error', 'Shift tujuan tidak ditemukan atau tidak aktif.');
            } else {
                $in = implode(',', array_fill(0, count($ids), '?'));
                $idTypes = str_repeat('i', count($ids));
                // hanya ID yang benar-benar ada di tabel employees yang dihitung/diproses
                $valid = (int)db_val($conn, "SELECT COUNT(*) FROM employees WHERE id IN ($in)", $idTypes, $ids);
                if ($valid === 0) {
                    flash('error', 'Karyawan yang dipilih tidak ditemukan.');
                } elseif ($sid === 0) {
                    db_exec($conn, "DELETE FROM employee_work_schedules WHERE employee_id IN ($in)", $idTypes, $ids);
                    flash('success', $valid . ' karyawan dikembalikan ke shift default.');
                } else {
                    db_exec($conn,
                        "REPLACE INTO employee_work_schedules (employee_id, schedule_id) SELECT id, ? FROM employees WHERE id IN ($in)",
                        'i' . $idTypes, array_merge([$sid], $ids));
                    flash('success', 'Shift diterapkan ke ' . $valid . ' karyawan.');
                }
            }
            if (!empty($_POST['back']) && preg_match('/^[a-z0-9_=&%.\\[\\]-]*$/i', (string)$_POST['back'])) {
                $back .= '?' . $_POST['back'];
            }
        }
    } catch (mysqli_sql_exception $ex) {
        flash('error', 'Gagal memproses: ' . $ex->getMessage()
            . ($action === 'install' ? ' Jika akun database tidak punya izin CREATE, jalankan SQL di bawah secara manual.' : ''));
    }
    redirect($back);
}

/* ------------------------------------------------------------------ */
/* Tampilan                                                           */
/* ------------------------------------------------------------------ */
if (!$ready) {
    page_start('Jam Kerja', 'jamkerja');
    ?>
    <section class="card">
        <h3>Modul jam kerja belum diaktifkan</h3>
        <p class="muted" style="margin-top:0">Modul ini memakai <b>dua tabel baru</b> (<code>work_schedules</code> dan <code>employee_work_schedules</code>).
        Tabel yang sudah ada dan aplikasi mobile tidak diubah sama sekali.</p>
        <form method="post" style="margin:14px 0">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="install">
            <button class="btn primary" type="submit"><?= icon('plus') ?>Buat tabel otomatis</button>
        </form>
        <p class="muted small">Atau jalankan SQL berikut secara manual (misalnya di MySQL Workbench), lalu muat ulang halaman ini:</p>
        <pre class="code"><?= e(schedule_schema_sql()) ?></pre>
    </section>
    <?php
    page_end();
    exit;
}

$schedules = db_all($conn,
    "SELECT s.*, (SELECT COUNT(*) FROM employee_work_schedules w WHERE w.schedule_id = s.id) AS used
     FROM work_schedules s ORDER BY s.is_active DESC, s.is_default DESC, s.start_time, s.schedule_name");
$default = null;
$activeSchedules = [];
foreach ($schedules as $s) {
    if ((int)$s['is_default'] === 1) $default = $s;
    if ((int)$s['is_active'] === 1) $activeSchedules[] = $s;
}

$activeEmp = (int)db_val($conn, "SELECT COUNT(*) FROM employees WHERE is_active = 1");
$customEmp = (int)db_val($conn,
    "SELECT COUNT(*) FROM employee_work_schedules w JOIN employees e ON e.id = w.employee_id WHERE e.is_active = 1");

// Daftar penugasan karyawan
$q    = trim((string)($_GET['q'] ?? ''));
$dept = trim((string)($_GET['dept'] ?? ''));
$fs   = (string)($_GET['shift'] ?? '');
$where = ['e.is_active = 1'];
$types = '';
$params = [];
if ($q !== '') {
    $where[] = '(e.full_name LIKE ? OR e.employee_code LIKE ?)';
    $types .= 'ss'; $params[] = '%' . $q . '%'; $params[] = '%' . $q . '%';
}
if ($dept !== '') { $where[] = 'e.department = ?'; $types .= 's'; $params[] = $dept; }
if ($fs === 'default') { $where[] = 'w.employee_id IS NULL'; }
elseif (ctype_digit($fs) && (int)$fs > 0) { $where[] = 'w.schedule_id = ?'; $types .= 'i'; $params[] = (int)$fs; }
$W = implode(' AND ', $where);
$join = "FROM employees e
         LEFT JOIN employee_work_schedules w ON w.employee_id = e.id
         LEFT JOIN work_schedules s ON s.id = w.schedule_id";

$per = 25;
$page = max(1, (int)($_GET['hal'] ?? 1));
$total = (int)db_val($conn, "SELECT COUNT(*) $join WHERE $W", $types, $params);
$page = min($page, max(1, (int)ceil($total / $per)));
$offset = ($page - 1) * $per;
$emps = db_all($conn,
    "SELECT e.id, e.employee_code, e.full_name, e.department, e.position, w.schedule_id,
            s.schedule_name, s.start_time, s.end_time
     $join WHERE $W ORDER BY e.full_name LIMIT $per OFFSET $offset", $types, $params);
$depts = db_all($conn, "SELECT DISTINCT department FROM employees WHERE department <> '' AND is_active = 1 ORDER BY department");

$backQs = http_build_query(array_filter(['q' => $q, 'dept' => $dept, 'shift' => $fs, 'hal' => $page > 1 ? $page : null]), '', '&', PHP_QUERY_RFC3986);

$old = $_SESSION['old_sch'] ?? null;
unset($_SESSION['old_sch']);

page_start('Jam Kerja', 'jamkerja');
?>
<?php if (!$default): ?>
    <div class="flash info">Belum ada shift default. Karyawan tanpa shift khusus tidak punya jam kerja acuan. Jadikan salah satu shift sebagai default.</div>
<?php endif; ?>

<section class="stats">
    <div class="stat"><span class="ic"><?= icon('clock') ?></span><div><span>Shift aktif</span><b><?= count($activeSchedules) ?></b></div></div>
    <div class="stat"><span class="ic ok"><?= icon('users') ?></span><div><span>Memakai shift default</span><b><?= max(0, $activeEmp - $customEmp) ?></b></div></div>
    <div class="stat"><span class="ic warn"><?= icon('users') ?></span><div><span>Memakai shift khusus</span><b><?= $customEmp ?></b></div></div>
</section>

<section class="card">
    <div class="card-head">
        <div>
            <h3>Master shift</h3>
            <p class="muted small" style="margin:0">Jam masuk/pulang, istirahat, toleransi terlambat, dan hari kerja. Karyawan tanpa shift khusus memakai shift default.</p>
        </div>
        <button type="button" class="btn primary" id="btn-add"><?= icon('plus') ?>Tambah shift</button>
    </div>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Shift</th><th>Jam kerja</th><th>Istirahat</th><th>Durasi</th><th>Toleransi</th><th>Hari kerja</th><th>Karyawan</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php if (!$schedules): ?><tr><td colspan="9" class="empty">Belum ada shift.</td></tr><?php endif; ?>
        <?php foreach ($schedules as $s):
            $overnight = strcmp(substr($s['end_time'], 0, 5), substr($s['start_time'], 0, 5)) <= 0;
            $mins = work_minutes($s['start_time'], $s['end_time'], $s['break_start'], $s['break_end']);
            $data = [
                'id' => (int)$s['id'], 'schedule_code' => $s['schedule_code'], 'schedule_name' => $s['schedule_name'],
                'start_time' => hm($s['start_time']), 'end_time' => hm($s['end_time']),
                'break_start' => $s['break_start'] ? hm($s['break_start']) : '', 'break_end' => $s['break_end'] ? hm($s['break_end']) : '',
                'late_tolerance_minutes' => (int)$s['late_tolerance_minutes'], 'work_days' => $s['work_days'],
                'is_default' => (int)$s['is_default'], 'is_active' => (int)$s['is_active'],
            ];
        ?>
            <tr>
                <td>
                    <b><?= e($s['schedule_name']) ?></b> <?= (int)$s['is_default'] === 1 ? '<span class="badge info">Default</span>' : '' ?>
                    <span class="sub"><?= e($s['schedule_code']) ?></span>
                </td>
                <td class="nowrap"><b><?= e(hm($s['start_time'])) ?> &ndash; <?= e(hm($s['end_time'])) ?></b><?= $overnight ? '<span class="sub">lewat tengah malam (+1 hari)</span>' : '' ?></td>
                <td class="nowrap"><?= $s['break_start'] ? e(hm($s['break_start'])) . ' &ndash; ' . e(hm($s['break_end'])) : '<span class="muted">-</span>' ?></td>
                <td class="nowrap"><?= e(dur_label($mins)) ?></td>
                <td class="nowrap"><?= (int)$s['late_tolerance_minutes'] ?> mnt</td>
                <td class="nowrap"><?= e(days_label($s['work_days'])) ?></td>
                <td><?= (int)$s['used'] ?></td>
                <td><?= (int)$s['is_active'] === 1 ? '<span class="badge ok">Aktif</span>' : '<span class="badge bad">Nonaktif</span>' ?></td>
                <td>
                    <div class="actions">
                        <button type="button" class="btn sm" data-edit="<?= json_attr($data) ?>"><?= icon('edit') ?>Ubah</button>
                        <?php if ((int)$s['is_default'] !== 1 && (int)$s['is_active'] === 1): ?>
                        <form method="post" data-confirm="Jadikan <?= e($s['schedule_name']) ?> sebagai shift default?">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="setdefault"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                            <button class="btn sm" type="submit">Jadikan default</button>
                        </form>
                        <?php endif; ?>
                        <?php if ((int)$s['is_default'] !== 1): ?>
                        <form method="post" data-confirm="<?= (int)$s['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?> shift <?= e($s['schedule_name']) ?>?">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                            <button class="btn sm" type="submit"><?= (int)$s['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                        </form>
                        <?php if ((int)$s['used'] === 0): ?>
                        <form method="post" data-confirm="Hapus shift <?= e($s['schedule_name']) ?>?">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                            <button class="btn sm danger" type="submit">Hapus</button>
                        </form>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>

<section class="card" id="penugasan">
    <div class="card-head"><div><h3>Penugasan karyawan</h3>
        <p class="muted small" style="margin:0">Centang karyawan, pilih shift tujuan, lalu terapkan. Hanya karyawan aktif yang ditampilkan.</p></div></div>

    <form method="get" class="filters">
        <div class="f"><label for="q">Cari nama / kode</label><input type="search" id="q" name="q" value="<?= e($q) ?>"></div>
        <div class="f"><label for="dept">Departemen</label>
            <select id="dept" name="dept"><option value="">Semua</option>
            <?php foreach ($depts as $d): ?><option value="<?= e($d['department']) ?>" <?= $dept === $d['department'] ? 'selected' : '' ?>><?= e($d['department']) ?></option><?php endforeach; ?></select></div>
        <div class="f"><label for="shift">Shift saat ini</label>
            <select id="shift" name="shift">
                <option value="">Semua</option>
                <option value="default" <?= $fs === 'default' ? 'selected' : '' ?>>Memakai default</option>
                <?php foreach ($schedules as $s): ?><option value="<?= (int)$s['id'] ?>" <?= $fs === (string)$s['id'] ? 'selected' : '' ?>><?= e($s['schedule_name']) ?></option><?php endforeach; ?>
            </select></div>
        <button class="btn primary" type="submit">Terapkan</button>
        <a class="btn" href="jam-kerja#penugasan">Reset</a>
    </form>

    <form method="post" id="assign-form">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="assign">
        <input type="hidden" name="back" value="<?= e($backQs) ?>">
        <div class="bulkbar">
            <span><b id="sel-count">0</b> dipilih</span>
            <select name="schedule_id" id="target" aria-label="Shift tujuan">
                <option value="">Pilih shift tujuan...</option>
                <option value="0">Kembali ke shift default<?= $default ? ' (' . e($default['schedule_name']) . ')' : '' ?></option>
                <?php foreach ($activeSchedules as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['schedule_name']) ?> (<?= e(hm($s['start_time'])) ?>&ndash;<?= e(hm($s['end_time'])) ?>)</option><?php endforeach; ?>
            </select>
            <button class="btn primary" type="submit" id="btn-assign" disabled>Terapkan ke terpilih</button>
        </div>

        <div class="table-wrap">
        <table>
            <thead><tr><th style="width:36px"><input type="checkbox" id="chk-all" aria-label="Pilih semua di halaman ini"></th><th>Karyawan</th><th>Departemen</th><th>Posisi</th><th>Shift saat ini</th></tr></thead>
            <tbody>
            <?php if (!$emps): ?><tr><td colspan="5" class="empty">Tidak ada karyawan untuk filter ini.</td></tr><?php endif; ?>
            <?php foreach ($emps as $r): ?>
                <tr>
                    <td><input type="checkbox" class="chk" name="employee_ids[]" value="<?= (int)$r['id'] ?>" aria-label="Pilih <?= e($r['full_name']) ?>"></td>
                    <td><b><?= e($r['full_name']) ?></b><span class="sub"><?= e($r['employee_code']) ?></span></td>
                    <td><?= e($r['department'] ?: '-') ?></td>
                    <td><?= e($r['position'] ?: '-') ?></td>
                    <td>
                        <?php if ($r['schedule_id']): ?>
                            <span class="badge info"><?= e($r['schedule_name']) ?></span>
                            <span class="sub"><?= e(hm($r['start_time'])) ?> &ndash; <?= e(hm($r['end_time'])) ?></span>
                        <?php elseif ($default): ?>
                            <span class="muted">Default</span> &middot; <?= e($default['schedule_name']) ?>
                            <span class="sub"><?= e(hm($default['start_time'])) ?> &ndash; <?= e(hm($default['end_time'])) ?></span>
                        <?php else: ?>
                            <span class="muted">Belum ada</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </form>
    <?= pager($total, $page, $per) ?>
</section>

<dialog id="dlg">
    <form method="post" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" id="f-id" value="0">
        <div class="dlg-head"><h3 id="dlg-title">Tambah shift</h3><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
        <div class="dlg-body">
            <div class="form-grid">
                <div class="f"><label for="f-code">Kode shift *</label><input type="text" id="f-code" name="schedule_code" required maxlength="30" placeholder="PAGI"></div>
                <div class="f"><label for="f-name">Nama shift *</label><input type="text" id="f-name" name="schedule_name" required maxlength="100" placeholder="Shift pagi"></div>
                <div class="f"><label for="f-start">Jam masuk *</label><input type="time" id="f-start" name="start_time" required value="08:00"></div>
                <div class="f"><label for="f-end">Jam pulang *</label><input type="time" id="f-end" name="end_time" required value="17:00"></div>
                <div class="f full"><span class="hint">Jika jam pulang lebih kecil dari jam masuk (mis. 22:00 &rarr; 06:00), shift dianggap lewat tengah malam.</span></div>
                <div class="f"><label for="f-bs">Mulai istirahat</label><input type="time" id="f-bs" name="break_start"></div>
                <div class="f"><label for="f-be">Selesai istirahat</label><input type="time" id="f-be" name="break_end"></div>
                <div class="f"><label for="f-tol">Toleransi terlambat (menit)</label><input type="number" id="f-tol" name="late_tolerance_minutes" min="0" max="240" value="0"></div>
                <div class="f"></div>
                <div class="f full"><label>Hari kerja *</label>
                    <div class="days" id="days">
                        <?php foreach (day_names() as $n => $label): ?>
                            <label class="day-chip"><input type="checkbox" name="work_days[]" value="<?= $n ?>"><span><?= e($label) ?></span></label>
                        <?php endforeach; ?>
                    </div></div>
                <div class="f full"><label class="check"><input type="checkbox" id="f-def" name="is_default" value="1"> Jadikan shift default (dipakai karyawan tanpa shift khusus)</label></div>
                <div class="f full"><label class="check"><input type="checkbox" id="f-active" name="is_active" value="1" checked> Shift aktif</label></div>
            </div>
        </div>
        <div class="dlg-foot"><button type="button" class="btn" data-close>Batal</button><button type="submit" class="btn primary">Simpan</button></div>
    </form>
</dialog>
<?php
$oldJson = json_encode($old, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
$js = <<<JS
(function () {
    var dlg = document.getElementById('dlg');
    function f(id) { return document.getElementById(id); }
    function t5(v) { return String(v || '').slice(0, 5); }
    function fill(d, isNew) {
        f('dlg-title').textContent = isNew ? 'Tambah shift' : 'Ubah shift';
        f('f-id').value = d.id || 0;
        f('f-code').value = d.schedule_code || '';
        f('f-name').value = d.schedule_name || '';
        f('f-start').value = t5(d.start_time) || '08:00';
        f('f-end').value = t5(d.end_time) || '17:00';
        f('f-bs').value = t5(d.break_start);
        f('f-be').value = t5(d.break_end);
        f('f-tol').value = d.late_tolerance_minutes || 0;
        var days = Array.isArray(d.work_days) ? d.work_days.map(String) : String(d.work_days || '1,2,3,4,5').split(',');
        document.querySelectorAll('#days input').forEach(function (i) { i.checked = days.indexOf(i.value) > -1; });
        f('f-def').checked = String(d.is_default) === '1';
        f('f-active').checked = isNew ? true : String(d.is_active) === '1';
        dlg.showModal();
    }
    f('btn-add').addEventListener('click', function () { fill({}, true); });
    document.querySelectorAll('[data-edit]').forEach(function (b) {
        b.addEventListener('click', function () { fill(JSON.parse(b.getAttribute('data-edit')), false); });
    });
    var old = $oldJson;
    if (old) {
        fill(old, !old.id || old.id === '0');
        f('f-def').checked = !!old.is_default;
        f('f-active').checked = !!old.is_active;
    }

    // penugasan: pilih semua + hitung terpilih
    var all = f('chk-all'), btn = f('btn-assign'), target = f('target'), cnt = f('sel-count');
    var boxes = Array.prototype.slice.call(document.querySelectorAll('.chk'));
    function sync() {
        var n = boxes.filter(function (b) { return b.checked; }).length;
        cnt.textContent = n;
        btn.disabled = n === 0 || target.value === '';
        if (all) all.checked = boxes.length > 0 && n === boxes.length;
    }
    if (all) all.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = all.checked; }); sync(); });
    boxes.forEach(function (b) { b.addEventListener('change', sync); });
    target.addEventListener('change', sync);
    f('assign-form').addEventListener('submit', function (ev) {
        var n = boxes.filter(function (b) { return b.checked; }).length;
        var label = target.options[target.selectedIndex].text;
        if (!confirm('Terapkan "' + label + '" ke ' + n + ' karyawan?')) ev.preventDefault();
    });
    sync();
})();
JS;
page_end($js);
