<?php

require_once __DIR__ . '/../../config/staff.php';

$stmt = $bloodConn->prepare(
    "SELECT bu.unit_id,
            bu.unit_code,
            bu.status,
            bu.expiry_date,
            bt.blood_group,
            COUNT(t.test_id) AS total_tests

     FROM blood_units bu

     JOIN blood_types bt
        ON bu.blood_type_id = bt.blood_type_id

     LEFT JOIN blood_tests t
        ON bu.unit_id = t.unit_id

     WHERE bu.bank_id = ?

     GROUP BY bu.unit_id,
              bu.unit_code,
              bu.status,
              bu.expiry_date,
              bt.blood_group

     ORDER BY bu.unit_id DESC"
);

$stmt->execute([$bankId]);

$units = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Blood Tests</title>

    <link rel="stylesheet"
          href="../../assets/css/admin.css">

</head>

<body>

<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <header class="topbar">

            <h2>Blood Tests Management</h2>

        </header>

        <section class="panel">

            <h2>Blood Units and Tests</h2>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>Unit Code</th>
                            <th>Blood Type</th>
                            <th>Expiry Date</th>
                            <th>Total Tests</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($units as $unit): ?>

                        <tr>

                            <td>
                                <?= e($unit['unit_code']) ?>
                            </td>

                            <td>
                                <?= e($unit['blood_group']) ?>
                            </td>

                            <td>
                                <?= e($unit['expiry_date']) ?>
                            </td>

                            <td>
                                <?= e($unit['total_tests']) ?>
                            </td>

                            <td>

                                <span class="status <?= e($unit['status']) ?>">

                                    <?= e($unit['status']) ?>

                                </span>

                            </td>

                            <td>

                                <a class="btn"
                                   href="add_test.php?id=<?= e($unit['unit_id']) ?>">

                                    View Tests

                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($units)): ?>

                        <tr>
                            <td colspan="6">
                                No blood units found.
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
