<?php

require_once __DIR__ . '/../../config/hospital.php';

$statuses = [
    'Total Requests' => null,
    'Pending Requests' => 'pending',
    'Approved Requests' => 'approved',
    'Completed Requests' => 'completed',
    'Rejected Requests' => 'rejected',
    'Cancelled Requests' => 'cancelled'
];

$stats = [];

foreach ($statuses as $label => $status) {

    $sql = "SELECT COUNT(*)
            FROM blood_requests
            WHERE hospital_id = ?";

    $params = [$hospitalId];

    if ($status !== null) {

        $sql .= " AND status = ?";

        $params[] = $status;
    }

    $stmt = $requestConn->prepare($sql);

    $stmt->execute($params);

    $stats[$label] = $stmt->fetchColumn();
}

$stmt = $requestConn->prepare(
    "SELECT *
     FROM blood_requests
     WHERE hospital_id = ?
     ORDER BY request_id DESC
     LIMIT 5"
);

$stmt->execute([$hospitalId]);

$requests = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Hospital Dashboard</title>

    <link rel="stylesheet"
          href="../../assets/css/admin.css">

</head>

<body>

<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <header class="topbar">

            <div>

                <h2>Hospital Dashboard</h2>

                <p><?= e($hospital['hospital_name']) ?></p>

            </div>

            <strong><?= e($_SESSION['full_name']) ?></strong>

        </header>

        <section class="welcome-banner">

            <h1>
                Welcome to <?= e($hospital['hospital_name']) ?>
            </h1>

            <p>
                Search blood inventory and manage requests.
            </p>

        </section>

        <div class="stats-grid">

            <?php foreach ($stats as $label => $value): ?>

                <div class="stat-card">

                    <h3><?= e($label) ?></h3>

                    <h1><?= e($value) ?></h1>

                </div>

            <?php endforeach; ?>

        </div>

        <section class="panel">

            <h2>Quick Actions</h2>

            <div class="quick-actions">

                <a href="blood_search.php"
                   class="btn">

                    Search Blood

                </a>

                <a href="create_request.php"
                   class="btn">

                    + New Request

                </a>

                <a href="requests.php"
                   class="btn btn-gray">

                    My Requests

                </a>

            </div>

        </section>

        <section class="panel">

            <h2>Recent Blood Requests</h2>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>Request Code</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($requests as $r): ?>

                        <tr>

                            <td><?= e($r['request_code']) ?></td>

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

                            <td><?= e($r['created_at']) ?></td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($requests)): ?>

                        <tr>
                            <td colspan="4">
                                No requests found.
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
