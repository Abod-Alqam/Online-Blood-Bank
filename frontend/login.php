<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

if (isLoggedIn()) {
    redirectDashboard($_SESSION['role']);
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {

        $error = "Invalid request.";

    } else {

        try {

            $database = new Database();
            $conn = $database->connect('users_db');

            $stmt = $conn->prepare(
                "SELECT
                    users.user_id,
                    users.full_name,
                    users.email,
                    users.password_hash,
                    users.status,
                    roles.role_name
                 FROM users
                 INNER JOIN roles
                    ON users.role_id = roles.role_id
                 WHERE users.email = ?
                 LIMIT 1"
            );

            $stmt->execute([$email]);

            $user = $stmt->fetch();

            if (
                $user &&
                password_verify(
                    $password,
                    $user['password_hash']
                )
            ) {

                if ($user['status'] !== 'active') {

                    $error = "Your account is not active.";

                } else {

                    session_regenerate_id(true);

                    $_SESSION = [
                        'user_id' => $user['user_id'],
                        'full_name' => $user['full_name'],
                        'email' => $user['email'],
                        'role' => $user['role_name']
                    ];

                    redirectDashboard(
                        $user['role_name']
                    );
                }

            } else {

                $error = "Invalid email or password.";
            }

        } catch (Throwable $ex) {

            error_log($ex->getMessage());

            $error = "Login failed. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Login | Blood Bank</title>

    <link rel="stylesheet"
          href="../assets/css/auth.css">
</head>

<body>

<div class="auth-container">

    <div class="auth-card">

        <h1>Welcome Back</h1>

        <p class="subtitle">
            Online Blood Bank System
        </p>

        <?php if (isset($_GET['registered'])): ?>

            <div class="success">
                Account created successfully.
                Please login.
            </div>

        <?php endif; ?>

        <?php if ($error !== ''): ?>

            <div class="error">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e(csrfToken()) ?>">

            <label>Email Address</label>

            <input type="email"
                   name="email"
                   placeholder="Enter your email"
                   autocomplete="email"
                   required>

            <label>Password</label>

            <input type="password"
                   name="password"
                   placeholder="Enter your password"
                   autocomplete="current-password"
                   required>

            <button type="submit">
                Login
            </button>

        </form>

        <p class="bottom-text">
            Don't have an account?
            <a href="register.php">Register</a>
        </p>

        <p class="bottom-text">
            <a href="index.php">Back to Home</a>
        </p>

    </div>

</div>

</body>
</html>
