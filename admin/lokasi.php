<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf('lokasi');
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'save') {
            $id     = (int)($_POST['id'] ?? 0);
            $code   = trim((string)($_POST['location_code'] ?? ''));
            $name   = trim((string)($_POST['location_name'] ?? ''));
            $addr   = trim((string)($_POST['address'] ?? ''));
            $latS   = trim((string)($_POST['latitude'] ?? ''));
            $lngS   = trim((string)($_POST['longitude'] ?? ''));
            $radius = (int)($_POST['radius_meters'] ?? 0);
            $outside = isset($_POST['allow_outside_radius']) ? 1 : 0;
            $act    = isset($_POST['is_active']) ? 1 : 0;

            $err = [];
            if ($code === '') $err[] = 'Kode lokasi wajib diisi.';
            if ($name === '') $err[] = 'Nama lokasi wajib diisi.';
            if (!is_numeric($latS) || (float)$latS < -90 || (float)$latS > 90) $err[] = 'Latitude harus antara -90 dan 90.';
            if (!is_numeric($lngS) || (float)$lngS < -180 || (float)$lngS > 180) $err[] = 'Longitude harus antara -180 dan 180.';
            if ($radius < 1) $err[] = 'Radius minimal 1 meter.';
            if (!$err) {
                $dup = db_val($conn, "SELECT id FROM attendance_locations WHERE location_code = ? AND id <> ? LIMIT 1", 'si', [$code, $id]);
                if ($dup) $err[] = 'Kode lokasi sudah dipakai.';
            }
            if ($err) {
                flash('error', implode(' ', $err));
                $_SESSION['old_loc'] = $_POST;
                redirect('lokasi');
            }
            $lat = (float)$latS;
            $lng = (float)$lngS;

            if ($id === 0) {
                db_exec($conn,
                    "INSERT INTO attendance_locations (location_code, location_name, address, latitude, longitude, radius_meters, allow_outside_radius, is_active)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                    'sssddiii', [$code, $name, $addr, $lat, $lng, $radius, $outside, $act]);
                flash('success', 'Lokasi ' . $name . ' berhasil ditambahkan.');
            } else {
                db_exec($conn,
                    "UPDATE attendance_locations SET location_code=?, location_name=?, address=?, latitude=?, longitude=?, radius_meters=?, allow_outside_radius=?, is_active=? WHERE id=?",
                    'sssddiiii', [$code, $name, $addr, $lat, $lng, $radius, $outside, $act, $id]);
                flash('success', 'Lokasi ' . $name . ' berhasil diperbarui.');
            }
        } elseif ($action === 'toggle') {
            db_exec($conn, "UPDATE attendance_locations SET is_active = 1 - is_active WHERE id = ?", 'i', [(int)($_POST['id'] ?? 0)]);
            flash('success', 'Status lokasi diperbarui.');
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $used = (int)db_val($conn, "SELECT COUNT(*) FROM attendance_logs WHERE location_id = ?", 'i', [$id]);
            if ($used > 0) {
                flash('error', 'Lokasi sudah dipakai di ' . $used . ' catatan absensi, tidak bisa dihapus. Nonaktifkan saja.');
            } else {
                db_exec($conn, "DELETE FROM attendance_locations WHERE id = ?", 'i', [$id]);
                flash('success', 'Lokasi dihapus.');
            }
        }
    } catch (mysqli_sql_exception $ex) {
        flash('error', 'Gagal menyimpan: ' . $ex->getMessage());
    }
    redirect('lokasi');
}

