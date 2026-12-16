<?php

require_once __DIR__ . '/../../config/staff.php';

$stmt = $bloodConn->prepare(
    "SELECT d.*, bt.blood_group
     FROM donations d

     JOIN blood_types bt
     ON d.blood_type_id = bt.blood_type_id

     WHERE d.bank_id = ?

     ORDER BY d.donation_id DESC"
);

$stmt->execute([$bankId]);

$donations = $stmt->fetchAll();

$donorNames = [];

if ($donations) {

    $ids = array_values(array_unique(
        array_column($donations, 'donor_id')
    ));

    $placeholders = implode(
        ',', array_fill(0, count($ids), '?')
    );

    $stmt = $usersConn->prepare(
        "SELECT d.donor_id, u.full_name
         FROM donors d
         JOIN users u ON d.user_id = u.user_id
         WHERE d.donor_id IN ($placeholders)"
    );

    $stmt->execute($ids);

    foreach ($stmt->fetchAll() as $row) {

        $donorNames[$row['donor_id']] =
            $row['full_name'];
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Donations Management</title>

    <link rel="stylesheet"
          href="../../assets/css/admin.css">

</head>

<body>

<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <header class="topbar">
            <h2>Donations Management</h2>
        </header>

        <?php if (isset($_GET['saved'])): ?>

            <div class="message">
                Donation registered successfully.
            </div>

        <?php endif; ?>

        <section class="panel">

            <div class="page-actions">

                <h2>Donation History</h2>

                <a href="add_donation.php" class="btn">
                    + Register Donation
                </a>

            </div>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Donor</th>
                            <th>Blood Type</th>
                            <th>Quantity</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($donations as $d): ?>

                        <tr>

                            <td>
                                <?= e($d['donation_id']) ?>
                            </td>

                            <td>
                                <?= e(
                                    $donorNames[$d['donor_id']]
                                    ?? 'Unknown Donor'
                                ) ?>
                            </td>

                            <td>
                                <?= e($d['blood_group']) ?>
                            </td>

                            <td>
                                <?= e($d['quantity_ml']) ?> ml
                            </td>

                            <td>
                                <?= e($d['donation_date']) ?>
                            </td>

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
