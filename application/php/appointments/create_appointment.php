<?php
// /application/php/appointments/create_appointment.php

require_once __DIR__ . '/../config/session.php';
start_app_session();
require_csrf_token();
require_once __DIR__ . '/../config/db_connection.php';
require_once __DIR__ . '/../config/input_security.php';

// FIX 1 Proper HTTP status on auth failure
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo "Not authorized.";
    exit;
}

// FIX 2 Type-safe extraction and validation (was raw $_POST with no checks)
$request_id    = filter_input(INPUT_POST, 'request_id',    FILTER_VALIDATE_INT);
$assignedRaw   = trim((string) ($_POST['assigned_to'] ?? ''));
$assigned_to   = $assignedRaw === '' ? null : filter_var($assignedRaw, FILTER_VALIDATE_INT);
$scheduled_for = trim($_POST['scheduled_for'] ?? '');
$notes         = trim($_POST['notes'] ?? '');

block_sql_injection([$scheduled_for, $notes], 'create_appointment');

// FIX 3 Server-side validation — all required fields must be present and valid
if ($request_id === false || $request_id === null || $request_id < 1 || $scheduled_for === '') {
    http_response_code(400);
    echo "Request ID and scheduled date/time are required.";
    exit;
}

if ($assignedRaw !== '' && ($assigned_to === false || $assigned_to < 1)) {
    http_response_code(400);
    echo "Assigned technician ID must be a positive integer.";
    exit;
}

// FIX 4 Validate datetime format to prevent garbage data
$dt = \DateTime::createFromFormat('Y-m-d H:i:s', $scheduled_for);
$errors = \DateTime::getLastErrors();
if (!$dt || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
    $dt = \DateTime::createFromFormat('Y-m-d\TH:i', $scheduled_for);
    $errors = \DateTime::getLastErrors();
}
if (!$dt || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
    http_response_code(400);
    echo "Invalid date/time format. Use YYYY-MM-DD HH:MM:SS.";
    exit;
}
$scheduled_for = $dt->format('Y-m-d H:i:s'); // normalize

if ($dt <= new \DateTimeImmutable('now')) {
    http_response_code(400);
    echo "Appointments must be scheduled in the future.";
    exit;
}

if ($assigned_to !== null && $assigned_to !== false) {
    $technicianStmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'technician'");
    $technicianStmt->execute([$assigned_to]);
    if (!$technicianStmt->fetchColumn()) {
        http_response_code(400);
        echo "Assigned technician was not found.";
        exit;
    }
} else {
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
        $assigned_to, // NULL when unassigned is valid per schema
        $notes
    ]);
    echo "Appointment created.";
} catch (\PDOException $e) {
    http_response_code(500);
    echo "Error creating appointment. Please try again.";
}
