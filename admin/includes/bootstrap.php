<?php
// Bootstrap panel admin: session, koneksi, dan fungsi bantu bersama.
// Kompatibel PHP 7.4+. Tidak mengubah config/database.php.

require_once __DIR__ . '/../config.php';

date_default_timezone_set('Asia/Jakarta');
ini_set('display_errors', '0');

session_name(ADMIN_SESSION_NAME);
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => !empty($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

set_exception_handler(function ($e) {
    error_log('[admin] ' . $e->getMessage());
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo '<!doctype html><meta charset="utf-8"><title>Terjadi kesalahan</title>'
        . '<body style="font:15px system-ui,sans-serif;padding:32px;max-width:640px;margin:auto">'
        . '<h2>Terjadi kesalahan</h2><p>' . (ADMIN_DEBUG
            ? htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')
            : 'Terjadi gangguan pada server. Silakan coba lagi, atau hubungi administrator bila terus berulang.') . '</p>'
        . '<p><a href="index">Kembali ke dashboard</a></p></body>';
    exit;
});

// Koneksi database milik Anda (file ini hanya dibaca, tidak diubah)
require_once __DIR__ . '/../../config/database.php';
$conn->query("SET time_zone = '+07:00'");

/* ------------------------------------------------------------------ */
/* Umum                                                               */
/* ------------------------------------------------------------------ */

function e($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check($token): bool {
    return !empty($_SESSION['csrf']) && is_string($token) && hash_equals($_SESSION['csrf'], $token);
}

function is_logged_in(): bool {
    return !empty($_SESSION['admin']['employee_id']);
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: login');
        exit;
    }
    // Cek ulang status akun di database setiap request, supaya admin yang
    // dinonaktifkan / dipindah departemen langsung kehilangan akses.
    global $conn;
    $row = db_one($conn, "SELECT full_name, department, is_active, foto_profile FROM employees WHERE id = ?", 'i', [(int)$_SESSION['admin']['employee_id']]);
    $allowed = array_map('strtoupper', ADMIN_ALLOWED_DEPARTMENTS);
    if (!$row || (int)$row['is_active'] !== 1 || !in_array(strtoupper((string)$row['department']), $allowed, true)) {
        unset($_SESSION['admin']);
        session_regenerate_id(true);
        flash('error', 'Akses Anda ke panel admin sudah tidak berlaku.');
        header('Location: login');
        exit;
    }
    $_SESSION['admin']['full_name'] = (string)$row['full_name'];
    $_SESSION['admin']['department'] = (string)$row['department'];
    // Alamat foto dihitung ulang tiap request (tidak disimpan permanen di session)
    $_SESSION['admin']['foto'] = foto_url($row['foto_profile'] ?? null);
}

function current_admin(): array {
    return $_SESSION['admin'] ?? [];
}

function foto_url($raw): ?string {
    $raw = trim((string)$raw);
    if ($raw === '') return null;
    if (preg_match('#^https?://#i', $raw)) return $raw;
    $clean = ltrim($raw, '/');
    // Path di database tersimpan 'att/uploads/...'; awalan 'att/' dibuang lalu
    // diganti sesuai lokasi panel (otomatis) atau FOTO_BASE_URL bila diisi.
    if (strncmp($clean, 'att/', 4) === 0) $clean = substr($clean, 4);
    if (FOTO_BASE_URL !== '') {
        return rtrim(FOTO_BASE_URL, '/') . '/' . FOTO_PATH_PREFIX . $clean;
    }
    $root = rtrim(str_replace('\\', '/', dirname(dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/admin/x.php')))), '/');
    return $root . '/' . $clean;
}

function redirect(string $to): void {
    header('Location: ' . $to);
    exit;
}

function flash(string $type, string $msg): void {
    $_SESSION['flash'][] = ['t' => $type, 'm' => $msg];
}

function flash_pull(): array {
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// Hentikan request POST bila token CSRF salah
function check_csrf(string $backTo): void {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        flash('error', 'Sesi tidak valid, silakan coba lagi.');
        redirect($backTo);
    }
    audit_begin($backTo);
}

/* ------------------------------------------------------------------ */
/* Database                                                           */
/* ------------------------------------------------------------------ */

function db_all(mysqli $c, string $sql, string $types = '', array $params = []): array {
    $st = $c->prepare($sql);
    if ($types !== '') {
        $st->bind_param($types, ...$params);
    }
    $st->execute();
    $res = $st->get_result();
    $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    $st->close();
    return $rows;
}

function db_one(mysqli $c, string $sql, string $types = '', array $params = []): ?array {
    $rows = db_all($c, $sql, $types, $params);
    return $rows[0] ?? null;
}

function db_val(mysqli $c, string $sql, string $types = '', array $params = []) {
    $row = db_one($c, $sql, $types, $params);
    return $row ? array_values($row)[0] : null;
}

// Mengembalikan jumlah baris terpengaruh
function db_exec(mysqli $c, string $sql, string $types = '', array $params = []): int {
    $st = $c->prepare($sql);
    if ($types !== '') {
        $st->bind_param($types, ...$params);
    }
    $st->execute();
    $n = $st->affected_rows;
    $st->close();
    return (int)$n;
}

// Nilai-nilai ENUM sebuah kolom (kosong bila bukan ENUM)
function enum_values(mysqli $c, string $table, string $col): array {
    static $cache = [];
    $key = $table . '.' . $col;
    if (isset($cache[$key])) return $cache[$key];
    $vals = [];
    $r = $c->query("SHOW COLUMNS FROM `" . str_replace('`', '', $table) . "` LIKE '" . $c->real_escape_string($col) . "'");
    $row = $r ? $r->fetch_assoc() : null;
    if ($row && preg_match("/^enum\((.*)\)$/i", $row['Type'], $m)) {
        preg_match_all("/'((?:[^']|'')*)'/", $m[1], $mm);
        foreach ($mm[1] as $v) $vals[] = str_replace("''", "'", $v);
    }
    return $cache[$key] = $vals;
}

// Pilihan untuk filter: ENUM bila ada, kalau tidak nilai DISTINCT dari tabel
function column_options(mysqli $c, string $table, string $col): array {
    $vals = enum_values($c, $table, $col);
    if ($vals) return $vals;
    $t = str_replace('`', '', $table);
    $k = str_replace('`', '', $col);
    $rows = db_all($c, "SELECT DISTINCT `$k` AS v FROM `$t` WHERE `$k` IS NOT NULL AND `$k` <> '' ORDER BY 1");
    return array_map(function ($r) { return (string)$r['v']; }, $rows);
}

// Pilih nilai enum: cocok persis, kalau tidak yang memuat kata kunci.
// Jika kolom bukan ENUM, pakai nilai persis yang diminta.
function enum_pick(array $vals, string $exact, string $needle): ?string {
    if (!$vals) return $exact;
    if (in_array($exact, $vals, true)) return $exact;
    foreach ($vals as $v) {
        if (stripos($v, $needle) !== false) return $v;
    }
    return null;
}

/* ------------------------------------------------------------------ */
/* Tampilan                                                           */
/* ------------------------------------------------------------------ */

function bulan_nama(int $m, bool $short = false): string {
    $full = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $name = $full[$m] ?? '';
    return $short ? mb_substr($name, 0, 3) : $name;
}

function tgl($d): string {
    if (!$d || strncmp((string)$d, '0000', 4) === 0) return '-';
    $t = strtotime((string)$d);
    if (!$t) return '-';
    return date('d', $t) . ' ' . bulan_nama((int)date('n', $t), true) . ' ' . date('Y', $t);
}

function tgl_jam($d): string {
    if (!$d || strncmp((string)$d, '0000', 4) === 0) return '-';
    $t = strtotime((string)$d);
    if (!$t) return '-';
    return tgl($d) . ', ' . date('H:i', $t);
}

function rupiah($v): string {
    return 'Rp ' . number_format((float)$v, 0, ',', '.');
}

function label(?string $v): string {
    static $map = [
        'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'pending' => 'Menunggu',
        'paid' => 'Dibayar', 'unpaid' => 'Belum dibayar', 'valid' => 'Valid',
        'out_of_radius' => 'Di luar radius', 'clock_in' => 'Masuk', 'clock_out' => 'Pulang',
        'back_office' => 'Back office', 'sales' => 'Sales',
    ];
    $v = (string)$v;
    if ($v === '') return '-';
    if (isset($map[$v])) return $map[$v];
    return ucfirst(str_replace('_', ' ', $v));
}

function badge_class(?string $v): string {
    $v = strtolower((string)$v);
    foreach (['approv', 'paid', 'valid', 'lunas', 'active'] as $k) {
        if (strpos($v, $k) !== false && strpos($v, 'invalid') === false && strpos($v, 'unpaid') === false) return 'ok';
    }
    foreach (['pend', 'wait', 'unpaid', 'review'] as $k) {
        if (strpos($v, $k) !== false) return 'warn';
    }
    foreach (['reject', 'out', 'invalid', 'cancel', 'tolak'] as $k) {
        if (strpos($v, $k) !== false) return 'bad';
    }
    return 'info';
}

function badge(?string $v): string {
    return '<span class="badge ' . badge_class($v) . '">' . e(label($v)) . '</span>';
}

function pct($v): string {
    if ($v === null || $v === '') return '-';
    $n = (float)$v;
    if ($n <= 1) $n *= 100;
    return number_format($n, 1, ',', '.') . '%';
}

function initials(string $name): string {
    $parts = preg_split('/\s+/', trim($name));
    $a = mb_substr($parts[0] ?? '', 0, 1);
    $b = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : '';
    return mb_strtoupper($a . $b);
}

function valid_date($s): bool {
    return is_string($s) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) && strtotime($s) !== false;
}

function pager(int $total, int $page, int $per): string {
    $pages = (int)ceil($total / max(1, $per));
    if ($pages <= 1) return '';
    $qs = $_GET;
    unset($qs['hal']);
    $link = function ($p) use ($qs) {
        $qs['hal'] = $p;
        return '?' . http_build_query($qs);
    };
    $out = '<nav class="pager" aria-label="Halaman">';
    if ($page > 1) $out .= '<a href="' . e($link($page - 1)) . '">&lsaquo;</a>';
    $start = max(1, $page - 2);
    $end = min($pages, $page + 2);
    if ($start > 1) {
        $out .= '<a href="' . e($link(1)) . '">1</a>';
        if ($start > 2) $out .= '<span class="gap">&hellip;</span>';
    }
    for ($i = $start; $i <= $end; $i++) {
        $out .= $i === $page
            ? '<span class="cur">' . $i . '</span>'
            : '<a href="' . e($link($i)) . '">' . $i . '</a>';
    }
    if ($end < $pages) {
        if ($end < $pages - 1) $out .= '<span class="gap">&hellip;</span>';
        $out .= '<a href="' . e($link($pages)) . '">' . $pages . '</a>';
    }
    if ($page < $pages) $out .= '<a href="' . e($link($page + 1)) . '">&rsaquo;</a>';
    return $out . '</nav>';
}

function json_attr($data): string {
    return e(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT));
}


/* ------------------------------------------------------------------ */
/* Keamanan: error aman, password, CSV, log audit, batas login        */
/* ------------------------------------------------------------------ */

// Pesan error untuk pengguna: umum saja. Detail masuk error log server.
function safe_err(Throwable $ex): string {
    error_log('[admin] ' . get_class($ex) . ': ' . $ex->getMessage());
    return ADMIN_DEBUG ? $ex->getMessage() : 'Terjadi gangguan pada database. Perubahan tidak disimpan.';
}

// Verifikasi password. Hash TIDAK boleh dipakai sebagai password.
// Nilai tersimpan yang bukan hash dianggap password lama (teks biasa) dan
// otomatis di-hash setelah login berhasil (lihat upgrade_password_hash).
function verify_password_value(string $plain, string $stored): bool {
    if ($stored === '' || $plain === '') return false;
    $info = password_get_info($stored);
    if (!empty($info['algo'])) {
        return password_verify($plain, $stored);
    }
    return hash_equals($stored, $plain);
}

function upgrade_password_hash(mysqli $c, int $employeeId, string $plain, string $stored): void {
    $info = password_get_info($stored);
    if (empty($info['algo'])) {
        db_exec($c, "UPDATE employees SET password = ? WHERE id = ?", 'si', [password_hash($plain, PASSWORD_DEFAULT), $employeeId]);
    }
}

// Netralkan sel CSV yang berawalan = + - @ (formula injection di Excel)
function csv_safe($v): string {
    $v = (string)$v;
    if ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false) {
        return "'" . $v;
    }
    return $v;
}

function ensure_audit_tables(mysqli $c): bool {
    static $ok = null;
    if ($ok !== null) return $ok;
    try {
        $c->query("CREATE TABLE IF NOT EXISTS admin_audit_log (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            employee_id BIGINT UNSIGNED NULL,
            admin_name VARCHAR(150) NULL,
            ip VARCHAR(45) NULL,
            page VARCHAR(60) NOT NULL,
            action VARCHAR(60) NOT NULL,
            outcome VARCHAR(20) NOT NULL DEFAULT 'berhasil',
            detail TEXT NULL,
            KEY idx_created (created_at),
            KEY idx_emp (employee_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $c->query("CREATE TABLE IF NOT EXISTS admin_login_attempts (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            identifier VARCHAR(190) NOT NULL,
            ip VARCHAR(45) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_ident (identifier, created_at),
            KEY idx_ip (ip, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $ok = true;
    } catch (Throwable $ex) {
        error_log('[admin] audit tables: ' . $ex->getMessage());
        $ok = false;
    }
    return $ok;
}

// Catat satu kejadian ke log audit (gagal mencatat tidak boleh menggagalkan aksi)
function audit_write(mysqli $c, string $page, string $action, string $outcome, array $detail, ?array $who = null): void {
    try {
        if (!ensure_audit_tables($c)) return;
        $who = $who ?? ($_SESSION['admin'] ?? []);
        $json = json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        db_exec($c,
            "INSERT INTO admin_audit_log (employee_id, admin_name, ip, page, action, outcome, detail) VALUES (?, ?, ?, ?, ?, ?, ?)",
            'issssss', [
                isset($who['employee_id']) ? (int)$who['employee_id'] : null,
                isset($who['full_name']) ? mb_substr((string)$who['full_name'], 0, 150) : null,
                substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
                mb_substr($page, 0, 60), mb_substr($action, 0, 60), mb_substr($outcome, 0, 20), $json,
            ]);
    } catch (Throwable $ex) {
        error_log('[admin] audit_write: ' . $ex->getMessage());
    }
}

// Dipanggil otomatis oleh check_csrf(): catat setiap aksi POST beserta hasilnya
function audit_begin(string $page): void {
    static $started = false;
    if ($started) return;
    $started = true;
    $page = preg_replace('/\?.*$/', '', $page);
    register_shutdown_function(function () use ($page) {
        global $conn;
        if (!isset($conn) || !($conn instanceof mysqli)) return;
        $skip = ['csrf', 'password', 'password_confirm', 'action', 'back'];
        $detail = [];
        foreach ($_POST as $k => $v) {
            if (in_array($k, $skip, true)) continue;
            $detail[$k] = is_array($v) ? array_slice(array_map('strval', $v), 0, 50) : mb_substr((string)$v, 0, 200);
        }
        if (isset($_POST['password']) && $_POST['password'] !== '') $detail['password'] = '(diubah)';
        $last = $_SESSION['flash'] ?? [];
        $last = $last ? end($last) : null;
        $outcome = ($last && $last['t'] === 'success') ? 'berhasil' : 'gagal';
        if ($last) $detail['pesan'] = mb_substr((string)$last['m'], 0, 200);
        audit_write($conn, $page, (string)($_POST['action'] ?? '-'), $outcome, $detail);
    });
}

// Pembatasan login berbasis database (tidak bisa dilewati dengan membuang cookie)
function login_is_locked(mysqli $c, string $identifier, string $ip): bool {
    try {
        if (!ensure_audit_tables($c)) return false;
        $id = mb_strtolower(mb_substr($identifier, 0, 190));
        $byAcc = (int)db_val($c, "SELECT COUNT(*) FROM admin_login_attempts WHERE identifier = ? AND created_at > (NOW() - INTERVAL " . (int)LOGIN_LOCK_SECONDS . " SECOND)", 's', [$id]);
        $byIp  = (int)db_val($c, "SELECT COUNT(*) FROM admin_login_attempts WHERE ip = ? AND created_at > (NOW() - INTERVAL " . (int)LOGIN_LOCK_SECONDS . " SECOND)", 's', [$ip]);
        return $byAcc >= LOGIN_MAX_ATTEMPTS || $byIp >= LOGIN_MAX_PER_IP;
    } catch (Throwable $ex) {
        error_log('[admin] login_is_locked: ' . $ex->getMessage());
        return false;
    }
}

function login_record_failure(mysqli $c, string $identifier, string $ip): void {
    try {
        if (!ensure_audit_tables($c)) return;
        db_exec($c, "INSERT INTO admin_login_attempts (identifier, ip) VALUES (?, ?)", 'ss', [mb_strtolower(mb_substr($identifier, 0, 190)), $ip]);
        db_exec($c, "DELETE FROM admin_login_attempts WHERE created_at < (NOW() - INTERVAL 1 DAY)");
    } catch (Throwable $ex) {
        error_log('[admin] login_record_failure: ' . $ex->getMessage());
    }
}

function login_clear_failures(mysqli $c, string $identifier): void {
    try {
        if (!ensure_audit_tables($c)) return;
        db_exec($c, "DELETE FROM admin_login_attempts WHERE identifier = ?", 's', [mb_strtolower(mb_substr($identifier, 0, 190))]);
    } catch (Throwable $ex) {
        error_log('[admin] login_clear_failures: ' . $ex->getMessage());
    }
}