<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/api_request.php';
requireRole('Admin');

$database = new Database();
$conn = $database->connect('users_db');


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Invalid request.');
    }

    $id = filter_var(
        $_POST['user_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $status = $_POST['status'] ?? '';

    if (
        $id > 0 &&
        $id !== (int)$_SESSION['user_id'] &&
        in_array($status, ['active', 'inactive'], true)
    ) {

        $result = apiRequest(
            'PUT',
            '/users/status',
            [
                'user_id' => $id,
                'actor_id' =>
                    (int)$_SESSION['user_id'],
                'status' => $status
            ]
        );

        if (!($result['success'] ?? false)) {

            $_SESSION['api_error'] =
                $result['message']
                ?? 'Unable to update account';

        } else {

            $_SESSION['api_success'] =
                'User status updated successfully';
        }

    } else {

        $_SESSION['api_error'] =
            'Invalid account or status';
    }

    header('Location: users.php');
    exit;
}


$search = trim($_GET['search'] ?? '');
$role = trim($_GET['role'] ?? '');

$roles = $conn->query(
    "SELECT role_name FROM roles ORDER BY role_name"
)->fetchAll();

$sql = "SELECT u.user_id, u.full_name, u.email,
               u.phone, u.status, u.created_at,
               r.role_name
        FROM users u
        JOIN roles r ON u.role_id = r.role_id
        WHERE (
            u.full_name LIKE ?
            OR u.email LIKE ?
            OR u.phone LIKE ?
        )";

$params = [
    "%$search%",
    "%$search%",
    "%$search%"
];

if ($role !== '') {
    $sql .= " AND r.role_name = ?";
    $params[] = $role;
}

$sql .= " ORDER BY u.user_id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$users = $stmt->fetchAll();

$pageTitle = 'Users Management';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Users Management</title>

    <link rel="stylesheet"
          href="../../assets/css/admin.css">
</head>

<body>

<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <?php include __DIR__ . '/includes/header.php'; ?>

        <section class="panel">

<?php if (!empty($_SESSION['api_success'])): ?>

    <div style="
        background:#dcfce7;
        color:#166534;
        padding:14px;
        margin-bottom:16px;
        border-radius:8px;
    ">
        <?= e($_SESSION['api_success']) ?>
    </div>

    <?php unset($_SESSION['api_success']); ?>

<?php endif; ?>

<?php if (!empty($_SESSION['api_error'])): ?>

    <div style="
        background:#fee2e2;
        color:#991b1b;
        padding:14px;
        margin-bottom:16px;
        border-radius:8px;
    ">
        <?= e($_SESSION['api_error']) ?>
    </div>

    <?php unset($_SESSION['api_error']); ?>

<?php endif; ?>


            <div class="page-actions">
                <h2>Registered Users</h2>
            </div>

            <form method="GET" class="search-form">

                <input type="text"
                       name="search"
                       placeholder="Search name, email or phone"
                       value="<?= e($search) ?>">

                <select name="role">

                    <option value="">All Roles</option>

                    <?php foreach ($roles as $r): ?>

                        <option
                            value="<?= e($r['role_name']) ?>"
                            <?= $role === $r['role_name']
                                ? 'selected' : '' ?>>

                            <?= e($r['role_name']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <button class="btn">Search</button>

                <a href="users.php"
                   class="btn btn-gray">Reset</a>

            </form>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Created At</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($users as $u): ?>

                        <tr>

                            <td><?= e($u['user_id']) ?></td>

                            <td><?= e($u['full_name']) ?></td>

                            <td><?= e($u['email']) ?></td>

                            <td><?= e($u['phone'] ?? '-') ?></td>

                            <td><?= e($u['role_name']) ?></td>

                            <td>
                                <span class="status <?= e($u['status']) ?>">
                                    <?= e($u['status']) ?>
                                </span>
                            </td>

                            <td><?= e($u['created_at']) ?></td>

                            <td>

                                <?php if ($u['role_name'] === 'Admin'): ?>

                                    <small>Protected Account</small>

                                <?php else: ?>

                                    <form method="POST">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= e(csrfToken()) ?>">

                                        <input type="hidden"
                                               name="user_id"
                                               value="<?= e($u['user_id']) ?>">

                                        <?php if ($u['status'] === 'active'): ?>

                                            <input type="hidden"
                                                   name="status"
                                                   value="inactive">

                                            <button class="btn"
                                                    onclick="return confirm('Deactivate this account?')">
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

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($users)): ?>

                        <tr>
                            <td colspan="8">
                                No users found.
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
