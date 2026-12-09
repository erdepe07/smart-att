<?php
// Salin file ini menjadi config/database.php lalu isi kredensial database Anda.
// File config/database.php TIDAK ikut di-commit (lihat .gitignore).

$host = 'HOST_DATABASE';
$db   = 'NAMA_DATABASE';
$user = 'USER_DATABASE';
$pass = 'PASSWORD_DATABASE';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'error',
        'message' => 'Database connection failed: ' . $conn->connect_error
    ]);
    exit;
}

$conn->set_charset("utf8mb4");
