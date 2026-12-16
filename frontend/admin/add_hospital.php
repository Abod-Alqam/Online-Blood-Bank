<?php

require_once __DIR__ . '/../../config/auth.php';

requireRole('Admin');

$database = new Database();
$conn = $database->connect('users_db');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['hospital_name'] ?? '');
    $representative = trim($_POST['full_name'] ?? '');
    $license = trim($_POST['license_number'] ?? '');
    $type = $_POST['hospital_type'] ?? '';
    $city = trim($_POST['city'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $emergency = trim($_POST['emergency_phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {

        $error = 'Invalid request.';

    } elseif (
        $name === '' ||
        $representative === '' ||
        $license === '' ||
        $city === '' ||
        $address === '' ||
        $phone === ''
    ) {

        $error = 'Please complete all required fields.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = 'Invalid email address.';

    } elseif (
        strlen($password) < 8 ||
        strlen($password) > 72
    ) {

        $error = 'Password must contain 8 to 72 bytes.';

    } elseif (!in_array(
        $type,
        ['Public', 'Private', 'Military', 'University'],
        true
    )) {

        $error = 'Invalid hospital type.';

    } else {

        try {

            $conn->beginTransaction();

            $stmt = $conn->prepare(
                "SELECT role_id FROM roles
                 WHERE role_name = 'Hospital'"
            );

            $stmt->execute();
            $roleId = $stmt->fetchColumn();

            if (!$roleId) {
                throw new RuntimeException('Role not found.');
            }

            $stmt = $conn->prepare(
                "INSERT INTO users
                (role_id, full_name, email,
                 password_hash, phone, status)
                VALUES (?, ?, ?, ?, ?, 'active')"
            );

            $stmt->execute([
                $roleId,
                $representative,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                $phone
            ]);

            $userId = $conn->lastInsertId();

            $stmt = $conn->prepare(
                "INSERT INTO hospitals
                (user_id, hospital_name, license_number,
                 hospital_type, city, address, phone,
                 emergency_phone, email, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')"
            );

            $stmt->execute([
                $userId,
                $name,
                $license,
                $type,
                $city,
                $address,
                $phone,
                $emergency,
                $email
            ]);

            $conn->commit();

            header('Location: hospitals.php');
            exit;

        } catch (Throwable $ex) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            error_log($ex->getMessage());

            $error = 'Unable to add hospital. Check email and license number.';
        }
    }
}

$pageTitle = 'Add Hospital';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Add Hospital</title>

    <link rel="stylesheet"
          href="../../assets/css/admin.css">
</head>

<body>

<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <?php include __DIR__ . '/includes/header.php'; ?>

        <section class="panel">

            <h2>Register New Hospital</h2>

            <?php if ($error !== ''): ?>

                <div class="error-message">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>

            <form method="POST" class="data-form">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e(csrfToken()) ?>">

                <h3>Hospital Information</h3>

                <div class="form-grid">

                    <div>
                        <label>Hospital Name</label>
                        <input name="hospital_name"
                               maxlength="150" required>
                    </div>

                    <div>
                        <label>License Number</label>
                        <input name="license_number"
                               maxlength="50" required>
                    </div>

                    <div>
                        <label>Hospital Type</label>

                        <select name="hospital_type" required>
                            <option value="">Select Type</option>
                            <option>Public</option>
                            <option>Private</option>
                            <option>Military</option>
                            <option>University</option>
                        </select>
                    </div>

                    <div>
                        <label>City</label>
                        <input name="city"
                               maxlength="100" required>
                    </div>

                    <div>
                        <label>Address</label>
                        <input name="address"
                               maxlength="255" required>
                    </div>

                    <div>
                        <label>Phone Number</label>
                        <input type="tel" name="phone"
                               maxlength="20" required>
                    </div>

                    <div>
                        <label>Emergency Phone</label>
                        <input type="tel"
                               name="emergency_phone"
                               maxlength="20">
                    </div>

                </div>

                <h3>Account Information</h3>

                <div class="form-grid">

                    <div>
                        <label>Representative Name</label>
                        <input name="full_name"
                               maxlength="100" required>
                    </div>

                    <div>
                        <label>Email Address</label>
                        <input type="email" name="email"
                               maxlength="150" required>
                    </div>

                    <div>
                        <label>Password</label>
                        <input type="password"
                               name="password"
                               autocomplete="new-password"
                               minlength="8" required>
                    </div>

                </div>

                <button class="btn" type="submit">
                    Save Hospital
                </button>

                <a href="hospitals.php"
                   class="btn btn-gray">
                    Cancel
                </a>

            </form>

        </section>

    </main>

</div>

</body>
</html>
