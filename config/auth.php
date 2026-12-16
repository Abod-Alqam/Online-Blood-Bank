<?php

require_once __DIR__ . '/database.php';

if (session_status() === PHP_SESSION_NONE) {

    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS'])
                    && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax'
    ]);

    session_start();
}

define('BASE_URL', '/online_blood_bank/frontend/');

function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

function requireLogin()
{
    if (!isLoggedIn()) {
        header("Location: " . BASE_URL . "login.php");
        exit;
    }
}


function requireRole($role)
{
    requireLogin();

    $database = new Database();
    $conn = $database->connect('users_db');

    $stmt = $conn->prepare(
        "SELECT users.status, roles.role_name
         FROM users
         INNER JOIN roles
            ON users.role_id = roles.role_id
         WHERE users.user_id = ?"
    );

    $stmt->execute([$_SESSION['user_id']]);

    $user = $stmt->fetch();

    if (
        !$user ||
        $user['status'] !== 'active'
    ) {
        $_SESSION = [];
        session_destroy();

        header(
            "Location: " . BASE_URL . "login.php"
        );

        exit;
    }

    if ($user['role_name'] !== $role) {
        http_response_code(403);
        exit("Access Denied");
    }

    $_SESSION['role'] = $user['role_name'];
}


function redirectDashboard($role)
{
    $dashboards = [
        'Admin' => 'admin/dashboard.php',
        'Donor' => 'donor/dashboard.php',
        'Hospital' => 'hospital/dashboard.php',
        'Staff' => 'staff/dashboard.php'
    ];

    if (!isset($dashboards[$role])) {
        http_response_code(403);
        exit("Invalid Role");
    }

    header("Location: " . BASE_URL . $dashboards[$role]);
    exit;
}

function csrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] =
            bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verifyCsrf($token)
{
    return is_string($token)
        && hash_equals(csrfToken(), $token);
}

function e($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}
