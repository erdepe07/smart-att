<?php
header('Content-Type: application/json; charset=utf-8');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once './../config/database.php';

try {
    $raw = json_decode(file_get_contents('php://input'), true);
    $in = is_array($raw) ? array_merge($_POST, $raw) : $_POST;

    $employeeId  = (int)($in['employee_id'] ?? 0);
    $token       = trim((string)($in['fcm_token'] ?? ''));
    $oldToken    = trim((string)($in['old_fcm_token'] ?? ''));
    $empType     = strtolower(trim((string)($in['employee_type'] ?? 'back_office')));
    $deviceModel = trim((string)($in['device_model'] ?? ''));

    if ($employeeId <= 0 || $token === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'employee_id atau fcm_token kosong']);
        exit;
    }

    if ($empType === '') {
        $empType = 'back_office';
    }
    $deviceVal = $deviceModel === '' ? null : $deviceModel;

    if ($oldToken !== '' && $oldToken !== $token) {
        $deact = $conn->prepare("
            UPDATE employee_fcm_tokens
            SET is_active = 0, updated_at = NOW()
            WHERE fcm_token = ?
        ");
        $deact->bind_param("s", $oldToken);
        $deact->execute();
    }

    $stmt = $conn->prepare("
        INSERT INTO employee_fcm_tokens (employee_id, employee_type, fcm_token, device_model, is_active, updated_at)
        VALUES (?, ?, ?, ?, 1, NOW())
        ON DUPLICATE KEY UPDATE
            employee_id = VALUES(employee_id),
            employee_type = VALUES(employee_type),
            device_model = COALESCE(VALUES(device_model), device_model),
            is_active = 1,
            updated_at = NOW()
    ");
    $stmt->bind_param("isss", $employeeId, $empType, $token, $deviceVal);
    $stmt->execute();

    echo json_encode(['success' => true]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}