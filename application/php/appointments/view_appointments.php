<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db_connection.php';

header('Content-Type: application/json');

if (!start_app_session()) {
    http_response_code(401);
    echo json_encode(['authenticated' => false]);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['authenticated' => false]);
    exit;
}

$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['technician', 'admin'], true)) {
    http_response_code(403);
    echo json_encode(['error' => 'Not authorized.']);
    exit;
}

try {
    if ($role === 'admin') {
        $stmt = $pdo->prepare(
            "SELECT a.id, a.scheduled_for, a.notes,
                    sr.car_model, sr.service_description, sr.status,
                    u.username AS assigned_username
               FROM appointments a
               JOIN service_requests sr ON sr.id = a.request_id
               LEFT JOIN users u ON u.id = a.assigned_to
              ORDER BY a.scheduled_for ASC"
        );
        $stmt->execute();
    } else {
        $stmt = $pdo->prepare(
            "SELECT a.id, a.scheduled_for, a.notes,
                    sr.car_model, sr.service_description, sr.status,
                    u.username AS assigned_username
               FROM appointments a
               JOIN service_requests sr ON sr.id = a.request_id
               LEFT JOIN users u ON u.id = a.assigned_to
              WHERE a.assigned_to = ?
              ORDER BY a.scheduled_for ASC"
        );
        $stmt->execute([(int) $_SESSION['user_id']]);
    }

    echo json_encode(['appointments' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Unable to load appointments.']);
}
