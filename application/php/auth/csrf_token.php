<?php
require_once __DIR__ . '/../config/session.php';

start_app_session();
header('Content-Type: application/json');

echo json_encode([
    'csrf_token' => get_csrf_token(),
]);
