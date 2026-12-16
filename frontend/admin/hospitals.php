<?php

require_once __DIR__ . '/../../config/auth.php';

requireRole('Admin');

$database = new Database();
$conn = $database->connect('users_db');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Invalid request.');
    }

    $id = filter_var(
        $_POST['hospital_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $status = $_POST['status'] ?? '';

    if ($id > 0 && in_array(
        $status,
        ['active', 'inactive'],
        true
    )) {

        $stmt = $conn->prepare(
            "UPDATE hospitals h
             JOIN users u ON h.user_id = u.user_id
             JOIN roles r ON u.role_id = r.role_id
             SET h.status = ?, u.status = ?
             WHERE h.hospital_id = ?
             AND r.role_name = 'Hospital'"
        );

        $stmt->execute([$status, $status, $id]);
    }

    header('Location: hospitals.php');
    exit;
}

$search = trim($_GET['search'] ?? '');

$stmt = $conn->prepare(
    "SELECT h.*, u.full_name, u.status AS account_status
     FROM hospitals h
     JOIN users u ON h.user_id = u.user_id
     WHERE h.hospital_name LIKE ?
     OR h.city LIKE ?
     OR h.license_number LIKE ?
     ORDER BY h.hospital_id DESC"
);

$stmt->execute([
    "%$search%",
    "%$search%",
    "%$search%"
]);

$hospitals = $stmt->fetchAll();

$pageTitle = 'Hospitals Management';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Hospitals Management</title>

    <link rel="stylesheet"
          href="../../assets/css/admin.css">
</head>

<body>

<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <?php include __DIR__ . '/includes/header.php'; ?>

        <section class="panel">

            <div class="page-actions">

                <h2>Registered Hospitals</h2>

                <a href="add_hospital.php" class="btn">
                    + Add Hospital
                </a>

            </div>

            <form method="GET" class="search-form">

                <input type="text"
                       name="search"
                       placeholder="Search hospital or city"
                       value="<?= e($search) ?>">

                <button class="btn">Search</button>

                <a href="hospitals.php"
                   class="btn btn-gray">Reset</a>

            </form>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Hospital Name</th>
                            <th>Representative</th>
                            <th>License</th>
                            <th>Type</th>
                            <th>City</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($hospitals as $h): ?>

                        <tr>
                            <td><?= e($h['hospital_id']) ?></td>

                            <td><?= e($h['hospital_name']) ?></td>

                            <td><?= e($h['full_name']) ?></td>

                            <td><?= e($h['license_number']) ?></td>

                            <td><?= e($h['hospital_type']) ?></td>

                            <td><?= e($h['city']) ?></td>

                            <td><?= e($h['phone']) ?></td>

                            <td>
                                <span class="status <?= e($h['status']) ?>">
                                    <?= e($h['status']) ?>
                                </span>

                                <small>
                                    Account: <?= e($h['account_status']) ?>
                                </small>
                            </td>

                            <td>

                                <form method="POST">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= e(csrfToken()) ?>">

                                    <input type="hidden"
                                           name="hospital_id"
                                           value="<?= e($h['hospital_id']) ?>">

                                    <?php if (
                                        $h['status'] === 'active' &&
                                        $h['account_status'] === 'active'
                                    ): ?>

                                        <input type="hidden"
                                               name="status"
                                               value="inactive">

                                        <button class="btn">
                                            Deactivate
                                        </button>

                                    <?php else: ?>

                                        <input type="hidden"
                                               name="status"
                                               value="active">

                                        <button class="btn btn-green">
                                            Activate
                                        </button>

                                    <?php endif; ?>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($hospitals)): ?>

                        <tr>
                            <td colspan="9">
                                No hospitals found.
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
