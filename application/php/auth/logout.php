<?php
require_once __DIR__ . '/../config/session.php';

if (!start_app_session() || !validate_csrf_token()) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['logged_out' => false]);
    exit;
}
destroy_app_session();

header('Content-Type: application/json');
echo json_encode(['logged_out' => true]);
