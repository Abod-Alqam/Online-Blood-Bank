<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';

requireRole('Admin');

$database = new Database();

$usersConn = $database->connect('users_db');
$requestConn = $database->connect('requests_db');

$hospitals = $usersConn->query(
    "SELECT hospital_id, hospital_name
     FROM hospitals"
)->fetchAll();

$banks = $usersConn->query(
    "SELECT bank_id, bank_name
     FROM blood_banks"
)->fetchAll();

$hospitalNames = array_column(
    $hospitals,
    'hospital_name',
    'hospital_id'
);

$bankNames = array_column(
    $banks,
    'bank_name',
    'bank_id'
);

$statuses = [
    'pending',
    'approved',
    'completed',
    'rejected',
    'cancelled',
    'partially_fulfilled'
];

$status = $_GET['status'] ?? '';

$sql = "
    SELECT r.*,

    (
        SELECT COALESCE(SUM(quantity_requested), 0)
        FROM request_details
        WHERE request_id = r.request_id
    ) AS total_requested,

    (
        SELECT COALESCE(SUM(quantity_delivered), 0)
        FROM request_details
        WHERE request_id = r.request_id
    ) AS total_delivered

    FROM blood_requests r

    WHERE 1 = 1
";

$params = [];

if (in_array($status, $statuses, true)) {

    $sql .= " AND r.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY r.request_id DESC";

$stmt = $requestConn->prepare($sql);
$stmt->execute($params);

$requests = $stmt->fetchAll();

$pageTitle = 'Blood Requests';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Blood Requests</title>

    <link rel="stylesheet"
          href="../../assets/css/admin.css">

</head>

<body>

<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <?php include __DIR__ . '/includes/header.php'; ?>

        <section class="panel">

            <h2>All Hospital Requests</h2>

            <form method="GET" class="search-form">

                <select name="status">

                    <option value="">All Statuses</option>

                    <?php foreach ($statuses as $item): ?>

                        <option value="<?= e($item) ?>"
                            <?= $status === $item
                                ? 'selected' : '' ?>>

                            <?= e(ucfirst($item)) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <button class="btn">Filter</button>

                <a href="requests.php"
                   class="btn btn-gray">
                    Reset
                </a>

            </form>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>Request Code</th>
                            <th>Hospital</th>
                            <th>Blood Bank</th>
                            <th>Requested</th>
                            <th>Delivered</th>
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
                                <?= e(
                                    $hospitalNames[$r['hospital_id']]
                                    ?? 'Unknown Hospital'
                                ) ?>
                            </td>

                            <td>
                                <?= e(
                                    $bankNames[$r['bank_id']]
                                    ?? 'Unknown Bank'
                                ) ?>
                            </td>

                            <td><?= e($r['total_requested']) ?></td>

                            <td><?= e($r['total_delivered']) ?></td>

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

                    <?php if (!$requests): ?>

                        <tr>
                            <td colspan="8">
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
