<?php
require_once __DIR__ . '/../config/session.php';

start_app_session();
require_csrf_token();
destroy_app_session();

header('Content-Type: application/json');
echo json_encode(['logged_out' => true]);
