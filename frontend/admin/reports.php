<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';

requireRole('Admin');

$database = new Database();

$usersConn = $database->connect('users_db');
$bloodConn = $database->connect('blood_db');
$requestConn = $database->connect('requests_db');

$totalDonors = $usersConn->query(
    "SELECT COUNT(*) FROM donors"
)->fetchColumn();

$totalDonations = $bloodConn->query(
    "SELECT COUNT(*) FROM donations
     WHERE status = 'completed'"
)->fetchColumn();

$totalUnits = $bloodConn->query(
    "SELECT COUNT(*) FROM blood_units
     WHERE status = 'available'
     AND expiry_date >= CURRENT_DATE"
)->fetchColumn();

$totalRequests = $requestConn->query(
    "SELECT COUNT(*) FROM blood_requests"
)->fetchColumn();

$completedRequests = $requestConn->query(
    "SELECT COUNT(*) FROM blood_requests
     WHERE status = 'completed'"
)->fetchColumn();

$completionRate = $totalRequests > 0
    ? round(
        $completedRequests / $totalRequests * 100,
        1
    )
    : 0;

$inventory = $bloodConn->query(
    "SELECT bt.blood_group,
            COUNT(bu.unit_id) AS total

     FROM blood_types bt

     LEFT JOIN blood_units bu
        ON bt.blood_type_id = bu.blood_type_id
        AND bu.status = 'available'
        AND bu.expiry_date >= CURRENT_DATE

     GROUP BY bt.blood_type_id, bt.blood_group

     ORDER BY bt.blood_type_id"
)->fetchAll();

$requestStats = $requestConn->query(
    "SELECT status, COUNT(*) AS total
     FROM blood_requests
     GROUP BY status"
)->fetchAll();

$monthlyDonations = $bloodConn->query(
    "SELECT
        DATE_FORMAT(donation_date, '%Y-%m') AS month,
        COUNT(*) AS total
     FROM donations
     WHERE status = 'completed'
     AND donation_date >=
         DATE_SUB(CURRENT_DATE, INTERVAL 12 MONTH)
     GROUP BY DATE_FORMAT(donation_date, '%Y-%m')
     ORDER BY month"
)->fetchAll();

function maxReportValue($rows)
{
    if (!$rows) {
        return 1;
    }

    return max(
        1,
        max(array_column($rows, 'total'))
    );
}

$inventoryMax = maxReportValue($inventory);
$requestMax = maxReportValue($requestStats);
$donationMax = maxReportValue($monthlyDonations);

$stats = [
    'Registered Donors' => $totalDonors,
    'Total Donations' => $totalDonations,
    'Available Units' => $totalUnits,
    'Total Requests' => $totalRequests,
    'Completed Requests' => $completedRequests,
    'Completion Rate' => $completionRate . '%'
];

$reports = [
    [
        'title' => 'Available Blood by Type',
        'rows' => $inventory,
        'label' => 'blood_group',
        'max' => $inventoryMax
    ],
    [
        'title' => 'Requests by Status',
        'rows' => $requestStats,
        'label' => 'status',
        'max' => $requestMax
    ],
    [
        'title' => 'Monthly Donations',
        'rows' => $monthlyDonations,
        'label' => 'month',
        'max' => $donationMax
    ]
];

$pageTitle = 'Reports and Statistics';

?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Reports and Statistics</title>

    <link rel="stylesheet"
          href="../../assets/css/admin.css">

</head>

<body>

<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <?php include __DIR__ . '/includes/header.php'; ?>

        <section class="welcome-banner">

            <h1>System Reports</h1>

            <p>
                Blood bank performance and statistics.
            </p>

        </section>

        <div class="page-actions">

            <h2>System Overview</h2>

            <button class="btn"
                    onclick="window.print()">

                Print Report / Save PDF

            </button>

        </div>

        <div class="stats-grid">

            <?php foreach ($stats as $label => $value): ?>

                <div class="stat-card">

                    <h3><?= e($label) ?></h3>

                    <h1><?= e($value) ?></h1>

                </div>

            <?php endforeach; ?>

        </div>

        <?php foreach ($reports as $report): ?>

            <section class="panel">

                <h2><?= e($report['title']) ?></h2>

                <?php foreach ($report['rows'] as $row): ?>

                    <?php

                    $percentage =
                        $row['total'] /
                        $report['max'] * 100;

                    ?>

                    <div class="report-row">

                        <div class="report-label">

                            <?= e($row[$report['label']]) ?>

                        </div>

                        <div class="report-track">

                            <div class="report-bar"
                                 style="width:<?= e($percentage) ?>%">

                            </div>

                        </div>

                        <strong>

                            <?= e($row['total']) ?>

                        </strong>

                    </div>

                <?php endforeach; ?>

                <?php if (!$report['rows']): ?>

                    <p>No data available.</p>

                <?php endif; ?>

            </section>

        <?php endforeach; ?>

    </main>

</div>

</body>
</html>
