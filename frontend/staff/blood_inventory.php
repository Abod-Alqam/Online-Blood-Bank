<?php

require_once __DIR__ . '/../../config/staff.php';

$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';

$statuses = [
    'quarantine',
    'available',
    'reserved',
    'issued',
    'expired',
    'discarded'
];

$sql = "
    SELECT inventory.*
    FROM (
        SELECT bu.*, bt.blood_group,

            CASE
                WHEN bu.expiry_date < CURRENT_DATE
                AND bu.status IN (
                    'available',
                    'reserved',
                    'quarantine'
                )
                THEN 'expired'
                ELSE bu.status
            END AS display_status

        FROM blood_units bu

        JOIN blood_types bt
        ON bu.blood_type_id = bt.blood_type_id

        WHERE bu.bank_id = ?

    ) inventory

    WHERE 1 = 1
";

$params = [$bankId];

if ($search !== '') {

    $sql .= "
        AND (
            inventory.unit_code LIKE ?
            OR inventory.blood_group LIKE ?
        )
    ";

    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (in_array($status, $statuses, true)) {

    $sql .= " AND inventory.display_status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY inventory.expiry_date ASC";

$stmt = $bloodConn->prepare($sql);
$stmt->execute($params);

$units = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Blood Inventory</title>

    <link rel="stylesheet"
          href="../../assets/css/admin.css">

</head>

<body>

<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <header class="topbar">
            <h2>Blood Inventory</h2>
        </header>

        <section class="panel">

            <div class="page-actions">

                <h2>Blood Units</h2>

                <a href="add_donation.php" class="btn">
                    + Register Donation
                </a>

            </div>

            <form method="GET" class="search-form">

                <input name="search"
                       placeholder="Unit code or blood type"
                       value="<?= e($search) ?>">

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

                <button class="btn">Search</button>

                <a href="blood_inventory.php"
                   class="btn btn-gray">
                    Reset
                </a>

            </form>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>Unit Code</th>
                            <th>Blood Type</th>
                            <th>Component</th>
                            <th>Volume</th>
                            <th>Collection Date</th>
                            <th>Expiry Date</th>
                            <th>Status</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($units as $unit): ?>

                        <tr>

                            <td>
                                <?= e($unit['unit_code']) ?>
                            </td>

                            <td>

                                <strong style="color:#b91c1c">

                                    <?= e($unit['blood_group']) ?>

                                </strong>

                            </td>

                            <td>
                                <?= e($unit['component_type']) ?>
                            </td>

                            <td>
                                <?= e($unit['volume_ml']) ?> ml
                            </td>

                            <td>
                                <?= e($unit['collection_date']) ?>
                            </td>

                            <td>
                                <?= e($unit['expiry_date']) ?>
                            </td>

                            <td>

                                <span class="status <?= e($unit['display_status']) ?>">

                                    <?= e(ucfirst($unit['display_status'])) ?>

                                </span>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($units)): ?>

                        <tr>

                            <td colspan="7">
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
