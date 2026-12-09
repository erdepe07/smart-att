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

if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(405, ['success' => false, 'message' => 'Method not allowed']);
}

$employeeId = isset($_REQUEST['employee_id']) ? (int)$_REQUEST['employee_id'] : 0;
if ($employeeId <= 0) {
    sendJson(400, ['success' => false, 'message' => 'employee_id tidak valid']);
}

$today = date('Y-m-d');

// 1. Absen masuk paling awal hari ini
$stmtIn = $conn->prepare("
    SELECT TIME(recorded_at) AS jam_masuk, notes
    FROM attendance_logs
    WHERE employee_id = ?
      AND attendance_type = 'clock_in'
      AND DATE(recorded_at) = ?
      AND (status IS NULL OR status != 'rejected')
    ORDER BY recorded_at ASC
    LIMIT 1
");
$stmtIn->bind_param("is", $employeeId, $today);
$stmtIn->execute();
$rowIn = $stmtIn->get_result()->fetch_assoc();

// 2. Absen pulang paling akhir hari ini
$stmtOut = $conn->prepare("
    SELECT TIME(recorded_at) AS jam_pulang, notes
    FROM attendance_logs
    WHERE employee_id = ?
      AND attendance_type = 'clock_out'
      AND DATE(recorded_at) = ?
      AND (status IS NULL OR status != 'rejected')
    ORDER BY recorded_at DESC
    LIMIT 1
");
$stmtOut->bind_param("is", $employeeId, $today);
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