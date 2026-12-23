<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
require_login();

$me = current_admin();

// Sesuaikan path ini ke file Service Account JSON di luar folder publik (public_html).
const FCM_SERVICE_ACCOUNT_JSON = '/home/smartatt/firebase-service-account.json';

function fcm_base64url(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function fcm_get_access_token(string $jsonPath): array {
    if (!is_file($jsonPath) || !is_readable($jsonPath)) {
        throw new RuntimeException('File Service Account Firebase tidak ditemukan atau tidak bisa dibaca.');
    }
    $sa = json_decode((string)file_get_contents($jsonPath), true);
    if (!is_array($sa) || empty($sa['client_email']) || empty($sa['private_key']) || empty($sa['project_id'])) {
        throw new RuntimeException('Format Service Account Firebase JSON tidak valid.');
    }

    $now = time();
    $header = fcm_base64url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
    $claims = fcm_base64url(json_encode([
        'iss'   => $sa['client_email'],
        'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
        'aud'   => 'https://oauth2.googleapis.com/token',
        'iat'   => $now,
        'exp'   => $now + 3600,
    ]));

    $signingInput = $header . '.' . $claims;
    $privKey = openssl_pkey_get_private($sa['private_key']);
    if ($privKey === false) {
        throw new RuntimeException('Private key pada Service Account tidak valid.');
    }
    $signature = '';
    if (!openssl_sign($signingInput, $signature, $privKey, OPENSSL_ALGO_SHA256)) {
        throw new RuntimeException('Gagal menandatangani JWT untuk FCM.');
    }
    $jwt = $signingInput . '.' . fcm_base64url($signature);

    $ch = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_POSTFIELDS     => http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion'  => $jwt,
        ]),
    ]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($raw === false) {
        throw new RuntimeException('Gagal meminta OAuth2 token: ' . $err);
    }
    $data = json_decode($raw, true);
    if ($code !== 200 || empty($data['access_token'])) {
        throw new RuntimeException('OAuth2 token gagal (HTTP ' . $code . ').');
    }

    return [
        'project_id'   => (string)$sa['project_id'],
        'access_token' => (string)$data['access_token'],
    ];
}

function fcm_send_topic(string $projectId, string $accessToken, string $topic, string $title, string $body, int $broadcastId, string $attachmentType): array {
    $url = 'https://fcm.googleapis.com/v1/projects/' . rawurlencode($projectId) . '/messages:send';
    $payload = [
        'message' => [
            'topic' => $topic,
            'notification' => [
                'title' => $title,
                'body'  => $body,
            ],
            'data' => [
                'broadcast_id'    => (string)$broadcastId,
                'title'           => $title,
                'body'            => $body,
                'attachment_type' => $attachmentType,
            ],
            'android' => [
                'priority' => 'high',
                'notification' => [
                    'sound' => 'default',
                ],
            ],
        ],
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json; charset=utf-8',
        ],
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
    ]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($raw === false) {
        return ['ok' => false, 'error' => $err ?: 'cURL error'];
    }
    $decoded = json_decode($raw, true);
    if ($code >= 200 && $code < 300) {
        return ['ok' => true, 'name' => (string)($decoded['name'] ?? '')];
    }
    $msg = (string)($decoded['error']['message'] ?? ('HTTP ' . $code));
    return ['ok' => false, 'error' => $msg];
}

