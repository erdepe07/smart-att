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

function hasColumn(mysqli $conn, string $table, string $column): bool {
    $stmt = $conn->prepare("
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
        LIMIT 1
    ");
    $stmt->bind_param("ss", $table, $column);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(405, ['success' => false, 'message' => 'Method not allowed']);
}

$employeeId = isset($_REQUEST['employee_id']) ? (int)$_REQUEST['employee_id'] : 0;
if ($employeeId <= 0) {
    sendJson(400, ['success' => false, 'message' => 'employee_id tidak valid']);
}

$today = date('Y-m-d');
$startOfDay = $today . ' 00:00:00';
$endOfDay   = $today . ' 23:59:59';

$hasAttendanceDate = hasColumn($conn, 'attendance_logs', 'attendance_date');
$hasStatus         = hasColumn($conn, 'attendance_logs', 'status');

$dateCond = $hasAttendanceDate
    ? "(attendance_date = ? OR (recorded_at >= ? AND recorded_at <= ?))"
    : "(recorded_at >= ? AND recorded_at <= ?)";

$statusCond = $hasStatus
    ? "AND LOWER(TRIM(COALESCE(status, ''))) != 'rejected'"
    : "";

// 1. Absen masuk paling awal hari ini
$sqlIn = "
    SELECT TIME(recorded_at) AS jam_masuk, notes
    FROM attendance_logs
    WHERE employee_id = ?
      AND LOWER(TRIM(attendance_type)) = 'clock_in'
      AND {$dateCond}
      {$statusCond}
    ORDER BY recorded_at ASC
    LIMIT 1
";
$stmtIn = $conn->prepare($sqlIn);
if ($hasAttendanceDate) {
    $stmtIn->bind_param("isss", $employeeId, $today, $startOfDay, $endOfDay);
} else {
    $stmtIn->bind_param("iss", $employeeId, $startOfDay, $endOfDay);
}
$stmtIn->execute();
$rowIn = $stmtIn->get_result()->fetch_assoc();

// 2. Absen pulang paling akhir hari ini
$sqlOut = "
    SELECT TIME(recorded_at) AS jam_pulang, notes
    FROM attendance_logs
    WHERE employee_id = ?
      AND LOWER(TRIM(attendance_type)) = 'clock_out'
      AND {$dateCond}
      {$statusCond}
    ORDER BY recorded_at DESC
    LIMIT 1
";
$stmtOut = $conn->prepare($sqlOut);
if ($hasAttendanceDate) {
    $stmtOut->bind_param("isss", $employeeId, $today, $startOfDay, $endOfDay);
} else {
    $stmtOut->bind_param("iss", $employeeId, $startOfDay, $endOfDay);
}
$stmtOut->execute();
$rowOut = $stmtOut->get_result()->fetch_assoc();

$clockInTime  = !empty($rowIn['jam_masuk']) ? substr((string)$rowIn['jam_masuk'], 0, 5) : null;
$clockOutTime = !empty($rowOut['jam_pulang']) ? substr((string)$rowOut['jam_pulang'], 0, 5) : null;

// Aktivitas terakhir: hanya awal absen masuk dan akhir absen pulang hari ini
$recentLogs = [];
if ($clockInTime !== null) {
    $recentLogs[] = [
        'attendance_type' => 'clock_in',
        'label' => 'Absen Masuk (Awal)',
        'time' => $clockInTime . ' WIB',
        'notes' => (string)($rowIn['notes'] ?? ''),
    ];
}
if ($clockOutTime !== null) {
    $recentLogs[] = [
        'attendance_type' => 'clock_out',
        'label' => 'Absen Pulang (Akhir)',
        'time' => $clockOutTime . ' WIB',
        'notes' => (string)($rowOut['notes'] ?? ''),
    ];
}

sendJson(200, [
    'success' => true,
    'data' => [
        'date' => $today,
        'timezone' => 'WIB',
        'clock_in_time' => $clockInTime !== null ? $clockInTime . ' WIB' : null,
        'clock_out_time' => $clockOutTime !== null ? $clockOutTime . ' WIB' : null,
        'clock_in_raw' => $clockInTime,
        'clock_out_raw' => $clockOutTime,
        'has_clocked_in' => $clockInTime !== null,
        'recent_logs' => $recentLogs,
    ],
]);