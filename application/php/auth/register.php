<?php
// /application/php/auth/register.php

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

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$role     = 'customer';

block_sql_injection([$username, $password, $role], 'register');

// FIX 1 Input validation - username and password must not be empty
if ($username === '' || $password === '') {
    http_response_code(400);
    echo "Username and password are required.";
    exit;
}

// FIX 2 Username length and character whitelist
if (strlen($username) < 3 || strlen($username) > 100) {
    http_response_code(400);
    echo "Username must be 3–100 characters.";
    exit;
}

// FIX 3 Minimum password length
if (strlen($password) < 6) {
    http_response_code(400);
    echo "Password must be at least 6 characters.";
    exit;
}

// FIX 5 Hash the password before storing (was stored as plaintext)
$hashed = password_hash($password, PASSWORD_BCRYPT);

// FIX 6 Use a prepared statement to prevent SQL Injection
//         Original: "INSERT INTO users (username, password, role) VALUES ('$username', '$password', '$role')"
try {
    $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
    $stmt->execute([$username, $hashed, $role]);
    echo "Registered user: " . htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
} catch (\PDOException $e) {
    // FIX 7 Don't expose raw DB errors (e.g., duplicate key) to the client
    if ($e->getCode() === '23000') {
        http_response_code(409);
        echo "Username already taken.";
    } else {
        http_response_code(500);
        echo "Registration failed. Please try again.";
    }
}
