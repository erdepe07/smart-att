<?php
ob_start();
ini_set('display_errors', '0');
error_reporting(E_ALL);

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

function sendJson(int $statusCode, array $payload): void {
    if (ob_get_length()) {
        ob_clean();
    }
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

function resolveAssetBaseUrl(): string {
    $allowedBases = [
        'https://embagroup-it.com',
        'https://embaofficial.com',
    ];

    $candidate = trim((string)(
        $_POST['base_url']
        ?? $_SERVER['HTTP_X_ASSET_BASE_URL']
        ?? ''
    ));

    if ($candidate !== '') {
        $parts = parse_url($candidate);
        if (is_array($parts) && !empty($parts['scheme']) && !empty($parts['host'])) {
            $scheme = strtolower((string)$parts['scheme']);
            $host = strtolower((string)$parts['host']);
            $port = isset($parts['port']) ? ':' . (int)$parts['port'] : '';
            $normalized = "{$scheme}://{$host}{$port}";

            if (in_array($normalized, $allowedBases, true)) {
                return $normalized;
            }
        }
    }

    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443)
    );
    $scheme = $isHttps ? 'https' : 'http';
    $host = preg_replace('/[^a-zA-Z0-9\.\-:]/', '', (string)($_SERVER['HTTP_HOST'] ?? ''));

    if ($host !== '') {
        $currentOrigin = "{$scheme}://{$host}";
        if (in_array($currentOrigin, $allowedBases, true)) {
            return $currentOrigin;
        }
    }

    return $allowedBases[0];
}

function resolveUploadPrefix(): string {
    $rawPrefix = trim((string)(
        $_POST['path_prefix']
        ?? getenv('PROFILE_UPLOAD_PREFIX')
        ?: '/uploads/profiles'
    ));
    $clean = trim(str_replace('\\', '/', $rawPrefix), '/');
    if ($clean === '' || str_contains($clean, '..')) {
        return '/uploads/profiles';
    }
    return $clean;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(405, ['success' => false, 'message' => 'Method not allowed']);
}

$employeeId = isset($_POST['employee_id']) ? (int)$_POST['employee_id'] : 0;
if ($employeeId <= 0) {
    sendJson(400, ['success' => false, 'message' => 'employee_id tidak valid']);
}

if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
    sendJson(400, ['success' => false, 'message' => 'File foto wajib diupload']);
}

$tmpPath = $_FILES['photo']['tmp_name'];
$mimeType = mime_content_type($tmpPath) ?: 'image/jpeg';
$allowedMimes = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

if (!isset($allowedMimes[$mimeType])) {
    sendJson(400, ['success' => false, 'message' => 'Format foto harus JPG, PNG, atau WEBP']);
}

$uploadDir = __DIR__ . '/../uploads/profiles';
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
        sendJson(500, ['success' => false, 'message' => 'Gagal membuat folder upload profil']);
    }
}

$ext = $allowedMimes[$mimeType];
$fileName = 'prof_' . $employeeId . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
$fullPath = $uploadDir . '/' . $fileName;
$prefix = resolveUploadPrefix();
$relativePath = $prefix . '/' . $fileName;

if (!move_uploaded_file($tmpPath, $fullPath)) {
    sendJson(500, ['success' => false, 'message' => 'Gagal menyimpan file foto profil']);
}

// Ambil foto lama untuk dihapus jika ada
$stmtOld = $conn->prepare("SELECT foto_profile FROM employees WHERE id = ? LIMIT 1");
$stmtOld->bind_param("i", $employeeId);
$stmtOld->execute();
$oldRow = $stmtOld->get_result()->fetch_assoc();

$stmt = $conn->prepare("UPDATE employees SET foto_profile = ?, updated_at = NOW() WHERE id = ?");
$stmt->bind_param("si", $relativePath, $employeeId);
$stmt->execute();

// Hapus foto lama (kegagalan membersihkan file lama TIDAK boleh menggagalkan unggahan)
if (!empty($oldRow['foto_profile'])) {
    try {
        $oldRel = ltrim(str_replace('\\', '/', (string)$oldRow['foto_profile']), '/');
        // Path di database bisa 'att/uploads/profiles/x.jpg' atau 'uploads/profiles/x.jpg'.
        // Folder uploads selalu sejajar dengan folder api/, jadi cukup naik satu tingkat.
        $oldWithoutAtt = (strncmp($oldRel, 'att/', 4) === 0) ? substr($oldRel, 4) : $oldRel;
        $uploadsRoot = realpath(__DIR__ . '/../uploads');
        $candidate = realpath(__DIR__ . '/../' . $oldWithoutAtt);
        if (
            strpos($oldRel, '..') === false
            && $uploadsRoot !== false && $candidate !== false
            && strncmp($candidate, $uploadsRoot . DIRECTORY_SEPARATOR, strlen($uploadsRoot) + 1) === 0
            && is_file($candidate)
            && $candidate !== realpath($fullPath)
        ) {
            @unlink($candidate);
        }
    } catch (Throwable $e) {
        error_log('[upload_profile_photo] gagal hapus foto lama: ' . $e->getMessage());
    }
}

$baseUrl = resolveAssetBaseUrl();

sendJson(200, [
    'success' => true,
    'message' => 'Foto profil berhasil diperbarui',
    'data' => [
        'employee_id'  => $employeeId,
        'foto_profile' => $relativePath,
        'photo_url'    => $baseUrl . '/' . ltrim($relativePath, '/'),
    ],
]);