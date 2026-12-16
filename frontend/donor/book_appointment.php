<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/notifications.php';
require_once __DIR__ . '/../../config/api_request.php';

requireRole('Donor');

date_default_timezone_set('Asia/Amman');

$database = new Database();

$usersConn = $database->connect('users_db');

$stmt = $usersConn->prepare(
    "SELECT donor_id
     FROM donors
     WHERE user_id = ?"
);

$stmt->execute([$_SESSION['user_id']]);

$donorId = $stmt->fetchColumn();

if (!$donorId) {
    exit('Donor profile not found.');
}

$banks = $usersConn->query(
    "SELECT bank_id, bank_name, city
     FROM blood_banks
     WHERE status = 'active'
     ORDER BY bank_name"
)->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $bankId = filter_var(
        $_POST['bank_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $date = $_POST['appointment_date'] ?? '';
    $time = $_POST['appointment_time'] ?? '';

    $appointment = false;

    if (is_string($date) && is_string($time)) {

        $appointment = DateTime::createFromFormat(
            '!Y-m-d H:i',
            $date . ' ' . $time
        );
    }

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {

        $error = 'Invalid request.';

    } elseif (!$bankId || $bankId <= 0) {

        $error = 'Select a valid blood bank.';

    } elseif (
        !$appointment ||
        $appointment->format('Y-m-d H:i') !==
        $date . ' ' . $time ||
        $appointment <= new DateTime()
    ) {

        $error = 'Select a valid future date and time.';

    } else {

        try {

            // Send POST request to Blood Service

            $result = apiRequest(
                'POST',
                '/blood/appointments',
                [
                    'actor_id' =>
                        (int)$_SESSION['user_id'],

                    'bank_id' => (int)$bankId,

                    'appointment_date' => $date,

                    'appointment_time' => $time,

                    'notes' => ''
                ]
            );

            if ($result['success'] ?? false) {

                $appointmentId =
                    $result['data']['appointment_id']
                    ?? null;

                // Notify blood bank staff

                try {

                    $stmt = $usersConn->prepare(
                        "SELECT user_id
                         FROM blood_banks
                         WHERE bank_id = ?"
                    );

                    $stmt->execute([$bankId]);

                    $staffUserId = $stmt->fetchColumn();

                    if ($staffUserId && $appointmentId) {

                        sendNotification(
                            $staffUserId,
                            'New Donation Appointment',
                            'A new appointment has been booked for '
                            . $date . ' at ' . $time,
                            'appointment',
                            $appointmentId
                        );
                    }

                } catch (Throwable $ex) {

                    error_log(
                        'Notification Error: '
                        . $ex->getMessage()
                    );
                }

                $_SESSION['appointment_success'] =
                    'Appointment booked successfully.';

                header('Location: appointments.php');
                exit;

            } else {

                $error = $result['message']
                    ?? 'Unable to book appointment.';
            }

        } catch (Throwable $ex) {

            error_log(
                'Appointment API Error: '
                . $ex->getMessage()
            );

            $error = 'Unable to connect to Blood Service.';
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

    <title>Book Appointment</title>

    <link rel="stylesheet"
          href="../../assets/css/auth.css">

</head>

<body>

    <div class="auth-container">

        <div class="auth-card">

            <h1>Book Appointment</h1>

            <p class="subtitle">
                Schedule your blood donation
            </p>

            <?php if ($error !== ''): ?>

                <div class="error">

                    <?= e($error) ?>

                </div>

            <?php endif; ?>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(csrfToken()) ?>"
                >

                <label>Blood Bank</label>

                <select name="bank_id" required>

                    <option value="">
                        Select Blood Bank
                    </option>

                    <?php foreach ($banks as $bank): ?>

                        <option
                            value="<?= e($bank['bank_id']) ?>"

                            <?= (string)($_POST['bank_id'] ?? '')
                                === (string)$bank['bank_id']
                                ? 'selected' : '' ?>
                        >

                            <?= e($bank['bank_name']) ?>
                            -
                            <?= e($bank['city']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <label>Appointment Date</label>

                <input
                    type="date"
                    name="appointment_date"
                    min="<?= date('Y-m-d') ?>"
                    value="<?= e($_POST['appointment_date'] ?? '') ?>"
                    required
                >

                <label>Appointment Time</label>

                <input
                    type="time"
                    name="appointment_time"
                    value="<?= e($_POST['appointment_time'] ?? '') ?>"
                    required
                >

                <button type="submit">

                    Book Appointment

                </button>

            </form>

            <p class="bottom-text">

                <a href="appointments.php">

                    My Appointments

                </a>

            </p>

            <p class="bottom-text">

                <a href="dashboard.php">

                    Back to Dashboard

                </a>

            </p>

        </div>

    </div>

</body>

</html>
