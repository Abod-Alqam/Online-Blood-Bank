<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

if (isLoggedIn()) {
    redirectDashboard($_SESSION['role']);
}

$error = '';

$bloodTypes = [
    'A+', 'A-', 'B+', 'B-',
    'AB+', 'AB-', 'O+', 'O-'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $bloodType = $_POST['blood_type'] ?? '';
    $birthDate = $_POST['date_of_birth'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $city = trim($_POST['city'] ?? '');

    $date = DateTime::createFromFormat(
        '!Y-m-d', $birthDate
    );

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {

        $error = "Invalid request.";

    } elseif (
        $fullName === '' ||
        $phone === '' ||
        $city === ''
    ) {

        $error = "Please complete all required fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Invalid email address.";

    } elseif (
        mb_strlen($fullName) > 100 ||
        strlen($email) > 150 ||
        strlen($phone) > 20 ||
        mb_strlen($city) > 100
    ) {

        $error = "One or more fields are too long.";

    } elseif (
        strlen($password) < 8 ||
        strlen($password) > 72
    ) {

        $error = "Password must contain 8 to 72 bytes.";

    } elseif ($password !== $confirm) {

        $error = "Passwords do not match.";

    } elseif (!in_array($bloodType, $bloodTypes, true)) {

        $error = "Invalid blood type.";

    } elseif (!in_array($gender, ['Male', 'Female'], true)) {

        $error = "Invalid gender.";

    } elseif (
        !$date ||
        $date->format('Y-m-d') !== $birthDate ||
        $date >= new DateTime('today')
    ) {

        $error = "Invalid date of birth.";

    } else {

        $conn = null;

        try {

            $database = new Database();
            $conn = $database->connect('users_db');

            $stmt = $conn->prepare(
                "SELECT user_id FROM users
                 WHERE email = ?"
            );

            $stmt->execute([$email]);

            if ($stmt->fetch()) {

                $error = "Email already registered.";

            } else {

                $conn->beginTransaction();

                $stmt = $conn->prepare(
                    "SELECT role_id FROM roles
                     WHERE role_name = ?"
                );

                $stmt->execute(['Donor']);
                $roleId = $stmt->fetchColumn();

                if (!$roleId) {
                    throw new RuntimeException(
                        "Donor role not found."
                    );
                }

                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $stmt = $conn->prepare(
                    "INSERT INTO users
                    (
                        role_id,
                        full_name,
                        email,
                        password_hash,
                        phone,
                        status
                    )
                    VALUES (?, ?, ?, ?, ?, 'active')"
                );

                $stmt->execute([
                    $roleId,
                    $fullName,
                    $email,
                    $passwordHash,
                    $phone
                ]);

                $userId = $conn->lastInsertId();

                $stmt = $conn->prepare(
                    "INSERT INTO donors
                    (
                        user_id,
                        blood_type,
                        date_of_birth,
                        gender,
                        city
                    )
                    VALUES (?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    $userId,
                    $bloodType,
                    $birthDate,
                    $gender,
                    $city
                ]);

                $conn->commit();

                header("Location: login.php?registered=1");
                exit;
            }

        } catch (Throwable $ex) {

            if ($conn && $conn->inTransaction()) {
                $conn->rollBack();
            }

            error_log($ex->getMessage());

            $error = "Registration failed. Please try again.";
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
    <title>Register | Blood Bank</title>
    <link rel="stylesheet"
          href="../assets/css/auth.css">
</head>

<body>

<div class="auth-container">

    <div class="auth-card">

        <h1>Create Account</h1>
        <p class="subtitle">Become a Blood Donor</p>

        <?php if ($error !== ''): ?>
            <div class="error">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e(csrfToken()) ?>">

            <label>Full Name</label>
            <input type="text"
                   name="full_name"
                   maxlength="100"
                   required>

            <label>Email Address</label>
            <input type="email"
                   name="email"
                   maxlength="150"
                   required>

            <label>Phone Number</label>
            <input type="tel"
                   name="phone"
                   maxlength="20"
                   required>

            <label>Blood Type</label>

            <select name="blood_type" required>

                <option value="">Select Blood Type</option>

                <?php foreach ($bloodTypes as $type): ?>
                    <option value="<?= e($type) ?>">
                        <?= e($type) ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <label>Date of Birth</label>

            <input type="date"
                   name="date_of_birth"
                   required>

            <label>Gender</label>

            <select name="gender" required>
                <option value="">Select Gender</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
            </select>

            <label>City</label>

            <input type="text"
                   name="city"
                   maxlength="100"
                   required>

            <label>Password</label>

            <input type="password"
                   name="password"
                   minlength="8"
                   autocomplete="new-password"
                   required>

            <label>Confirm Password</label>

            <input type="password"
                   name="confirm_password"
                   autocomplete="new-password"
                   required>

            <button type="submit">
                Create Account
            </button>

        </form>

        <p class="bottom-text">
            Already have an account?
            <a href="login.php">Login</a>
        </p>

        <p class="bottom-text">
            <a href="index.php">Back to Home</a>
        </p>

    </div>

</div>

</body>
</html>
