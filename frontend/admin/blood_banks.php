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
        $_POST['bank_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $status = $_POST['status'] ?? '';

    if ($id > 0 && in_array(
        $status,
        ['active', 'inactive'],
        true
    )) {

        $stmt = $conn->prepare(
            "UPDATE blood_banks b
             JOIN users u ON b.user_id = u.user_id
             JOIN roles r ON u.role_id = r.role_id
             SET b.status = ?, u.status = ?
             WHERE b.bank_id = ?
             AND r.role_name = 'Staff'"
        );

        $stmt->execute([$status, $status, $id]);
    }

    header('Location: blood_banks.php');
    exit;
}

$search = trim($_GET['search'] ?? '');

$stmt = $conn->prepare(
    "SELECT b.*, u.full_name, u.status AS account_status
     FROM blood_banks b
     JOIN users u ON b.user_id = u.user_id
     WHERE b.bank_name LIKE ?
     OR b.city LIKE ?
     OR b.license_number LIKE ?
     ORDER BY b.bank_id DESC"
);

$stmt->execute([
    "%$search%",
    "%$search%",
    "%$search%"
]);

$banks = $stmt->fetchAll();

$pageTitle = 'Blood Banks Management';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Blood Banks Management</title>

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

                <h2>Registered Blood Banks</h2>

                <a href="add_blood_bank.php" class="btn">
                    + Add Blood Bank
                </a>

            </div>

            <form method="GET" class="search-form">

                <input name="search"
                       placeholder="Search blood bank or city"
                       value="<?= e($search) ?>">

                <button class="btn">Search</button>

                <a href="blood_banks.php"
                   class="btn btn-gray">Reset</a>

            </form>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Blood Bank</th>
                            <th>Staff Member</th>
                            <th>License</th>
                            <th>City</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($banks as $bank): ?>

                        <tr>

                            <td><?= e($bank['bank_id']) ?></td>

                            <td><?= e($bank['bank_name']) ?></td>

                            <td><?= e($bank['full_name']) ?></td>

                            <td><?= e($bank['license_number']) ?></td>

                            <td><?= e($bank['city']) ?></td>

                            <td><?= e($bank['phone']) ?></td>

                            <td>

                                <span class="status <?= e($bank['status']) ?>">
                                    <?= e($bank['status']) ?>
                                </span>

                                <small>
                                    Account: <?= e($bank['account_status']) ?>
                                </small>

                            </td>

                            <td>

                                <form method="POST">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= e(csrfToken()) ?>">

                                    <input type="hidden"
                                           name="bank_id"
                                           value="<?= e($bank['bank_id']) ?>">

                                    <?php if (
                                        $bank['status'] === 'active' &&
                                        $bank['account_status'] === 'active'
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

                    <?php if (empty($banks)): ?>

                        <tr>
                            <td colspan="8">
                                No blood banks found.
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
