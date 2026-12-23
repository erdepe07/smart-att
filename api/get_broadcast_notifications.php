<?php
ob_start();
ini_set('display_errors', '0');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Jakarta');

set_exception_handler(function ($e) {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
});

header('Content-Type: application/json; charset=utf-8');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once './../config/database.php';

$employeeId = isset($_REQUEST['employee_id']) ? (int)$_REQUEST['employee_id'] : 0;
if ($employeeId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'employee_id tidak valid']);
    exit;
}

$employeeType = 'back_office';
$stmtEmp = $conn->prepare("SELECT employee_type FROM employees WHERE id = ? LIMIT 1");
$stmtEmp->bind_param("i", $employeeId);
$stmtEmp->execute();
if ($emp = $stmtEmp->get_result()->fetch_assoc()) {
    if (strtolower(trim((string)$emp['employee_type'])) === 'sales') {
        $employeeType = 'sales';
    }
}

$sql = "
    SELECT
        b.id,
        b.title,
        b.body,
        b.attachment_path,
        b.attachment_type,
        b.target_type,
        b.created_at,
        CASE WHEN r.id IS NULL THEN 0 ELSE 1 END AS is_read
    FROM broadcast_notifications b
    LEFT JOIN broadcast_notification_reads r
        ON r.broadcast_id = b.id AND r.employee_id = ?
    WHERE b.target_type = 'all' OR b.target_type = ?
    ORDER BY b.created_at DESC, b.id DESC
    LIMIT 100
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $employeeId, $employeeType);
$stmt->execute();
$res = $stmt->get_result();

$items = [];
$unreadCount = 0;
while ($row = $res->fetch_assoc()) {
    $isRead = ((int)$row['is_read']) === 1;
    if (!$isRead) $unreadCount++;

    $path = trim((string)($row['attachment_path'] ?? ''));
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $attType = (string)($row['attachment_type'] ?? 'none');
    if ($path === '') {
        $attType = 'none';
    } elseif ($attType === 'none') {
        $attType = ($ext === 'pdf') ? 'pdf' : 'image';
    }

    $items[] = [
        'id' => (int)$row['id'],
        'title' => (string)$row['title'],
        'body' => (string)$row['body'],
        'attachment_path' => $path !== '' ? $path : null,
        'attachment_type' => $attType,
        'created_at' => (string)$row['created_at'],
        'is_read' => $isRead,
    ];
}

if (ob_get_length()) ob_clean();
echo json_encode([
    'success' => true,
    'data' => [
        'unread_count' => $unreadCount,
        'items' => $items,
    ],
]);