$rows = db_all($conn,
    "SELECT loc.*, (SELECT COUNT(*) FROM attendance_logs a WHERE a.location_id = loc.id) AS used
     FROM attendance_locations loc ORDER BY loc.is_active DESC, loc.location_name");

$old = $_SESSION['old_loc'] ?? null;
unset($_SESSION['old_loc']);

page_start('Lokasi Absen', 'lokasi');
?>
<section class="card">
    <div class="card-head">
        <p class="muted small" style="margin:0">Titik kantor/lokasi yang dipakai aplikasi mobile untuk memeriksa radius absen.</p>
        <button type="button" class="btn primary" id="btn-add"><?= icon('plus') ?>Tambah lokasi</button>
    </div>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Kode</th><th>Lokasi</th><th>Koordinat</th><th>Radius</th><th>Di luar radius</th><th>Absensi</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="8" class="empty">Belum ada lokasi.</td></tr><?php endif; ?>
        <?php foreach ($rows as $r):
            $data = [
                'id' => (int)$r['id'], 'location_code' => $r['location_code'], 'location_name' => $r['location_name'],
                'address' => $r['address'], 'latitude' => $r['latitude'], 'longitude' => $r['longitude'],
                'radius_meters' => (int)$r['radius_meters'], 'allow_outside_radius' => (int)$r['allow_outside_radius'], 'is_active' => (int)$r['is_active'],
            ];
        ?>
            <tr>
                <td class="nowrap"><b><?= e($r['location_code']) ?></b></td>
                <td><b><?= e($r['location_name']) ?></b><span class="sub"><?= e($r['address'] ?: '-') ?></span></td>
                <td class="nowrap"><a target="_blank" rel="noopener" href="https://www.google.com/maps?q=<?= e(rawurlencode($r['latitude'] . ',' . $r['longitude'])) ?>"><?= e(rtrim(rtrim((string)$r['latitude'], '0'), '.')) ?>, <?= e(rtrim(rtrim((string)$r['longitude'], '0'), '.')) ?></a></td>
                <td class="nowrap"><?= (int)$r['radius_meters'] ?> m</td>
                <td><?= (int)$r['allow_outside_radius'] === 1 ? '<span class="badge warn">Diizinkan</span>' : '<span class="badge info">Tidak</span>' ?></td>
                <td><?= (int)$r['used'] ?></td>
                <td><?= (int)$r['is_active'] === 1 ? '<span class="badge ok">Aktif</span>' : '<span class="badge bad">Nonaktif</span>' ?></td>
                <td>
                    <div class="actions">
                        <button type="button" class="btn sm" data-edit="<?= json_attr($data) ?>"><?= icon('edit') ?>Ubah</button>
                        <form method="post" data-confirm="<?= (int)$r['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?> lokasi ini?">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn sm" type="submit"><?= (int)$r['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                        </form>
                        <?php if ((int)$r['used'] === 0): ?>
                        <form method="post" data-confirm="Hapus lokasi <?= e($r['location_name']) ?>?">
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
</section>

<dialog id="dlg">
    <form method="post" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" id="f-id" value="0">
        <div class="dlg-head"><h3 id="dlg-title">Tambah lokasi</h3><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
        <div class="dlg-body">
            <div class="form-grid">
                <div class="f"><label for="f-code">Kode lokasi *</label><input type="text" id="f-code" name="location_code" required maxlength="50"></div>
                <div class="f"><label for="f-name">Nama lokasi *</label><input type="text" id="f-name" name="location_name" required maxlength="150"></div>
                <div class="f full"><label for="f-addr">Alamat</label><input type="text" id="f-addr" name="address" maxlength="255"></div>
                <div class="f"><label for="f-lat">Latitude *</label><input type="text" inputmode="decimal" id="f-lat" name="latitude" required placeholder="-7.9785570"></div>
                <div class="f"><label for="f-lng">Longitude *</label><input type="text" inputmode="decimal" id="f-lng" name="longitude" required placeholder="112.5971520"></div>
                <div class="f full"><span class="hint">Tip: di Google Maps, klik kanan pada titik kantor lalu klik koordinatnya untuk menyalin.</span></div>
                <div class="f"><label for="f-rad">Radius (meter) *</label><input type="number" id="f-rad" name="radius_meters" min="1" max="100000" required value="50"></div>
                <div class="f"></div>
                <div class="f full"><label class="check"><input type="checkbox" id="f-out" name="allow_outside_radius" value="1"> Izinkan absen di luar radius</label></div>
                <div class="f full"><label class="check"><input type="checkbox" id="f-active" name="is_active" value="1" checked> Lokasi aktif</label></div>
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
    function trimNum(v) { return v == null ? '' : String(v).replace(/0+$/, '').replace(/\.$/, ''); }
    function fill(d, isNew) {
        f('dlg-title').textContent = isNew ? 'Tambah lokasi' : 'Ubah lokasi';
        f('f-id').value = d.id || 0;
        f('f-code').value = d.location_code || '';
        f('f-name').value = d.location_name || '';
        f('f-addr').value = d.address || '';
        f('f-lat').value = isNew ? (d.latitude || '') : trimNum(d.latitude);
        f('f-lng').value = isNew ? (d.longitude || '') : trimNum(d.longitude);
        f('f-rad').value = d.radius_meters || 50;
        f('f-out').checked = String(d.allow_outside_radius) === '1';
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
        f('f-out').checked = !!old.allow_outside_radius;
        f('f-active').checked = !!old.is_active;
    }
})();
JS;
page_end($js);
