<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';

date_default_timezone_set('Asia/Jakarta');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $scope      = isset($_GET['scope']) ? trim((string)$_GET['scope']) : 'mine';
    $employeeId = isset($_GET['employee_id']) ? (int)$_GET['employee_id'] : 0;
    $approverId = isset($_GET['approver_id']) ? (int)$_GET['approver_id'] : 0;
    $status     = isset($_GET['status']) ? trim((string)$_GET['status']) : '';

    $allowedStatus = ['pending', 'approved', 'rejected'];

    // Hitung jumlah bawahan langsung & pending approval untuk user yang mengecek
    $checkId = $scope === 'team' ? $approverId : $employeeId;
    $teamCount = 0;
    $teamPendingCount = 0;
    if ($checkId > 0) {
        $stmtTeam = $conn->prepare("
            SELECT
                COUNT(DISTINCT e.id) AS team_count,
                SUM(CASE WHEN lr.approval_status = 'pending' THEN 1 ELSE 0 END) AS team_pending
            FROM employees e
            LEFT JOIN leave_requests lr ON lr.employee_id = e.id
            WHERE e.manager_id = ?
        ");
        $stmtTeam->bind_param('i', $checkId);
        $stmtTeam->execute();
        $teamRow = $stmtTeam->get_result()->fetch_assoc();
        $teamCount = (int)($teamRow['team_count'] ?? 0);
        $teamPendingCount = (int)($teamRow['team_pending'] ?? 0);
    }

    if ($scope === 'team') {
        if ($approverId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'approver_id wajib diisi']);
            exit;
        }

        $sql = "
            SELECT
                lr.id,
                lr.employee_id,
                e.full_name AS employee_name,
                e.employee_code,
                e.position AS employee_position,
                lr.leave_type,
                lr.start_date,
                lr.end_date,
                lr.total_days,
                lr.reason,
                lr.attachment_path,
                lr.approval_status,
                lr.approved_by,
                ap.full_name AS approved_by_name,
                lr.approved_at,
                lr.created_at
            FROM leave_requests lr
            INNER JOIN employees e ON e.id = lr.employee_id
            LEFT JOIN employees ap ON ap.id = lr.approved_by
            WHERE e.manager_id = ?
        ";
        $types = 'i';
        $params = [$approverId];

        if (in_array($status, $allowedStatus, true)) {
            $sql .= " AND lr.approval_status = ?";
            $types .= 's';
            $params[] = $status;
        }
        $sql .= " ORDER BY (lr.approval_status = 'pending') DESC, lr.created_at DESC, lr.id DESC";
    } else {
        if ($employeeId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'employee_id wajib diisi']);
            exit;
        }

        $sql = "
            SELECT
                lr.id,
                lr.employee_id,
                e.full_name AS employee_name,
                e.employee_code,
                e.position AS employee_position,
                lr.leave_type,
                lr.start_date,
                lr.end_date,
                lr.total_days,
                lr.reason,
                lr.attachment_path,
                lr.approval_status,
                lr.approved_by,
                ap.full_name AS approved_by_name,
                lr.approved_at,
                lr.created_at
            FROM leave_requests lr
            INNER JOIN employees e ON e.id = lr.employee_id
            LEFT JOIN employees ap ON ap.id = lr.approved_by
            WHERE lr.employee_id = ?
        ";
        $types = 'i';
        $params = [$employeeId];

        if (in_array($status, $allowedStatus, true)) {
            $sql .= " AND lr.approval_status = ?";
            $types .= 's';
            $params[] = $status;
        }
        $sql .= " ORDER BY lr.created_at DESC, lr.id DESC";
    }

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();

    $items = [];
    while ($row = $res->fetch_assoc()) {
        $items[] = [
            'id' => (int)$row['id'],
            'employee_id' => (int)$row['employee_id'],
            'employee_name' => $row['employee_name'] ?? '',
            'employee_code' => $row['employee_code'] ?? '',
            'employee_position' => $row['employee_position'] ?? '',
            'leave_type' => $row['leave_type'],
            'start_date' => $row['start_date'],
            'end_date' => $row['end_date'],
            'total_days' => (float)$row['total_days'],
            'reason' => $row['reason'] ?? '',
            'attachment_path' => $row['attachment_path'] ?? '',
            'approval_status' => $row['approval_status'],
            'approved_by' => $row['approved_by'] !== null ? (int)$row['approved_by'] : null,
            'approved_by_name' => $row['approved_by_name'] ?? '',
            'approved_at' => $row['approved_at'],
            'created_at' => $row['created_at'],
        ];
    }

    echo json_encode([
        'success' => true,
        'meta' => [
            'team_count' => $teamCount,
            'team_pending_count' => $teamPendingCount,
        ],
        'data' => $items,
    ]);
    exit;
}

