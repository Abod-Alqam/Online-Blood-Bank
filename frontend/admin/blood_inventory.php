<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';

requireRole('Admin');

$database = new Database();

$usersConn = $database->connect('users_db');
$bloodConn = $database->connect('blood_db');

$banks = $usersConn->query(
    "SELECT bank_id, bank_name
     FROM blood_banks"
)->fetchAll();

$bankNames = array_column(
    $banks,
    'bank_name',
    'bank_id'
);

$bankId = (int)($_GET['bank_id'] ?? 0);

$search = trim($_GET['search'] ?? '');

$sql = "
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

    WHERE 1 = 1
";

$params = [];

if ($bankId > 0) {

    $sql .= " AND bu.bank_id = ?";
    $params[] = $bankId;
}

if ($search !== '') {

    $sql .= "
        AND (
            bu.unit_code LIKE ?
            OR bt.blood_group LIKE ?
        )
    ";

    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY bu.expiry_date ASC";

$stmt = $bloodConn->prepare($sql);

$stmt->execute($params);

$units = $stmt->fetchAll();

$pageTitle = 'Blood Inventory';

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

        <?php include __DIR__ . '/includes/header.php'; ?>

        <section class="panel">

            <h2>All Blood Units</h2>

            <form method="GET" class="search-form">

                <input name="search"
                       placeholder="Unit code or blood type"
                       value="<?= e($search) ?>">

                <select name="bank_id">

                    <option value="0">
                        All Blood Banks
                    </option>

                    <?php foreach ($banks as $bank): ?>

                        <option value="<?= e($bank['bank_id']) ?>"
                            <?= $bankId == $bank['bank_id']
                                ? 'selected' : '' ?>>

                            <?= e($bank['bank_name']) ?>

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
                            <th>Blood Bank</th>
                            <th>Blood Type</th>
                            <th>Component</th>
                            <th>Volume</th>
                            <th>Expiry Date</th>
                            <th>Status</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($units as $u): ?>

                        <tr>

                            <td><?= e($u['unit_code']) ?></td>

                            <td>
                                <?= e(
                                    $bankNames[$u['bank_id']]
                                    ?? 'Unknown Bank'
                                ) ?>
                            </td>

                            <td><?= e($u['blood_group']) ?></td>

                            <td><?= e($u['component_type']) ?></td>

                            <td><?= e($u['volume_ml']) ?> ml</td>

                            <td><?= e($u['expiry_date']) ?></td>

                            <td>

                                <span class="status <?= e($u['display_status']) ?>">

                                    <?= e($u['display_status']) ?>

                                </span>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (!$units): ?>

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
