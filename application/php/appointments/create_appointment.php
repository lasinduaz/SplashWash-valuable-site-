<?php
// /application/php/appointments/create_appointment.php

require_once __DIR__ . '/../config/session.php';

if (!start_app_session()) {
    http_response_code(401);
    echo "Session expired.";
    exit;
}
if (!validate_csrf_token()) {
    http_response_code(403);
    echo "Invalid CSRF token.";
    exit;
}
require_once __DIR__ . '/../config/db_connection.php';
require_once __DIR__ . '/../config/input_security.php';

// FIX 1 Proper HTTP status on auth failure
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo "Not authorized.";
    exit;
}

// FIX 2 Type-safe extraction and validation (was raw $_POST with no checks)
$request_id    = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);
$assignedInput = trim($_POST['assigned_to'] ?? '');
$assigned_to   = $assignedInput === '' ? null : filter_var($assignedInput, FILTER_VALIDATE_INT);
$scheduled_for = trim($_POST['scheduled_for'] ?? '');
$notes         = trim($_POST['notes'] ?? '');

block_sql_injection([$scheduled_for, $notes], 'create_appointment');

// FIX 3 Server-side validation — all required fields must be present and valid
if (!$request_id || !$scheduled_for) {
    http_response_code(400);
    echo "Request ID and scheduled date/time are required.";
    exit;
}

// FIX 4 Validate datetime format to prevent garbage data
$format = str_contains($scheduled_for, 'T') ? 'Y-m-d\TH:i' : 'Y-m-d H:i:s';
$dt = \DateTime::createFromFormat($format, $scheduled_for);
$errors = \DateTime::getLastErrors();
if (!$dt || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
    http_response_code(400);
    echo "Invalid date/time format. Use YYYY-MM-DD HH:MM:SS.";
    exit;
}
$scheduled_for = $dt->format('Y-m-d H:i:s'); // normalize
if ($dt <= new \DateTime()) {
    http_response_code(400);
    echo "Scheduled date/time must be in the future.";
    exit;
}
if ($assignedInput !== '' && ($assigned_to === false || $assigned_to <= 0)) {
    http_response_code(400);
    echo "Invalid technician ID.";
    exit;
}

try {
    $requestCheck = $pdo->prepare("SELECT id FROM service_requests WHERE id = ?");
    $requestCheck->execute([$request_id]);
    if (!$requestCheck->fetch()) {
        http_response_code(400);
        echo "Invalid service request.";
        exit;
    }

    if ($assigned_to !== null) {
        $technicianCheck = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'technician'");
        $technicianCheck->execute([$assigned_to]);
        if (!$technicianCheck->fetch()) {
            http_response_code(400);
            echo "Assigned user must be a technician.";
            exit;
        }
    }
} catch (\PDOException $e) {
    http_response_code(500);
    echo "Error validating appointment.";
    exit;
}

// FIX 5 Use prepared statement to prevent SQL Injection
//         Original: "INSERT INTO appointments ...
//  VALUES ($request_id, '$scheduled_for', $assigned_to, '$notes')"
//         — unquoted integers allowed direct injection
try {
    $stmt = $pdo->prepare(
        "INSERT INTO appointments (request_id, scheduled_for, assigned_to, notes)
         VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([
        $request_id,
        $scheduled_for,
        $assigned_to,
        $notes
    ]);
    echo "Appointment created.";
} catch (\PDOException $e) {
    http_response_code(500);
    echo "Error creating appointment. Please try again.";
}
