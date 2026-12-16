<?php

require_once __DIR__ . '/../../config/hospital.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {

        http_response_code(403);
        exit('Invalid request.');
    }

    $requestId = filter_var(
        $_POST['request_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    if ($requestId > 0) {

        $stmt = $requestConn->prepare(
            "UPDATE blood_requests
             SET status = 'cancelled'
             WHERE request_id = ?
             AND hospital_id = ?
             AND status = 'pending'"
        );

        $stmt->execute([
            $requestId,
            $hospitalId
        ]);

        $_SESSION['flash'] = $stmt->rowCount() > 0
            ? 'Request cancelled successfully.'
            : 'Request cannot be cancelled.';
    }

    header('Location: requests.php');
    exit;
}

$message = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$stmt = $requestConn->prepare(
    "SELECT r.*,
            d.blood_type_id,
            d.component_type,
            d.quantity_requested,
            d.quantity_approved,
            d.quantity_delivered
     FROM blood_requests r
     JOIN request_details d
     ON r.request_id = d.request_id
     WHERE r.hospital_id = ?
     ORDER BY r.request_id DESC"
);

$stmt->execute([$hospitalId]);

$requests = $stmt->fetchAll();

$banks = $usersConn->query(
    "SELECT bank_id, bank_name FROM blood_banks"
)->fetchAll();

$bankNames = array_column(
    $banks,
    'bank_name',
    'bank_id'
);

$types = $bloodConn->query(
    "SELECT * FROM blood_types"
)->fetchAll();

$typeNames = array_column(
    $types,
    'blood_group',
    'blood_type_id'
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>My Blood Requests</title>

    <link rel="stylesheet"
          href="../../assets/css/admin.css">

</head>

<body>

<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <header class="topbar">
            <h2>My Blood Requests</h2>
        </header>

        <?php if ($message !== ''): ?>

            <div class="message">
                <?= e($message) ?>
            </div>

        <?php endif; ?>

        <section class="panel">

            <div class="page-actions">

                <h2>Request History</h2>

                <a href="create_request.php"
                   class="btn">

                    + New Request

                </a>

            </div>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>Request Code</th>
                            <th>Blood Bank</th>
                            <th>Blood Type</th>
                            <th>Component</th>
                            <th>Requested</th>
                            <th>Approved</th>
                            <th>Delivered</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Rejection Reason</th>
                            <th>Action</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($requests as $r): ?>

                        <tr>

                            <td><?= e($r['request_code']) ?></td>

                            <td>

                                <?= e(
                                    $bankNames[$r['bank_id']]
                                    ?? 'Unknown Bank'
                                ) ?>

                            </td>

                            <td>

                                <?= e(
                                    $typeNames[$r['blood_type_id']]
                                    ?? 'Unknown'
                                ) ?>

                            </td>

                            <td><?= e($r['component_type']) ?></td>

                            <td><?= e($r['quantity_requested']) ?></td>

                            <td><?= e($r['quantity_approved']) ?></td>

                            <td><?= e($r['quantity_delivered']) ?></td>

                            <td>

                                <span class="priority <?= e($r['priority']) ?>">

                                    <?= e($r['priority']) ?>

                                </span>

                            </td>

                            <td>

                                <span class="status <?= e($r['status']) ?>">

                                    <?= e($r['status']) ?>

                                </span>

                            </td>

                            <td>

                                <?= e(
                                    $r['rejection_reason'] ?? '-'
                                ) ?>

                            </td>

                            <td>

                                <?php if ($r['status'] === 'pending'): ?>

                                    <form method="POST">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= e(csrfToken()) ?>">

                                        <input type="hidden"
                                               name="request_id"
                                               value="<?= e($r['request_id']) ?>">

                                        <button class="btn">

                                            Cancel

                                        </button>

                                    </form>

                                <?php else: ?>

                                    No actions

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($requests)): ?>

                        <tr>

                            <td colspan="11">
                                No blood requests found.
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
