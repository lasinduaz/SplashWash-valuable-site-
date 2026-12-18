<?php
require_once __DIR__ . '/../config/session.php';

start_app_session();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated.']);
    exit;
}

require_once __DIR__ . '/../config/db_connection.php';

$userId = (int) $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

try {
    if ($role === 'technician') {
        $stmt = $pdo->prepare(
            "SELECT a.id, a.scheduled_for, a.notes, sr.car_model, sr.service_description, sr.status
               FROM appointments a
               JOIN service_requests sr ON sr.id = a.request_id
              WHERE a.assigned_to = ?
              ORDER BY a.scheduled_for ASC"
        );
        $stmt->execute([$userId]);
    } elseif ($role === 'admin') {
        $stmt = $pdo->query(
            "SELECT a.id, a.scheduled_for, a.notes, sr.car_model, sr.service_description, sr.status
               FROM appointments a
               JOIN service_requests sr ON sr.id = a.request_id
              ORDER BY a.scheduled_for ASC"
        );
    } else {
        http_response_code(403);
        echo json_encode(['error' => 'Not authorized.']);
        exit;
    }

    echo json_encode($stmt->fetchAll());
} catch (PDOException $e) {
    error_log('Appointment query failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Unable to load appointments.']);
}