function broadcast_save_attachment(array $file): array {
    if (empty($file['name']) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, 'none'];
    }
    if ((int)$file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload lampiran gagal (kode ' . (int)$file['error'] . ').');
    }
    $maxBytes = 5 * 1024 * 1024;
    if ((int)$file['size'] > $maxBytes) {
        throw new RuntimeException('Ukuran lampiran maksimal 5 MB.');
    }

    $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    $imgExts = ['jpg', 'jpeg', 'png', 'webp'];
    $pdfExts = ['pdf'];
    if (in_array($ext, $imgExts, true)) {
        $type = 'image';
    } elseif (in_array($ext, $pdfExts, true)) {
        $type = 'pdf';
    } else {
        throw new RuntimeException('Format lampiran harus JPG, PNG, WEBP, atau PDF.');
    }

    $relDir = 'uploads/broadcasts/' . date('Y/m');
    $absDir = __DIR__ . '/' . $relDir;
    if (!is_dir($absDir) && !mkdir($absDir, 0755, true) && !is_dir($absDir)) {
        throw new RuntimeException('Gagal membuat folder upload lampiran.');
    }

    $filename = 'bc_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $absPath = $absDir . '/' . $filename;
    if (!move_uploaded_file((string)$file['tmp_name'], $absPath)) {
        throw new RuntimeException('Gagal menyimpan file lampiran ke server.');
    }

    return [$relDir . '/' . $filename, $type];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf('broadcast');
    $action = (string)($_POST['action'] ?? 'send');

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $n = db_exec($conn, "DELETE FROM broadcast_notifications WHERE id = ?", 'i', [$id]);
            flash($n > 0 ? 'success' : 'error', $n > 0 ? 'Broadcast dihapus.' : 'Data broadcast tidak ditemukan.');
        } catch (Throwable $ex) {
            flash('error', 'Gagal menghapus: ' . safe_err($ex));
        }
        redirect('broadcast');
    }

    $title = trim((string)($_POST['title'] ?? ''));
    $body  = trim((string)($_POST['body'] ?? ''));
    $target = strtolower(trim((string)($_POST['target_type'] ?? 'all')));
    $allowedTargets = ['all' => 'broadcast_all', 'sales' => 'broadcast_sales', 'back_office' => 'broadcast_back_office'];

    if ($title === '' || $body === '') {
        flash('error', 'Judul dan isi pesan broadcast wajib diisi.');
        redirect('broadcast');
    }
    if (!isset($allowedTargets[$target])) {
        flash('error', 'Target penerima tidak valid.');
        redirect('broadcast');
    }

    $topic = $allowedTargets[$target];
    $broadcastId = 0;
    $attPath = null;
    $attType = 'none';

    try {
        [$attPath, $attType] = broadcast_save_attachment($_FILES['attachment'] ?? []);

        $stmt = $conn->prepare(
            "INSERT INTO broadcast_notifications (title, body, target_type, attachment_path, attachment_type, created_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())"
        );
        $createdBy = (int)$me['employee_id'];
        $stmt->bind_param('sssssi', $title, $body, $target, $attPath, $attType, $createdBy);
        $stmt->execute();
        $broadcastId = (int)$conn->insert_id;
        $stmt->close();

        $auth = fcm_get_access_token(FCM_SERVICE_ACCOUNT_JSON);
        $res = fcm_send_topic(
            $auth['project_id'],
            $auth['access_token'],
            $topic,
            $title,
            $body,
            $broadcastId,
            $attType
        );

        if ($res['ok']) {
            flash('success', 'Broadcast terkirim ke topik ' . $topic . '.');
        } else {
            flash('error', 'Tersimpan di database, tapi FCM gagal: ' . $res['error']);
        }
    } catch (Throwable $ex) {
        flash('error', 'Gagal memproses broadcast: ' . safe_err($ex));
    }

    $back = 'broadcast';
    if (!empty($_POST['back']) && preg_match('/^[a-z0-9_=&%.-]*$/i', $_POST['back'])) {
        $back .= '?' . $_POST['back'];
    }
    redirect($back);
}

$targetFilter = strtolower(trim((string)($_GET['target'] ?? '')));
if (!in_array($targetFilter, ['', 'all', 'sales', 'back_office'], true)) {
    $targetFilter = '';
}
$q = trim((string)($_GET['q'] ?? ''));

