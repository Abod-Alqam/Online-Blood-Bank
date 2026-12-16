<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/api_request.php';

requireRole('Donor');

$database = new Database();

$usersConn = $database->connect('users_db');

$error = '';
$success = '';

// Cancel appointment using PUT API

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {

        http_response_code(403);
        exit('Invalid request.');
    }

    $appointmentId = filter_var(
        $_POST['appointment_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    if ($appointmentId > 0) {

        try {

            $result = apiRequest(
                'PUT',
                '/blood/appointments/cancel',
                [
                    'actor_id' =>
                        (int)$_SESSION['user_id'],

                    'appointment_id' =>
                        (int)$appointmentId
                ]
            );

            if ($result['success'] ?? false) {

                $_SESSION['appointment_success'] =
                    'Appointment cancelled successfully.';

            } else {

                $_SESSION['appointment_error'] =
                    $result['message']
                    ?? 'Unable to cancel appointment.';
            }

        } catch (Throwable $ex) {

            error_log($ex->getMessage());

            $_SESSION['appointment_error'] =
                'Unable to connect to Blood Service.';
        }

    } else {

        $_SESSION['appointment_error'] =
            'Invalid appointment ID.';
    }

    header('Location: appointments.php');
    exit;
}

// Success message

if (!empty($_SESSION['appointment_success'])) {

    $success = $_SESSION['appointment_success'];

    unset($_SESSION['appointment_success']);
}

// Error message

if (!empty($_SESSION['appointment_error'])) {

    $error = $_SESSION['appointment_error'];

    unset($_SESSION['appointment_error']);
}

// Load appointments using GET API

$appointments = [];
$loadFailed = false;

try {

    $result = apiRequest(
        'GET',
        '/blood/appointments',
        [
            'actor_id' =>
                (int)$_SESSION['user_id']
        ]
    );

    if ($result['success'] ?? false) {

        $appointments = $result['data'] ?? [];

    } else {

        $loadFailed = true;

        $error = $result['message']
            ?? 'Unable to load appointments.';
    }

} catch (Throwable $ex) {

    error_log($ex->getMessage());

    $loadFailed = true;

    $error = 'Blood Service is unavailable.';
}

// Load blood bank names

$banks = $usersConn->query(
    "SELECT bank_id, bank_name
     FROM blood_banks"
)->fetchAll();

$bankNames = array_column(
    $banks,
    'bank_name',
    'bank_id'
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>My Appointments</title>

    <link rel="stylesheet"
          href="../../assets/css/admin.css">

</head>

<body>

<main style="padding:30px">

    <header class="topbar">

        <h2>My Appointments</h2>

        <a href="dashboard.php"
           class="btn btn-gray">

            Dashboard

        </a>

    </header>

    <section class="panel">

        <?php if ($success !== ''): ?>

            <div style="
                background:#dcfce7;
                color:#166534;
                padding:15px;
                margin-bottom:20px;
                border-radius:8px;
            ">

                <?= e($success) ?>

            </div>

        <?php endif; ?>

        <?php if ($error !== ''): ?>

            <div style="
                background:#fee2e2;
                color:#991b1b;
                padding:15px;
                margin-bottom:20px;
                border-radius:8px;
            ">

                <?= e($error) ?>

            </div>

        <?php endif; ?>

        <div class="page-actions">

            <h2>Donation Appointments</h2>

            <a href="book_appointment.php"
               class="btn">

                + Book Appointment

            </a>

        </div>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>Blood Bank</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>

                </thead>

                <tbody>

                <?php foreach ($appointments as $a): ?>

                    <tr>

                        <td>

                            <?= e(
                                $bankNames[$a['bank_id']]
                                ?? 'Unknown Blood Bank'
                            ) ?>

                        </td>

                        <td>

                            <?= e($a['appointment_date']) ?>

                        </td>

                        <td>

                            <?= e($a['appointment_time']) ?>

                        </td>

                        <td>

                            <span class="status <?= e($a['status']) ?>">

                                <?= e($a['status']) ?>

                            </span>

                        </td>

                        <td>

                            <?php if (in_array(
                                $a['status'],
                                ['pending', 'confirmed'],
                                true
                            )): ?>

                                <form method="POST">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= e(csrfToken()) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="appointment_id"
                                        value="<?= e($a['appointment_id']) ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="btn"
                                        onclick="return confirm('Are you sure you want to cancel this appointment?')"
                                    >

                                        Cancel

                                    </button>

                                </form>

                            <?php else: ?>

                                No actions

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if ($loadFailed): ?>

                    <tr>

                        <td colspan="5">

                            Unable to load appointments.

                        </td>

                    </tr>

                <?php elseif (empty($appointments)): ?>

                    <tr>

                        <td colspan="5">

                            No appointments found.

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

</body>

</html>
