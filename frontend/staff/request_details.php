<?php

require_once __DIR__ . '/../../config/staff.php';

$requestConn = $database->connect('requests_db');

$requestId = filter_var(
    $_GET['id'] ?? '',
    FILTER_VALIDATE_INT
);

$stmt = $requestConn->prepare(
    "SELECT *
     FROM blood_requests
     WHERE request_id = ?
     AND bank_id = ?"
);

$stmt->execute([$requestId, $bankId]);

$request = $stmt->fetch();

if (!$request) {
    http_response_code(404);
    exit('Request not found.');
}

$stmt = $requestConn->prepare(
    "SELECT *
     FROM request_details
     WHERE request_id = ?"
);

$stmt->execute([$requestId]);

$details = $stmt->fetchAll();

$types = $bloodConn->query(
    "SELECT * FROM blood_types"
)->fetchAll();

$typeNames = array_column(
    $types,
    'blood_group',
    'blood_type_id'
);

$stmt = $usersConn->prepare(
    "SELECT hospital_name
     FROM hospitals
     WHERE hospital_id = ?"
);

$stmt->execute([$request['hospital_id']]);

$hospitalName = $stmt->fetchColumn();

$message = $_SESSION['request_message'] ?? '';
unset($_SESSION['request_message']);

?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Request Details</title>

    <link rel="stylesheet"
          href="../../assets/css/admin.css">

</head>

<body>

<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <header class="topbar">

            <h2>Blood Request Details</h2>

            <a href="requests.php"
               class="btn btn-gray">
                Back
            </a>

        </header>

        <?php if ($message !== ''): ?>

            <section class="panel">
                <?= e($message) ?>
            </section>

        <?php endif; ?>

        <section class="panel">

            <h2>
                <?= e($request['request_code']) ?>
            </h2>

            <p>
                Hospital:
                <?= e($hospitalName ?: 'Unknown') ?>
            </p>

            <br>

            <p>
                Priority:
                <?= e($request['priority']) ?>
            </p>

            <br>

            <p>
                Status:
                <?= e($request['status']) ?>
            </p>

            <br>

            <p>
                Reason:
                <?= e($request['reason'] ?? '-') ?>
            </p>

        </section>

        <section class="panel">

            <h2>Requested Blood Units</h2>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>Blood Type</th>
                            <th>Component</th>
                            <th>Requested</th>
                            <th>Available</th>
                            <th>Approved</th>
                            <th>Delivered</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($details as $d): ?>

                        <?php

                        $stmt = $bloodConn->prepare(
                            "SELECT COUNT(*)
                             FROM blood_units
                             WHERE bank_id = ?
                             AND blood_type_id = ?
                             AND component_type = ?
                             AND status = 'available'
                             AND expiry_date >= CURRENT_DATE"
                        );

                        $stmt->execute([
                            $bankId,
                            $d['blood_type_id'],
                            $d['component_type']
                        ]);

                        $available = $stmt->fetchColumn();

                        ?>

                        <tr>

                            <td>
                                <?= e(
                                    $typeNames[$d['blood_type_id']]
                                    ?? 'Unknown'
                                ) ?>
                            </td>

                            <td>
                                <?= e($d['component_type']) ?>
                            </td>

                            <td>
                                <?= e($d['quantity_requested']) ?>
                            </td>

                            <td><?= e($available) ?></td>

                            <td>
                                <?= e($d['quantity_approved']) ?>
                            </td>

                            <td>
                                <?= e($d['quantity_delivered']) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <section class="panel">

            <h2>Request Actions</h2>

            <form action="process_request.php"
                  method="POST"
                  class="data-form">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e(csrfToken()) ?>">

                <input type="hidden"
                       name="request_id"
                       value="<?= e($requestId) ?>">

                <?php if ($request['status'] === 'pending'): ?>

                    <button class="btn btn-green"
                            name="action"
                            value="approve">

                        Approve and Reserve

                    </button>

                    <br><br>

                    <label>Rejection Reason</label>

                    <textarea name="reason"
                              maxlength="500"
                              rows="3"></textarea>

                    <br><br>

                    <button class="btn"
                            name="action"
                            value="reject">

                        Reject Request

                    </button>

                <?php elseif (
                    $request['status'] === 'approved'
                ): ?>

                    <button class="btn btn-green"
                            name="action"
                            value="deliver">

                        Complete Demo Delivery

                    </button>

                <?php else: ?>

                    <p>No available actions.</p>

                <?php endif; ?>

            </form>

        </section>

    </main>

</div>

</body>
</html>
