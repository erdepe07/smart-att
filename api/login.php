<?php
ob_start();
ini_set('display_errors', '0');
error_reporting(E_ALL);

date_default_timezone_set('Asia/Jakarta');

set_error_handler(function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(function ($e) {
    if (ob_get_length()) {
        ob_clean();
    }
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'PHP Exception: ' . $e->getMessage(),
    ]);
    exit;
});

header('Content-Type: application/json; charset=utf-8');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once './../config/database.php';

$conn->query("SET time_zone = '+07:00'");

function sendJson(int $statusCode, array $payload): void {
    if (ob_get_length()) {
        ob_clean();
    }
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Allow: POST, OPTIONS');
    sendJson(204, []);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST, OPTIONS');
    sendJson(405, ['success' => false, 'message' => 'Method not allowed']);
}

$rawInput = file_get_contents('php://input');
$jsonBody = json_decode($rawInput ?: '', true);
$input = [];

if (is_array($jsonBody)) {
    $input = array_merge($input, $jsonBody);
}
if (!empty($_POST) && is_array($_POST)) {
    $input = array_merge($input, $_POST);
}

$identifier = trim((string)($input['identifier'] ?? $input['email'] ?? $input['employee_code'] ?? ''));
$password = (string)($input['password'] ?? '');

if ($identifier === '' && $password === '') {
    sendJson(400, ['success' => false, 'message' => 'Email/kode karyawan dan password wajib diisi']);
}
if ($identifier === '') {
    sendJson(400, ['success' => false, 'message' => 'Email atau kode karyawan wajib diisi']);
}
if ($password === '') {
    sendJson(400, ['success' => false, 'message' => 'Password wajib diisi']);
}

$colCheck = $conn->query("SHOW COLUMNS FROM employees LIKE 'employee_type'");
$hasEmployeeTypeCol = ($colCheck && $colCheck->num_rows > 0);

$selectEmployeeType = $hasEmployeeTypeCol ? ", employee_type" : "";

$stmt = $conn->prepare("
    SELECT
        id,
        employee_code,
        full_name,
        email,
        foto_profile,
        password,
        department,
        position
        {$selectEmployeeType},
        is_active
    FROM employees
    WHERE email = ? OR employee_code = ?
    LIMIT 1
");
$stmt->bind_param("ss", $identifier, $identifier);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row) {
    sendJson(401, ['success' => false, 'message' => 'Email/kode karyawan atau password salah']);
}

$isActive = !isset($row['is_active'])
    || (int)$row['is_active'] === 1
    || strtolower((string)$row['is_active']) === 'active';

if (!$isActive) {
    sendJson(403, ['success' => false, 'message' => 'Akun karyawan tidak aktif']);
}

$storedPassword = (string)($row['password'] ?? '');
$passwordValid = ($storedPassword !== '' && password_verify($password, $storedPassword))
    || ($storedPassword !== '' && hash_equals($storedPassword, $password));

if (!$passwordValid) {
    sendJson(401, ['success' => false, 'message' => 'Email/kode karyawan atau password salah']);
}

$rawType = strtolower(trim((string)($row['employee_type'] ?? 'back_office')));
$employeeType = ($rawType === 'sales') ? 'sales' : 'back_office';

$rawFoto = trim((string)($row['foto_profile'] ?? ''));
$normalizedFoto = null;
if ($rawFoto !== '') {
    if (preg_match('#^https?://#i', $rawFoto)) {
        $normalizedFoto = $rawFoto;
    } else {
        $clean = ltrim($rawFoto, '/');
        if (strncmp($clean, 'att/', 4) !== 0) {
            $clean = 'att/' . $clean;
        }
        $normalizedFoto = $clean;
    }
}

$fotoUrl = null;
if ($normalizedFoto !== null) {
    if (preg_match('#^https?://#i', $normalizedFoto)) {
        $fotoUrl = $normalizedFoto;
    } else {
        $scheme = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
            ? 'https'
            : 'http';
        $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
        $fotoUrl = $host !== ''
            ? $scheme . '://' . $host . '/' . ltrim($normalizedFoto, '/')
            : '/' . ltrim($normalizedFoto, '/');
    }
}

sendJson(200, [
    'success' => true,
    'message' => 'Login berhasil',
    'data' => [
        'employee_id' => (int)$row['id'],
        'employee_code' => (string)($row['employee_code'] ?? ''),
        'full_name' => (string)($row['full_name'] ?? ''),
        'email' => (string)($row['email'] ?? ''),
        'department' => (string)($row['department'] ?? ''),
        'position' => (string)($row['position'] ?? ''),
        'employee_type' => $employeeType,
        'foto_profile' => $normalizedFoto,
        'foto_profile_url' => $fotoUrl,
    ],
]);