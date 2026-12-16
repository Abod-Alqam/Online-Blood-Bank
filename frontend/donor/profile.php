<?php

require_once __DIR__ . '/../../config/donor.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $address = trim($_POST['address'] ?? '');

    $available = isset($_POST['is_available'])
        ? 1 : 0;

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {

        $error = 'Invalid request.';

    } elseif (
        $name === '' ||
        $phone === '' ||
        $city === '' ||
        mb_strlen($name) > 100 ||
        mb_strlen($phone) > 20 ||
        mb_strlen($city) > 100 ||
        mb_strlen($address) > 255
    ) {

        $error = 'Please enter valid information.';

    } else {

        try {

            $usersConn->beginTransaction();

            $stmt = $usersConn->prepare(
                "UPDATE users
                 SET full_name = ?, phone = ?
                 WHERE user_id = ?"
            );

            $stmt->execute([
                $name,
                $phone,
                $_SESSION['user_id']
            ]);

            $stmt = $usersConn->prepare(
                "UPDATE donors
                 SET city = ?,
                     address = ?,
                     is_available = ?
                 WHERE donor_id = ?
                 AND user_id = ?"
            );

            $stmt->execute([
                $city,
                $address,
                $available,
                $donorId,
                $_SESSION['user_id']
            ]);

            $usersConn->commit();

            $_SESSION['full_name'] = $name;
            $_SESSION['flash'] = 'Profile updated successfully.';

            header('Location: profile.php');
            exit;

        } catch (Throwable $ex) {

            if ($usersConn->inTransaction()) {
                $usersConn->rollBack();
            }

            error_log($ex->getMessage());

            $error = 'Unable to update profile.';
        }
    }
}

$message = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>My Profile</title>

    <link rel="stylesheet"
          href="../../assets/css/admin.css">

</head>

<body>

<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <header class="topbar">
            <h2>My Profile</h2>
        </header>

        <section class="panel">

            <h2>Personal Information</h2>

            <?php if ($message !== ''): ?>

                <div class="message">
                    <?= e($message) ?>
                </div>

            <?php endif; ?>

            <?php if ($error !== ''): ?>

                <div class="error-message">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>

            <form method="POST" class="data-form">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e(csrfToken()) ?>">

                <div class="form-grid">

                    <div>

                        <label>Full Name</label>

                        <input name="full_name"
                               maxlength="100"
                               value="<?= e($donor['full_name']) ?>"
                               required>

                    </div>

                    <div>

                        <label>Email Address</label>

                        <input value="<?= e($donor['email']) ?>"
                               readonly>

                    </div>

                    <div>

                        <label>Phone Number</label>

                        <input name="phone"
                               maxlength="20"
                               value="<?= e($donor['phone']) ?>"
                               required>

                    </div>

                    <div>

                        <label>Blood Type</label>

                        <input value="<?= e($donor['blood_type']) ?>"
                               readonly>

                    </div>

                    <div>

                        <label>City</label>

                        <input name="city"
                               maxlength="100"
                               value="<?= e($donor['city']) ?>"
                               required>

                    </div>

                    <div>

                        <label>Address</label>

                        <input name="address"
                               maxlength="255"
                               value="<?= e($donor['address']) ?>">

                    </div>

                </div>

                <label style="display:flex;gap:10px">

                    <input type="checkbox"
                           name="is_available"
                           style="width:auto"
                           <?= $donor['is_available']
                               ? 'checked' : '' ?>>

                    I am willing to donate blood.

                </label>

                <br>

                <button class="btn">

                    Save Changes

                </button>

            </form>

        </section>

    </main>

</div>

</body>
</html>