if ($method === 'POST') {
    $isMultipart = !empty($_POST) || !empty($_FILES);
    $input = $isMultipart ? $_POST : (json_decode(file_get_contents('php://input'), true) ?? []);

    $employeeId = isset($input['employee_id']) ? (int)$input['employee_id'] : 0;
    $leaveType  = trim((string)($input['leave_type'] ?? ''));
    $startDate  = trim((string)($input['start_date'] ?? ''));
    $endDate    = trim((string)($input['end_date'] ?? ''));
    $reason     = trim((string)($input['reason'] ?? ''));

    $allowedTypes = ['izin', 'sakit', 'cuti_tahunan', 'cuti_khusus'];
    if ($employeeId <= 0 || !in_array($leaveType, $allowedTypes, true)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Parameter karyawan atau jenis izin/cuti tidak valid']);
        exit;
    }

    $dStart = DateTime::createFromFormat('Y-m-d', $startDate);
    $dEnd   = DateTime::createFromFormat('Y-m-d', $endDate);
    if (!$dStart || !$dEnd || $dStart->format('Y-m-d') !== $startDate || $dEnd->format('Y-m-d') !== $endDate) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Format tanggal harus YYYY-MM-DD']);
        exit;
    }
    if ($dEnd < $dStart) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai']);
        exit;
    }

    $chk = $conn->prepare("
        SELECT id FROM leave_requests
        WHERE employee_id = ?
          AND approval_status IN ('pending', 'approved')
          AND NOT (end_date < ? OR start_date > ?)
        LIMIT 1
    ");
    $chk->bind_param('iss', $employeeId, $startDate, $endDate);
    $chk->execute();
    if ($chk->get_result()->fetch_assoc()) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Sudah ada pengajuan izin/cuti pada rentang tanggal tersebut']);
        exit;
    }

    $totalDays = (float)($dStart->diff($dEnd)->days + 1);
    $attachmentPath = '';

    if (!empty($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $tmpName  = $_FILES['attachment']['tmp_name'];
        $origName = basename((string)$_FILES['attachment']['name']);
        $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

        if (!in_array($ext, $allowedExt, true)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Lampiran hanya boleh JPG, PNG, WEBP, atau PDF']);
            exit;
        }
        if ($_FILES['attachment']['size'] > 5 * 1024 * 1024) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Ukuran lampiran maksimal 5 MB']);
            exit;
        }

        $uploadDir = __DIR__ . '/../uploads/leaves';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }
        $fileName   = 'leave_' . $employeeId . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $targetFile = $uploadDir . '/' . $fileName;

        if (!move_uploaded_file($tmpName, $targetFile)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Gagal menyimpan lampiran']);
            exit;
        }
        $attachmentPath = 'uploads/leaves/' . $fileName;
    }

    $stmt = $conn->prepare("
        INSERT INTO leave_requests
            (employee_id, leave_type, start_date, end_date, total_days, reason, attachment_path, approval_status)
        VALUES
            (?, ?, ?, ?, ?, ?, ?, 'pending')
    ");
    $stmt->bind_param('isssdss', $employeeId, $leaveType, $startDate, $endDate, $totalDays, $reason, $attachmentPath);

    if ($stmt->execute()) {
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Pengajuan izin/cuti berhasil dikirim',
            'data' => [
                'id' => (int)$conn->insert_id,
                'total_days' => $totalDays,
                'approval_status' => 'pending',
                'attachment_path' => $attachmentPath,
            ],
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan pengajuan']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan']);