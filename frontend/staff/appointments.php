<?php
require_once __DIR__ .
    '/../../config/notifications.php';
require_once __DIR__ . '/../../config/staff.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {

        http_response_code(403);
        exit('Invalid request.');
    }

    $appointmentId = filter_var(
        $_POST['appointment_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $status = $_POST['status'] ?? '';

    if ($appointmentId > 0 && in_array(
        $status,
        ['confirmed', 'cancelled'],
        true
    )) {

        $stmt = $bloodConn->prepare(
            "UPDATE appointments
             SET status = ?
             WHERE appointment_id = ?
             AND bank_id = ?
             AND (
                 status = 'pending'
                 OR (
                     status = 'confirmed'
                     AND ? = 'cancelled'
                 )
             )"
        );

        $stmt->execute([
            $status,
            $appointmentId,
            $bankId,
            $status
        ]);
        if ($stmt->rowCount() > 0) {

    try {

        $stmt = $bloodConn->prepare(
            "SELECT donor_id
             FROM appointments
             WHERE appointment_id = ?
             AND bank_id = ?"
        );

        $stmt->execute([
            $appointmentId,
            $bankId
        ]);

        $donorId = $stmt->fetchColumn();

        $stmt = $usersConn->prepare(
            "SELECT user_id
             FROM donors
             WHERE donor_id = ?"
        );

        $stmt->execute([$donorId]);

        $donorUserId = $stmt->fetchColumn();

        if ($donorUserId) {

            sendNotification(
                $donorUserId,
                'Appointment ' . ucfirst($status),
                'Your donation appointment has been '
                    . $status . '.',
                'appointment',
                $appointmentId
            );
        }

    } catch (Throwable $ex) {

        error_log($ex->getMessage());
    }
}
    }

    header('Location: appointments.php');
    exit;
}

$stmt = $bloodConn->prepare(
    "SELECT *
     FROM appointments
     WHERE bank_id = ?
     ORDER BY appointment_date,
              appointment_time"
);

$stmt->execute([$bankId]);

$appointments = $stmt->fetchAll();

$donorNames = [];

$donors = $usersConn->query(
    "SELECT d.donor_id, u.full_name
     FROM donors d
     JOIN users u
     ON d.user_id = u.user_id"
)->fetchAll();

foreach ($donors as $donor) {

    $donorNames[$donor['donor_id']] =
        $donor['full_name'];
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Appointments</title>

    <link rel="stylesheet"
          href="../../assets/css/admin.css">

</head>

<body>

<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <header class="topbar">

            <h2>Donation Appointments</h2>

        </header>

        <section class="panel">

            <h2>All Appointments</h2>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Donor</th>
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
                                <?= e($a['appointment_id']) ?>
                            </td>

                            <td>

                                <?= e(
                                    $donorNames[$a['donor_id']]
                                    ?? 'Unknown Donor'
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

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= e(csrfToken()) ?>">

                                        <input type="hidden"
                                               name="appointment_id"
                                               value="<?= e($a['appointment_id']) ?>">

                                        <?php if (
                                            $a['status'] === 'pending'
                                        ): ?>

                                            <button class="btn btn-green"
                                                    name="status"
                                                    value="confirmed">

                                                Confirm

                                            </button>

                                        <?php endif; ?>

                                        <button class="btn"
                                                name="status"
                                                value="cancelled">

                                            Cancel

                                        </button>

                                    </form>

                                <?php else: ?>

                                    No actions

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($appointments)): ?>

                        <tr>
                            <td colspan="6">
                                No appointments found.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

</body>

</html>
