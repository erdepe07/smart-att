<?php
header('Content-Type: application/json; charset=utf-8');
require_once './../config/database.php'; // koneksi $conn = new mysqli(...)

$locationId = isset($_GET['location_id']) ? (int)$_GET['location_id'] : 1;

$stmt = $conn->prepare("
    SELECT id, location_code, location_name, address, latitude, longitude, radius_meters, allow_outside_radius
    FROM attendance_locations
    WHERE id = ? AND is_active = 1
    LIMIT 1
");
$stmt->bind_param("i", $locationId);
$stmt->execute();
$res = $stmt->get_result();

if ($row = $res->fetch_assoc()) {
    echo json_encode([
        'success' => true,
        'data' => [
            'id' => (int)$row['id'],
            'location_code' => $row['location_code'],
            'location_name' => $row['location_name'],
            'address' => $row['address'],
            'latitude' => (double)$row['latitude'],
            'longitude' => (double)$row['longitude'],
            'radius_meters' => (int)$row['radius_meters'],
            'allow_outside_radius' => (int)$row['allow_outside_radius'],
        ]
    ]);
} else {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Lokasi absensi tidak ditemukan']);
}