$where = ['1=1'];
$types = '';
$params = [];
if ($targetFilter !== '') {
    $where[] = 'b.target_type = ?';
    $types .= 's';
    $params[] = $targetFilter;
}
if ($q !== '') {
    $where[] = '(b.title LIKE ? OR b.body LIKE ?)';
    $types .= 'ss';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
$W = implode(' AND ', $where);

$counts = ['all' => 0, 'sales' => 0, 'back_office' => 0];
$totalAll = 0;
try {
    foreach (db_all($conn, "SELECT target_type AS t, COUNT(*) AS c FROM broadcast_notifications GROUP BY target_type") as $c) {
        $k = strtolower((string)$c['t']);
        $counts[$k] = (int)$c['c'];
        $totalAll += (int)$c['c'];
    }
} catch (Throwable $t) {
    $totalAll = 0;
}

$activeDevices = 0;
try {
    $activeDevices = (int)db_val($conn, "SELECT COUNT(DISTINCT fcm_token) FROM employee_fcm_tokens WHERE is_active = 1");
} catch (Throwable $t) {
    $activeDevices = 0;
}

$per = 20;
$page = max(1, (int)($_GET['hal'] ?? 1));
$total = 0;
$rows = [];
try {
    $total = (int)db_val($conn, "SELECT COUNT(*) FROM broadcast_notifications b WHERE $W", $types, $params);
    $page = min($page, max(1, (int)ceil($total / $per)));
    $offset = ($page - 1) * $per;
    $rows = db_all(
        $conn,
        "SELECT b.*,
                e.full_name AS sender_name,
                (SELECT COUNT(DISTINCT r.employee_id) FROM broadcast_notification_reads r WHERE r.broadcast_id = b.id) AS read_count
         FROM broadcast_notifications b
         LEFT JOIN employees e ON e.id = b.created_by
         WHERE $W
         ORDER BY b.created_at DESC
         LIMIT $per OFFSET $offset",
        $types,
        $params
    );
} catch (Throwable $t) {
    $rows = [];
}

$back = http_build_query(array_filter(['target' => $targetFilter, 'q' => $q, 'hal' => $page > 1 ? $page : null]));
$targetLabels = [
    'all'         => 'Semua Karyawan',
    'sales'       => 'Sales',
    'back_office' => 'Back Office',
];

page_start('Broadcast Notifikasi', 'broadcast');
?>
<section class="card">
    <form method="post" enctype="multipart/form-data" class="filters" style="align-items:flex-end">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="send">
        <input type="hidden" name="back" value="<?= e($back) ?>">

        <div class="f" style="min-width:180px">
            <label for="target_type">Target Penerima</label>
            <select id="target_type" name="target_type">
                <option value="all">Semua (broadcast_all)</option>
                <option value="sales">Sales (broadcast_sales)</option>
                <option value="back_office">Back Office (broadcast_back_office)</option>
            </select>
        </div>
        <div class="f" style="flex:1;min-width:220px">
            <label for="title">Judul</label>
            <input type="text" id="title" name="title" required maxlength="150" placeholder="Contoh: Pengumuman Jadwal Shift">
        </div>
        <div class="f" style="flex:2;min-width:260px">
            <label for="body">Isi Pesan</label>
            <input type="text" id="body" name="body" required maxlength="500" placeholder="Tulis pesan broadcast ke aplikasi mobile...">
        </div>
        <div class="f" style="min-width:200px">
            <label for="attachment">Lampiran (opsional)</label>
            <input type="file" id="attachment" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf">
        </div>
        <button class="btn primary" type="submit">Kirim Broadcast</button>
    </form>
    <p class="muted" style="margin-top:8px">Perangkat aktif terdaftar di database: <b><?= $activeDevices ?></b></p>
</section>

<section class="card">
    <div class="tabs">
        <a href="broadcast" class="<?= $targetFilter === '' ? 'on' : '' ?>">Semua<small><?= $totalAll ?></small></a>
        <?php foreach ($targetLabels as $k => $lbl): ?>
            <a href="?target=<?= e(rawurlencode($k)) ?>" class="<?= $targetFilter === $k ? 'on' : '' ?>"><?= e($lbl) ?><small><?= (int)($counts[$k] ?? 0) ?></small></a>
        <?php endforeach; ?>
    </div>
    <form method="get" class="filters">
        <input type="hidden" name="target" value="<?= e($targetFilter) ?>">
        <div class="f"><label for="q">Cari judul / isi</label><input type="search" id="q" name="q" value="<?= e($q) ?>"></div>
        <button class="btn primary" type="submit">Cari</button>
    </form>

    <div class="table-wrap">
    <table>
        <thead><tr><th>Judul</th><th>Target</th><th>Pesan</th><th>Lampiran</th><th>Dibaca</th><th>Pengirim</th><th>Waktu</th><th></th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="8" class="empty">Belum ada riwayat broadcast.</td></tr><?php endif; ?>
        <?php foreach ($rows as $r):
            $attUrl = !empty($r['attachment_path']) ? foto_url($r['attachment_path']) : null;
            $tKey = strtolower((string)($r['target_type'] ?? 'all'));
        ?>
            <tr>
                <td><b><?= e($r['title']) ?></b></td>
                <td><?= badge($targetLabels[$tKey] ?? $tKey) ?></td>
                <td style="max-width:300px;white-space:normal"><?= e($r['body']) ?></td>
                <td><?= $attUrl ? '<a target="_blank" rel="noopener" href="' . e($attUrl) . '">Buka</a>' : '<span class="muted">-</span>' ?></td>
                <td class="nowrap"><?= (int)($r['read_count'] ?? 0) ?></td>
                <td class="nowrap"><?= e($r['sender_name'] ?: '-') ?></td>
                <td class="nowrap"><?= !empty($r['created_at']) ? e(tgl_jam($r['created_at'])) : '-' ?></td>
                <td>
                    <form method="post" data-confirm="Hapus riwayat broadcast ini?">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <button class="btn sm danger" type="submit">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?= pager($total, $page, $per) ?>
</section>
<?php page_end(); ?>