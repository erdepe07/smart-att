<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';

date_default_timezone_set('Asia/Jakarta');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$requestId  = isset($input['request_id']) ? (int)$input['request_id'] : 0;
$approverId = isset($input['approver_id']) ? (int)$input['approver_id'] : 0;
$decision   = trim((string)($input['decision'] ?? ''));

if ($requestId <= 0 || $approverId <= 0 || !in_array($decision, ['approved', 'rejected'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Parameter approval tidak valid']);
    exit;
}

$chk = $conn->prepare("
    SELECT lr.id, lr.approval_status, e.manager_id
    FROM leave_requests lr
    INNER JOIN employees e ON e.id = lr.employee_id
    WHERE lr.id = ?
    LIMIT 1
");
$chk->bind_param('i', $requestId);
$chk->execute();
$row = $chk->get_result()->fetch_assoc();

if (!$row) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Pengajuan tidak ditemukan']);
    exit;
}
if ((int)$row['manager_id'] !== $approverId) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Anda bukan atasan langsung karyawan ini']);
    exit;
}
if ($row['approval_status'] !== 'pending') {
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => 'Pengajuan sudah diproses sebelumnya']);
    exit;
}

$now = date('Y-m-d H:i:s');
$upd = $conn->prepare("
    UPDATE leave_requests
    SET approval_status = ?, approved_by = ?, approved_at = ?
    WHERE id = ?
");
$upd->bind_param('sisi', $decision, $approverId, $now, $requestId);

if ($upd->execute()) {
    echo json_encode([
        'success' => true,
        'message' => $decision === 'approved' ? 'Pengajuan disetujui' : 'Pengajuan ditolak',
        'data' => [
            'id' => $requestId,
            'approval_status' => $decision,
            'approved_by' => $approverId,
            'approved_at' => $now,
        ],
    ]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal memperbarui status approval']);
}