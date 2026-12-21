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

function tableExists(mysqli $conn, string $tableName): bool {
    $safe = $conn->real_escape_string($tableName);
    $res = $conn->query("SHOW TABLES LIKE '{$safe}'");
    return ($res && $res->num_rows > 0);
}

function getTableColumns(mysqli $conn, string $tableName): array {
    $safe = $conn->real_escape_string($tableName);
    $res = $conn->query("SHOW COLUMNS FROM `{$safe}`");
    $cols = [];
    while ($r = $res->fetch_assoc()) {
        $cols[strtolower((string)$r['Field'])] = (string)$r['Field'];
    }
    return $cols;
}

function normalizeTimeString(?string $raw): string {
    $val = trim((string)$raw);
    if ($val === '') {
        return '08:00:00';
    }
    if (preg_match('/^\d{2}:\d{2}$/', $val)) {
        return $val . ':00';
    }
    if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $val)) {
        return $val;
    }
    $ts = strtotime($val);
    return $ts !== false ? date('H:i:s', $ts) : '08:00:00';
}

function formatLateDuration(int $minutes): string {
    if ($minutes <= 0) {
        return 'Tepat Waktu';
    }
    if ($minutes < 60) {
        return 'Telat ' . $minutes . ' menit';
    }
    $hours = intdiv($minutes, 60);
    $rem = $minutes % 60;
    if ($rem === 0) {
        return 'Telat ' . $hours . ' jam';
    }
    return 'Telat ' . $hours . ' jam ' . $rem . ' menit';
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(405, ['success' => false, 'message' => 'Method not allowed']);
}

$employeeId = isset($_REQUEST['employee_id']) ? (int)$_REQUEST['employee_id'] : 0;
if ($employeeId <= 0) {
    sendJson(400, ['success' => false, 'message' => 'employee_id tidak valid']);
}

$month = trim((string)($_REQUEST['month'] ?? date('Y-m')));
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}

$typeFilter = strtolower(trim((string)($_REQUEST['attendance_type'] ?? 'all')));
if (!in_array($typeFilter, ['all', 'clock_in', 'clock_out'], true)) {
    $typeFilter = 'all';
}

$limit = isset($_REQUEST['limit']) ? (int)$_REQUEST['limit'] : 120;
if ($limit <= 0) {
    $limit = 120;
}
if ($limit > 300) {
    $limit = 300;
}

// Ambil info tipe karyawan dari tabel employees jika tersedia
$employeeType = 'back_office';
if (tableExists($conn, 'employees')) {
    $empCols = getTableColumns($conn, 'employees');
    if (isset($empCols['employee_type'])) {
        $colType = $empCols['employee_type'];
        $stmtEmp = $conn->prepare("SELECT `{$colType}` AS emp_type FROM employees WHERE id = ? LIMIT 1");
        $stmtEmp->bind_param("i", $employeeId);
        $stmtEmp->execute();
        $empRow = $stmtEmp->get_result()->fetch_assoc();
        if ($empRow && strtolower(trim((string)$empRow['emp_type'])) === 'sales') {
            $employeeType = 'sales';
        }
    }
}

// Ambil pengaturan jam masuk yang diatur dari web
$scheduledClockIn = '08:00:00';
$toleranceMinutes = 0;
$scheduleSource = 'default';

$candidateTables = [
    'attendance_settings',
    'attendance_schedule_settings',
    'work_schedules',
    'office_schedules',
];

