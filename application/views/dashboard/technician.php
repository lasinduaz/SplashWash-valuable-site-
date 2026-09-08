<?php
require_once __DIR__ . '/../../php/config/session.php';

if (!start_app_session() || !isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.html');
    exit;
}

if (($_SESSION['role'] ?? null) !== 'technician') {
    http_response_code(403);
    exit('Access denied.');
}

require __DIR__ . '/technician_view.html';