<?php
require_once __DIR__ . '/../config/session.php';

$active = start_app_session();
header('Content-Type: application/json');

if (!$active || !isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'authenticated' => false,
        'csrf_token' => get_csrf_token(),
    ]);
    exit;
}

echo json_encode([
    'authenticated' => true,
    'username' => $_SESSION['username'] ?? '',
    'role' => $_SESSION['role'] ?? '',
    'csrf_token' => get_csrf_token(),
]);
