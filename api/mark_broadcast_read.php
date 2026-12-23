<?php
ob_start();
ini_set('display_errors', '0');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Jakarta');

header('Content-Type: application/json; charset=utf-8');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once './../config/database.php';

$raw = json_decode(file_get_contents('php://input'), true);
$input = is_array($raw) ? array_merge($_POST, $raw) : $_POST;

$employeeId = isset($input['employee_id']) ? (int)$input['employee_id'] : 0;
$broadcastId = isset($input['broadcast_id']) ? (int)$input['broadcast_id'] : 0;
$markAll = !empty($input['mark_all']);

if ($employeeId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'employee_id tidak valid']);
    exit;
}

if ($markAll) {
    $sql = "
        INSERT IGNORE INTO broadcast_notification_reads (broadcast_id, employee_id, read_at)
        SELECT id, ?, NOW() FROM broadcast_notifications
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $employeeId);
    $stmt->execute();
} elseif ($broadcastId > 0) {
    $sql = "
        INSERT IGNORE INTO broadcast_notification_reads (broadcast_id, employee_id, read_at)
        VALUES (?, ?, NOW())
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $broadcastId, $employeeId);
    $stmt->execute();
}

if (ob_get_length()) ob_clean();
echo json_encode(['success' => true]);