<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';

date_default_timezone_set('Asia/Jakarta');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan']);
    exit;
}

$employeeId = isset($_GET['employee_id']) ? (int)$_GET['employee_id'] : 0;
$year       = isset($_GET['year']) ? (int)$_GET['year'] : 0;
$month      = isset($_GET['month']) ? (int)$_GET['month'] : 0;

if ($employeeId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'employee_id wajib diisi']);
    exit;
}

$sql = "
    SELECT
        p.id,
        p.employee_id,
        e.employee_code,
        e.full_name AS employee_name,
        e.department,
        e.position,
        p.period_year,
        p.period_month,
        COALESCE(att.work_days, 0) AS work_days,
        p.basic_salary,
        p.allowances,
        p.overtime_pay,
        p.deductions,
        p.net_salary,
        p.payment_status,
        p.paid_at,
        p.created_at
    FROM payslips p
    INNER JOIN employees e ON e.id = p.employee_id
    LEFT JOIN (
        SELECT
            employee_id,
            YEAR(recorded_at) AS yr,
            MONTH(recorded_at) AS mo,
            COUNT(DISTINCT DATE(recorded_at)) AS work_days
        FROM attendance_logs
        GROUP BY employee_id, YEAR(recorded_at), MONTH(recorded_at)
    ) att ON att.employee_id = p.employee_id
         AND att.yr = p.period_year
         AND att.mo = p.period_month
    WHERE p.employee_id = ?
      AND p.payment_status IN ('published', 'paid')
";
$types  = 'i';
$params = [$employeeId];

if ($year > 0) {
    $sql .= " AND p.period_year = ?";
    $types .= 'i';
    $params[] = $year;
}
if ($month >= 1 && $month <= 12) {
    $sql .= " AND p.period_month = ?";
    $types .= 'i';
    $params[] = $month;
}

$sql .= " ORDER BY p.period_year DESC, p.period_month DESC, p.id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

$items = [];
while ($row = $res->fetch_assoc()) {
    $basic      = (float)$row['basic_salary'];
    $allowances = (float)$row['allowances'];
    $overtime   = (float)$row['overtime_pay'];
    $deductions = (float)$row['deductions'];
    $netSalary  = $row['net_salary'] !== null
        ? (float)$row['net_salary']
        : ($basic + $allowances + $overtime - $deductions);

    $items[] = [
        'id'             => (int)$row['id'],
        'employee_id'    => (int)$row['employee_id'],
        'employee_code'  => $row['employee_code'] ?? '',
        'employee_name'  => $row['employee_name'] ?? '',
        'department'     => $row['department'] ?? '',
        'position'       => $row['position'] ?? '',
        'period_year'    => (int)$row['period_year'],
        'period_month'   => (int)$row['period_month'],
        'work_days'      => (int)($row['work_days'] ?? 0),
        'basic_salary'   => $basic,
        'allowances'     => $allowances,
        'overtime_pay'   => $overtime,
        'deductions'     => $deductions,
        'net_salary'     => $netSalary,
        'payment_status' => $row['payment_status'],
        'paid_at'        => $row['paid_at'],
        'created_at'     => $row['created_at'],
    ];
}

echo json_encode(['success' => true, 'data' => $items]);