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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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

$employeeId = isset($input['employee_id']) ? (int)$input['employee_id'] : 0;
$identifier = trim((string)($input['identifier'] ?? $input['email'] ?? $input['employee_code'] ?? ''));
$password   = (string)($input['password'] ?? '');

if ($password === '') {
    sendJson(400, ['success' => false, 'message' => 'Password wajib diisi']);
}
if ($employeeId <= 0 && $identifier === '') {
    sendJson(400, ['success' => false, 'message' => 'employee_id atau identifier wajib diisi']);
}

if ($employeeId > 0) {
    $stmt = $conn->prepare("
        SELECT id, password, is_active
        FROM employees
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->bind_param("i", $employeeId);
} else {
    $stmt = $conn->prepare("
        SELECT id, password, is_active
        FROM employees
        WHERE email = ? OR employee_code = ?
        LIMIT 1
    ");
    $stmt->bind_param("ss", $identifier, $identifier);
}

$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row) {
    sendJson(404, ['success' => false, 'message' => 'Akun karyawan tidak ditemukan']);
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
    sendJson(401, ['success' => false, 'message' => 'Password salah']);
}

sendJson(200, [
    'success' => true,
    'message' => 'Verifikasi berhasil',
    'data' => [
        'employee_id' => (int)$row['id'],
    ],
]);