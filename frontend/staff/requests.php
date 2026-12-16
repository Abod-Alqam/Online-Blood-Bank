<?php

require_once __DIR__ . '/../../config/staff.php';

$requestConn = $database->connect('requests_db');

$status = $_GET['status'] ?? '';

$sql = "
    SELECT *
    FROM blood_requests
    WHERE bank_id = ?
";

$params = [$bankId];

$statuses = [
    'pending',
    'approved',
    'completed',
    'rejected',
    'cancelled',
    'partially_fulfilled'
];

if (in_array($status, $statuses, true)) {

    $sql .= " AND status = ?";

    $params[] = $status;
}

$sql .= "
    ORDER BY
        CASE priority
            WHEN 'emergency' THEN 1
            WHEN 'urgent' THEN 2
            ELSE 3
        END,
        request_id DESC
";

$stmt = $requestConn->prepare($sql);
$stmt->execute($params);

$requests = $stmt->fetchAll();

$hospitals = $usersConn->query(
    "SELECT hospital_id, hospital_name
     FROM hospitals"
)->fetchAll();

$hospitalNames = array_column(
    $hospitals,
    'hospital_name',
    'hospital_id'
);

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

        <header class="topbar">
            <h2>Incoming Blood Requests</h2>
        </header>

        <section class="panel">

            <h2>Hospital Requests</h2>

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

                <a class="btn btn-gray"
                   href="requests.php">
                    Reset
                </a>

            </form>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>Request Code</th>
                            <th>Hospital</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($requests as $r): ?>

                        <tr>

                            <td>
                                <?= e($r['request_code']) ?>
                            </td>

                            <td>
                                <?= e(
                                    $hospitalNames[$r['hospital_id']]
                                    ?? 'Unknown Hospital'
                                ) ?>
                            </td>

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
                                <?= e($r['created_at']) ?>
                            </td>

                            <td>

                                <a class="btn"
                                   href="request_details.php?id=<?= e($r['request_id']) ?>">

                                    View Request

                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($requests)): ?>

                        <tr>
                            <td colspan="6">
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
