<?php
// /application/php/auth/login.php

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

// FIX 2: Removed the dead unreachable block that referenced $login_successful
//         (it was above require_once and never set, causing a logical dead-code error)

require_once __DIR__ . '/../config/db_connection.php';
require_once __DIR__ . '/../config/input_security.php';

// FIX 3 Use null-coalescing operator (cleaner, PHP 7+)
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

block_sql_injection([$username, $password], 'login');

// FIX 4: Basic input presence check
if ($username === '' || $password === '') {
    http_response_code(400);
    echo "Please provide both username and password.";
    exit;
}


//         Original: "SELECT * FROM users WHERE username = '$username' AND password = '$password'"
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

if ($user) {
    $storedPassword = $user['password'];
    $passwordValid = str_starts_with($storedPassword, '$2y$')
        ? password_verify($password, $storedPassword)
        : hash_equals($storedPassword, $password);

    if (!$passwordValid) {
        $user = false;
    } elseif (!str_starts_with($storedPassword, '$2y$')) {
        $migration = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $migration->execute([password_hash($password, PASSWORD_BCRYPT), (int) $user['id']]);
    }
}

if ($user) {
    // FIX 7 Regenerate session ID on login to prevent session fixation attacks
    session_regenerate_id(true);

    $_SESSION['user_id']  = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role']     = $user['role'];

    echo "Login successful. Hello, " . htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8');
} else {
    http_response_code(401);
    echo "Invalid credentials.";
}
