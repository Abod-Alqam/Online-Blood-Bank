<?php

require_once __DIR__ . '/../../config/hospital.php';

$bloodTypes = $bloodConn->query(
    "SELECT * FROM blood_types"
)->fetchAll();

$banks = $usersConn->query(
    "SELECT b.bank_id, b.bank_name, b.city
     FROM blood_banks b
     JOIN users u ON b.user_id = u.user_id
     WHERE b.status = 'active'
     AND u.status = 'active'"
)->fetchAll();

$bankMap = array_column($banks, null, 'bank_id');

$typeId = (int)($_GET['blood_type_id'] ?? 0);
$bankId = (int)($_GET['bank_id'] ?? 0);
$component = $_GET['component_type'] ?? '';

$components = [
    'whole_blood',
    'red_cells',
    'plasma',
    'platelets'
];

$sql = "
    SELECT bu.bank_id,
           bu.blood_type_id,
           bt.blood_group,
           bu.component_type,
           COUNT(*) AS total_units

    FROM blood_units bu

    JOIN blood_types bt
    ON bu.blood_type_id = bt.blood_type_id

    WHERE bu.status = 'available'
    AND bu.expiry_date >= CURRENT_DATE
";

$params = [];

if ($typeId > 0) {

    $sql .= " AND bu.blood_type_id = ?";
    $params[] = $typeId;
}

if ($bankId > 0) {

    $sql .= " AND bu.bank_id = ?";
    $params[] = $bankId;
}

if (in_array($component, $components, true)) {

    $sql .= " AND bu.component_type = ?";
    $params[] = $component;
}

$sql .= "
    GROUP BY bu.bank_id,
             bu.blood_type_id,
             bt.blood_group,
             bu.component_type
";

$stmt = $bloodConn->prepare($sql);

$stmt->execute($params);

$results = array_filter(
    $stmt->fetchAll(),
    fn($row) => isset($bankMap[$row['bank_id']])
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Search Blood</title>

    <link rel="stylesheet"
          href="../../assets/css/admin.css">

</head>

<body>

<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <header class="topbar">
            <h2>Search Available Blood</h2>
        </header>

        <section class="panel">

            <form method="GET" class="search-form">

                <select name="blood_type_id">

                    <option value="0">
                        All Blood Types
                    </option>

                    <?php foreach ($bloodTypes as $type): ?>

                        <option value="<?= e($type['blood_type_id']) ?>"
                            <?= $typeId == $type['blood_type_id']
                                ? 'selected' : '' ?>>

                            <?= e($type['blood_group']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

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

                <select name="component_type">

                    <option value="">All Components</option>

                    <?php foreach ($components as $item): ?>

                        <option value="<?= e($item) ?>"
                            <?= $component === $item
                                ? 'selected' : '' ?>>

                            <?= e(ucwords(
                                str_replace('_', ' ', $item)
                            )) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <button class="btn">Search</button>

                <a href="blood_search.php"
                   class="btn btn-gray">

                    Reset

                </a>

            </form>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>Blood Bank</th>
                            <th>City</th>
                            <th>Blood Type</th>
                            <th>Component</th>
                            <th>Available Units</th>
                            <th>Action</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($results as $row): ?>

                        <tr>

                            <td>

                                <?= e(
                                    $bankMap[$row['bank_id']]['bank_name']
                                ) ?>

                            </td>

                            <td>

                                <?= e(
                                    $bankMap[$row['bank_id']]['city']
                                ) ?>

                            </td>

                            <td><?= e($row['blood_group']) ?></td>

                            <td><?= e($row['component_type']) ?></td>

                            <td><?= e($row['total_units']) ?></td>

                            <td>

                                <a class="btn"
                                   href="create_request.php?<?= e(http_build_query([
                                       'bank_id' => $row['bank_id'],
                                       'blood_type_id' => $row['blood_type_id'],
                                       'component_type' => $row['component_type']
                                   ])) ?>">

                                    Request Blood

                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($results)): ?>

                        <tr>
                            <td colspan="6">
                                No available blood units found.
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
