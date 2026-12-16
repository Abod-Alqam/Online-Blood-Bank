<?php

require_once __DIR__ . '/../../config/donor.php';

$stmt = $bloodConn->prepare(
    "SELECT d.*, bt.blood_group
     FROM donations d
     JOIN blood_types bt
     ON d.blood_type_id = bt.blood_type_id
     WHERE d.donor_id = ?
     ORDER BY d.donation_date DESC"
);

$stmt->execute([$donorId]);

$donations = $stmt->fetchAll();

$banks = $usersConn->query(
    "SELECT bank_id, bank_name FROM blood_banks"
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

    <title>Donation History</title>

    <link rel="stylesheet"
          href="../../assets/css/admin.css">

</head>

<body>

<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <header class="topbar">
            <h2>Donation History</h2>
        </header>

        <section class="panel">

            <h2>My Donations</h2>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Blood Bank</th>
                            <th>Blood Type</th>
                            <th>Quantity</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($donations as $d): ?>

                        <tr>

                            <td><?= e($d['donation_id']) ?></td>

                            <td>

                                <?= e(
                                    $bankNames[$d['bank_id']]
                                    ?? 'Unknown Bank'
                                ) ?>

                            </td>

                            <td><?= e($d['blood_group']) ?></td>

                            <td><?= e($d['quantity_ml']) ?> ml</td>

                            <td><?= e($d['donation_date']) ?></td>

                            <td>

                                <span class="status <?= e($d['status']) ?>">

                                    <?= e($d['status']) ?>

                                </span>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($donations)): ?>

                        <tr>
                            <td colspan="6">
                                No donations found.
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