foreach ($candidateTables as $tbl) {
    if (!tableExists($conn, $tbl)) {
        continue;
    }
    $cols = getTableColumns($conn, $tbl);

    $inCol = $cols['clock_in_time']
        ?? $cols['jam_masuk']
        ?? $cols['start_time']
        ?? $cols['entry_time']
        ?? null;

    if ($inCol === null) {
        continue;
    }

    $tolCol = $cols['late_tolerance_minutes']
        ?? $cols['tolerance_minutes']
        ?? $cols['toleransi_menit']
        ?? $cols['grace_minutes']
        ?? null;

    $typeCol = $cols['employee_type'] ?? null;

    $selectSql = "`{$inCol}` AS sched_in" . ($tolCol !== null ? ", `{$tolCol}` AS tol_min" : "");
    $orderSql = isset($cols['updated_at']) ? " ORDER BY `updated_at` DESC" : (isset($cols['id']) ? " ORDER BY `id` DESC" : "");

    $rowSched = null;
    if ($typeCol !== null) {
        $stmtS = $conn->prepare("SELECT {$selectSql} FROM `{$tbl}` WHERE LOWER(TRIM(`{$typeCol}`)) IN (?, 'all', ''){$orderSql} LIMIT 1");
        $stmtS->bind_param("s", $employeeType);
        $stmtS->execute();
        $rowSched = $stmtS->get_result()->fetch_assoc();

        if (!$rowSched) {
            $stmtS2 = $conn->prepare("SELECT {$selectSql} FROM `{$tbl}`{$orderSql} LIMIT 1");
            $stmtS2->execute();
            $rowSched = $stmtS2->get_result()->fetch_assoc();
        }
    } else {
        $stmtS = $conn->prepare("SELECT {$selectSql} FROM `{$tbl}`{$orderSql} LIMIT 1");
        $stmtS->execute();
        $rowSched = $stmtS->get_result()->fetch_assoc();
    }

    if ($rowSched && !empty($rowSched['sched_in'])) {
        $scheduledClockIn = normalizeTimeString((string)$rowSched['sched_in']);
        $toleranceMinutes = isset($rowSched['tol_min']) ? max(0, (int)$rowSched['tol_min']) : 0;
        $scheduleSource = $tbl;
        break;
    }
}

$startDate = $month . '-01';
$endDate   = date('Y-m-t', strtotime($startDate));

$whereSql = "WHERE employee_id = ?
  AND DATE(recorded_at) BETWEEN ? AND ?
  AND (status IS NULL OR status != 'rejected')";

if ($typeFilter !== 'all') {
    $whereSql .= " AND attendance_type = ?";
}

$sql = "
    SELECT
        id,
        employee_id,
        location_id,
        attendance_type,
        attendance_date,
        recorded_at,
        TIME(recorded_at) AS time_only,
        latitude,
        longitude,
        gps_accuracy_meters,
        applied_radius_meters,
        distance_meters,
        is_within_radius,
        liveness_verified,
        liveness_score,
        photo_path,
        location_photo_path,
        visit_location_name,
        notes,
        status
    FROM attendance_logs
    {$whereSql}
    ORDER BY recorded_at ASC, id ASC
";

if ($typeFilter !== 'all') {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isss", $employeeId, $startDate, $endDate, $typeFilter);
} else {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iss", $employeeId, $startDate, $endDate);
}

$stmt->execute();
$res = $stmt->get_result();

// Karena diurutkan ASC (terawal -> terakhir):
// - Untuk clock_in: simpan yang pertama kali muncul per tanggal (jam paling awal)
// - Untuk clock_out: timpa terus hingga record terakhir per tanggal (jam paling akhir)
$earliestClockInByDate = [];
$latestClockOutByDate = [];

while ($r = $res->fetch_assoc()) {
    $attType = ($r['attendance_type'] ?? 'clock_in') === 'clock_out' ? 'clock_out' : 'clock_in';
    $recordedAtStr = (string)($r['recorded_at'] ?? '');
    $attDateStr = !empty($r['attendance_date'])
        ? (string)$r['attendance_date']
        : substr($recordedAtStr, 0, 10);

    if ($attType === 'clock_in') {
        if (!isset($earliestClockInByDate[$attDateStr])) {
            $earliestClockInByDate[$attDateStr] = $r;
        }
    } else {
        $latestClockOutByDate[$attDateStr] = $r;
    }
}

$selectedRows = [];
foreach ($earliestClockInByDate as $r) {
    $selectedRows[] = $r;
}
foreach ($latestClockOutByDate as $r) {
    $selectedRows[] = $r;
}

usort($selectedRows, function (array $a, array $b): int {
    $cmp = strcmp((string)($b['recorded_at'] ?? ''), (string)($a['recorded_at'] ?? ''));
    if ($cmp !== 0) {
        return $cmp;
    }
    return ((int)($b['id'] ?? 0)) <=> ((int)($a['id'] ?? 0));
});

if (count($selectedRows) > $limit) {
    $selectedRows = array_slice($selectedRows, 0, $limit);
}

$schedSeconds = strtotime('1970-01-01 ' . $scheduledClockIn);
$cutoffSeconds = $schedSeconds + ($toleranceMinutes * 60);

$items = [];
$lateCount = 0;
$onTimeCount = 0;
$totalLateMinutes = 0;
$clockInCount = 0;
$clockOutCount = 0;

