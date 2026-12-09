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
        . '<h2>Terjadi kesalahan</h2><p>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>'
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
}

function current_admin(): array {
    return $_SESSION['admin'] ?? [];
}

function foto_url($raw): ?string {
    $raw = trim((string)$raw);
    if ($raw === '') return null;
    if (preg_match('#^https?://#i', $raw)) return $raw;
    $clean = ltrim($raw, '/');
    if (strncmp($clean, 'att/', 4) !== 0) $clean = 'att/' . $clean;
    return FOTO_BASE_URL . $clean;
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
