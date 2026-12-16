<?php

require_once __DIR__ . '/../../config/staff.php';

$queries = [
    'Total Donations' =>
        "SELECT COUNT(*) FROM donations
         WHERE bank_id = ?
         AND status = 'completed'",

    'Available Units' =>
        "SELECT COUNT(*) FROM blood_units
         WHERE bank_id = ?
         AND status = 'available'
         AND expiry_date >= CURRENT_DATE",

    'Pending Tests' =>
        "SELECT COUNT(*) FROM blood_units
         WHERE bank_id = ?
         AND status = 'quarantine'",

    'Expired Units' =>
        "SELECT COUNT(*) FROM blood_units
         WHERE bank_id = ?
         AND (
             status = 'expired'
             OR (
                 expiry_date < CURRENT_DATE
                 AND status IN (
                     'available',
                     'reserved',
                     'quarantine'
                 )
             )
         )",

    'Pending Appointments' =>
        "SELECT COUNT(*) FROM appointments
         WHERE bank_id = ?
         AND status = 'pending'",

    'Reserved Units' =>
        "SELECT COUNT(*) FROM blood_units
         WHERE bank_id = ?
         AND status = 'reserved'
         AND expiry_date >= CURRENT_DATE"
];

$stats = [];

foreach ($queries as $label => $sql) {

    $stmt = $bloodConn->prepare($sql);
    $stmt->execute([$bankId]);

    $stats[$label] = $stmt->fetchColumn();
}

$stmt = $bloodConn->prepare(
    "SELECT bt.blood_group,
            COUNT(bu.unit_id) AS total
     FROM blood_types bt

     LEFT JOIN blood_units bu
        ON bt.blood_type_id = bu.blood_type_id
        AND bu.bank_id = ?
        AND bu.status = 'available'
        AND bu.expiry_date >= CURRENT_DATE

     GROUP BY bt.blood_type_id, bt.blood_group
     ORDER BY bt.blood_type_id"
);

$stmt->execute([$bankId]);

$inventory = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Staff Dashboard</title>

    <link rel="stylesheet"
          href="../../assets/css/admin.css">

</head>

<body>

<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <header class="topbar">

            <div>
                <h2>Staff Dashboard</h2>
                <p><?= e($bank['bank_name']) ?></p>
            </div>

            <strong>
                <?= e($_SESSION['full_name']) ?>
            </strong>

        </header>

        <section class="welcome-banner">

            <h1>
                Welcome, <?= e($_SESSION['full_name']) ?>
            </h1>

            <p>
                Manage donations, blood units
                and blood inventory.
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

            <div class="page-actions">

                <h2>Blood Inventory</h2>

                <a href="add_donation.php" class="btn">
                    + Register Donation
                </a>

            </div>

            <div class="blood-grid">

                <?php foreach ($inventory as $item): ?>

                    <div class="blood-card">

                        <h1>
                            <?= e($item['blood_group']) ?>
                        </h1>

                        <strong>
                            <?= e($item['total']) ?> Units
                        </strong>

                        <p>Available</p>

                    </div>

                <?php endforeach; ?>

            </div>

        </section>

    </main>

</div>

</body>

</html>