foreach ($selectedRows as $r) {
    $attType = ($r['attendance_type'] ?? 'clock_in') === 'clock_out' ? 'clock_out' : 'clock_in';
    $timeOnly = normalizeTimeString((string)($r['time_only'] ?? '00:00:00'));
    $timeShort = substr($timeOnly, 0, 5);
    $recordedAtStr = (string)($r['recorded_at'] ?? '');
    $attDateStr = !empty($r['attendance_date'])
        ? (string)$r['attendance_date']
        : substr($recordedAtStr, 0, 10);

    $isLate = false;
    $lateMinutes = 0;
    $lateLabel = null;

    if ($attType === 'clock_in') {
        $clockInCount++;
        $actualSeconds = strtotime('1970-01-01 ' . $timeOnly);
        if ($actualSeconds !== false && $schedSeconds !== false && $actualSeconds > $cutoffSeconds) {
            $diffSec = $actualSeconds - $schedSeconds;
            $lateMinutes = max(1, (int)ceil($diffSec / 60));
            $isLate = true;
            $lateCount++;
            $totalLateMinutes += $lateMinutes;
            $lateLabel = formatLateDuration($lateMinutes);
        } else {
            $isLate = false;
            $lateMinutes = 0;
            $lateLabel = 'Tepat Waktu';
            $onTimeCount++;
        }
    } else {
        $clockOutCount++;
    }

    $photoPath = trim((string)($r['photo_path'] ?? ''));
    $photoUrl = null;
    if ($photoPath !== '') {
        $photoUrl = preg_match('#^https?://#i', $photoPath)
            ? $photoPath
            : 'https://embagroup-it.com/' . ltrim($photoPath, '/');
    }

    $locPhotoPath = trim((string)($r['location_photo_path'] ?? ''));
    $locPhotoUrl = null;
    if ($locPhotoPath !== '') {
        $locPhotoUrl = preg_match('#^https?://#i', $locPhotoPath)
            ? $locPhotoPath
            : 'https://embagroup-it.com/' . ltrim($locPhotoPath, '/');
    }

    $visitLoc = trim((string)($r['visit_location_name'] ?? ''));
    $simScore = isset($r['liveness_score']) ? (float)$r['liveness_score'] : null;

    $items[] = [
        'id' => (int)$r['id'],
        'employee_id' => (int)$r['employee_id'],
        'location_id' => (int)($r['location_id'] ?? 1),
        'attendance_type' => $attType,
        'attendance_label' => $attType === 'clock_out' ? 'Absen Pulang' : 'Absen Masuk',
        'attendance_date' => $attDateStr,
        'recorded_at' => $recordedAtStr,
        'time_short' => $timeShort,
        'time_display' => $timeShort . ' WIB',
        'scheduled_clock_in' => substr($scheduledClockIn, 0, 5) . ' WIB',
        'is_late' => $isLate,
        'late_minutes' => $lateMinutes,
        'late_label' => $lateLabel,
        'latitude' => isset($r['latitude']) ? (float)$r['latitude'] : null,
        'longitude' => isset($r['longitude']) ? (float)$r['longitude'] : null,
        'distance_meters' => isset($r['distance_meters']) ? (float)$r['distance_meters'] : null,
        'applied_radius_meters' => isset($r['applied_radius_meters']) ? (int)$r['applied_radius_meters'] : null,
        'is_within_radius' => isset($r['is_within_radius']) ? ((int)$r['is_within_radius'] === 1) : null,
        'similarity_score' => $simScore,
        'visit_location_name' => $visitLoc !== '' ? $visitLoc : null,
        'photo_url' => $photoUrl,
        'location_photo_url' => $locPhotoUrl,
        'notes' => (string)($r['notes'] ?? ''),
        'status' => (string)($r['status'] ?? 'valid'),
    ];
}

sendJson(200, [
    'success' => true,
    'data' => [
        'month' => $month,
        'employee_type' => $employeeType,
        'schedule' => [
            'clock_in_time' => substr($scheduledClockIn, 0, 5),
            'clock_in_display' => substr($scheduledClockIn, 0, 5) . ' WIB',
            'tolerance_minutes' => $toleranceMinutes,
            'source' => $scheduleSource,
        ],
        'summary' => [
            'total_records' => count($items),
            'clock_in_count' => $clockInCount,
            'clock_out_count' => $clockOutCount,
            'on_time_count' => $onTimeCount,
            'late_count' => $lateCount,
            'total_late_minutes' => $totalLateMinutes,
            'total_late_label' => $totalLateMinutes > 0 ? formatLateDuration($totalLateMinutes) : '0 menit',
        ],
        'items' => $items,
    ],
]);