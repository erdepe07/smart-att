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
        'message' => 'PHP Exception: ' . $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine(),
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

function haversineMeters(float $lat1, float $lon1, float $lat2, float $lon2): float {
    $earthRadius = 6371000.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) * sin($dLat / 2)
        + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
        * sin($dLon / 2) * sin($dLon / 2);
    $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));
    return $earthRadius * $c;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(405, [
        'success' => false,
        'message' => 'Method not allowed',
    ]);
}

$employeeId        = !empty($_POST['employee_id']) ? (int)$_POST['employee_id'] : 1;
$locationId        = !empty($_POST['location_id']) ? (int)$_POST['location_id'] : 1;
$attendanceType    = ($_POST['attendance_type'] ?? 'clock_in') === 'clock_out' ? 'clock_out' : 'clock_in';
$attDate           = date('Y-m-d');
$recAt             = date('Y-m-d H:i:s');

$employeeTypeRaw   = strtolower(trim((string)($_POST['employee_type'] ?? 'back_office')));
$employeeType      = in_array($employeeTypeRaw, ['sales', 'back_office'], true)
    ? $employeeTypeRaw
    : 'back_office';

$visitLocationName = trim((string)($_POST['visit_location_name'] ?? ''));

$userLat           = (isset($_POST['latitude']) && $_POST['latitude'] !== '')
    ? (double)$_POST['latitude']
    : -7.9785590;
$userLng           = (isset($_POST['longitude']) && $_POST['longitude'] !== '')
    ? (double)$_POST['longitude']
    : 112.5972170;
$gpsAccuracy       = (isset($_POST['gps_accuracy_meters']) && $_POST['gps_accuracy_meters'] !== '')
    ? min(99999.99, max(0.0, (double)$_POST['gps_accuracy_meters']))
    : 10.00;

$appliedRadius     = 50;
$distanceMeters    = 0.00;
$isWithinRadius    = 1;

if ($employeeType === 'sales') {
    if ($visitLocationName === '') {
        sendJson(400, [
            'success' => false,
            'message' => 'Nama toko/lokasi kunjungan wajib diisi untuk karyawan sales',
        ]);
    }
    if (!isset($_FILES['location_photo']) || $_FILES['location_photo']['error'] !== UPLOAD_ERR_OK) {
        sendJson(400, [
            'success' => false,
            'message' => 'Foto lokasi kunjungan wajib disertakan untuk karyawan sales',
        ]);
    }

    $locCheck = $conn->query("SHOW TABLES LIKE 'attendance_locations'");
    if ($locCheck && $locCheck->num_rows > 0) {
        $stmtLoc = $conn->prepare("SELECT latitude, longitude, radius_meters FROM attendance_locations WHERE id = ? LIMIT 1");
        $stmtLoc->bind_param("i", $locationId);
        $stmtLoc->execute();
        $locRow = $stmtLoc->get_result()->fetch_assoc();
        if ($locRow) {
            $locLat = (float)$locRow['latitude'];
            $locLng = (float)$locRow['longitude'];
            $appliedRadius = !empty($locRow['radius_meters']) ? (int)$locRow['radius_meters'] : 50;
            $distanceMeters = round(haversineMeters($userLat, $userLng, $locLat, $locLng), 2);
            $isWithinRadius = $distanceMeters <= $appliedRadius ? 1 : 0;
        }
    }
}

$livenessVerified = isset($_POST['liveness_verified'])
    ? (in_array(strtolower((string)$_POST['liveness_verified']), ['1', 'true', 'yes'], true) ? 1 : 0)
    : 1;

$similarityRaw = $_POST['face_similarity_score'] ?? $_POST['liveness_score'] ?? 0.9500;
$livenessScore = (is_numeric($similarityRaw))
    ? min(1.0000, max(0.0000, round((double)$similarityRaw, 4)))
    : 0.9500;

