<?php
// /application/php/auth/login.php

require_once __DIR__ . '/../config/session.php';
start_app_session();
require_csrf_token();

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

// Verify password strictly with password_verify() against the stored bcrypt hash.
if ($user && password_verify($password, $user['password'])) {
    // FIX 7 Regenerate session ID on login to prevent session fixation attacks
    session_regenerate_id(true);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    $_SESSION['user_id']  = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role']     = $user['role'];

    $redirects = [
        'admin'      => '../../views/dashboard/admin.php',
        'customer'   => '../../views/services/view.html',
        'technician' => '../../views/dashboard/technician.php',
    ];

    if (!isset($redirects[$user['role']])) {
        $_SESSION = [];
        session_destroy();
        http_response_code(403);
        echo "Invalid account role.";
        exit;
    }

    header('X-Role-Redirect: ' . $redirects[$user['role']]);

    echo "Login successful. Hello, " . htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8');
} else {
    http_response_code(401);
    echo "Invalid credentials.";
}
