<?php
// Unduh APK aplikasi mobile (publik, tanpa login).
require_once __DIR__ . '/config.php';

if (!is_file(APK_PATH) || !is_readable(APK_PATH)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'APK belum tersedia.';
    exit;
}

while (ob_get_level() > 0) {
    ob_end_clean();
}

$size = filesize(APK_PATH);
header('Content-Type: application/vnd.android.package-archive');
header('Content-Disposition: attachment; filename="' . APK_FILE_NAME . '"');
header('Content-Length: ' . $size);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-cache, must-revalidate');
readfile(APK_PATH);
exit;