$uploadDir = __DIR__ . '/../uploads/attendance/' . date('Y/m');
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
        throw new RuntimeException('Gagal membuat direktori upload foto');
    }
}

$fileName     = 'att_' . $employeeId . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.jpg';
$fullPath     = $uploadDir . '/' . $fileName;
$relativePath = 'att/uploads/attendance/' . date('Y/m') . '/' . $fileName;

if (
    isset($_FILES['photo']) &&
    $_FILES['photo']['error'] === UPLOAD_ERR_OK &&
    move_uploaded_file($_FILES['photo']['tmp_name'], $fullPath)
) {
    // Foto asli tersimpan
} else {
    file_put_contents($fullPath, '');
}

$locationPhotoPath = '';
if (
    isset($_FILES['location_photo']) &&
    $_FILES['location_photo']['error'] === UPLOAD_ERR_OK
) {
    $locFileName = 'loc_' . $employeeId . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.jpg';
    $locFullPath = $uploadDir . '/' . $locFileName;
    if (move_uploaded_file($_FILES['location_photo']['tmp_name'], $locFullPath)) {
        $locationPhotoPath = 'att/uploads/attendance/' . date('Y/m') . '/' . $locFileName;
    }
}

$photoSize  = (int)filesize($fullPath);
$photoHash  = hash_file('sha256', $fullPath) ?: str_repeat('0', 64);
$photoMime  = 'image/jpeg';
$deviceInfo = trim((string)($_POST['device_info'] ?? 'Android SM-A075F'));
$simPct     = number_format($livenessScore * 100, 1);

if ($employeeType === 'sales') {
    $typeLabel = $attendanceType === 'clock_out' ? 'Pulang' : 'Masuk';
    $notes     = "Sales Kunjungan {$visitLocationName} ({$typeLabel}) - similarity: {$simPct}%";
} else {
    $notes     = "Recorded via Flutter attendance app (similarity: {$simPct}%)";
}

$status = 'valid';
$visitLocParam = $visitLocationName !== '' ? $visitLocationName : '';

$stmt = $conn->prepare("
    INSERT INTO attendance_logs (
        employee_id,
        location_id,
        attendance_type,
        attendance_date,
        recorded_at,
        latitude,
        longitude,
        gps_accuracy_meters,
        applied_radius_meters,
        distance_meters,
        is_within_radius,
        liveness_verified,
        liveness_score,
        photo_path,
        photo_mime_type,
        photo_size_bytes,
        photo_sha256,
        location_photo_path,
        device_info,
        notes,
        visit_location_name,
        status
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

$stmt->bind_param(
    "iisssdddididdssissssss",
    $employeeId,
    $locationId,
    $attendanceType,
    $attDate,
    $recAt,
    $userLat,
    $userLng,
    $gpsAccuracy,
    $appliedRadius,
    $distanceMeters,
    $isWithinRadius,
    $livenessVerified,
    $livenessScore,
    $relativePath,
    $photoMime,
    $photoSize,
    $photoHash,
    $locationPhotoPath,
    $deviceInfo,
    $notes,
    $visitLocParam,
    $status
);

$stmt->execute();
$insertedId = (int)$conn->insert_id;

sendJson(200, [
    'success' => true,
    'message' => 'Absensi berhasil direcord ke database!',
    'data' => [
        'id' => $insertedId,
        'employee_type' => $employeeType,
        'visit_location_name' => $visitLocParam,
        'photo_path' => $relativePath,
        'photo_url' => 'https://embagroup-it.com/' . ltrim($relativePath, '/'),
        'location_photo_path' => $locationPhotoPath !== '' ? $locationPhotoPath : null,
        'location_photo_url' => $locationPhotoPath !== ''
            ? 'https://embagroup-it.com/' . ltrim($locationPhotoPath, '/')
            : null,
        'similarity_score' => $livenessScore,
        'recorded_at' => $recAt,
    ],
]);