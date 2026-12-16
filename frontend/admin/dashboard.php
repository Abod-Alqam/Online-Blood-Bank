<?php
require_once __DIR__ . '/../../config/api_client.php';

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';

requireRole('Admin');

$database = new Database();

$usersConn = $database->connect('users_db');
$bloodConn = $database->connect('blood_db');
$requestConn = $database->connect('requests_db');

$userResponse = apiGet('/users/summary');

$bloodResponse = apiGet('/blood/summary');

$requestResponse = apiGet('/requests/summary');

$userData = $userResponse['data'] ?? [];

$bloodData = $bloodResponse['data'] ?? [];

$requestData = $requestResponse['data'] ?? [];

$totalUsers =
    $userData['total_users'] ?? 'N/A';

$totalDonors =
    $userData['total_donors'] ?? 'N/A';

$totalHospitals =
    $userData['total_hospitals'] ?? 'N/A';

$totalBanks =
    $userData['total_banks'] ?? 'N/A';

$totalBloodUnits =
    $bloodData['available_units'] ?? 'N/A';

$totalRequests =
    $requestData['pending_requests'] ?? 'N/A';

$totalDonors = $usersConn->query(
    "SELECT COUNT(*) FROM donors"
)->fetchColumn();

$totalHospitals = $usersConn->query(
    "SELECT COUNT(*) FROM hospitals"
)->fetchColumn();

$totalBanks = $usersConn->query(
    "SELECT COUNT(*) FROM blood_banks"
)->fetchColumn();

$totalBloodUnits = $bloodConn->query(
    "SELECT COUNT(*) FROM blood_units
     WHERE status = 'available'
     AND expiry_date >= CURRENT_DATE"
)->fetchColumn();

$totalRequests = $requestConn->query(
    "SELECT COUNT(*) FROM blood_requests
     WHERE status = 'pending'"
)->fetchColumn();

$recentUsers = $usersConn->query(
    "SELECT
        users.full_name,
        users.email,
        users.status,
        users.created_at,
        roles.role_name
     FROM users
     INNER JOIN roles
        ON users.role_id = roles.role_id
     ORDER BY users.created_at DESC,
              users.user_id DESC
     LIMIT 5"
)->fetchAll();

$inventoryResponse = apiGet(
    '/blood/inventory'
);

$bloodInventory =
    $inventoryResponse['data'] ?? [];

$stats = [
    ['Total Users', $totalUsers, 'users.php'],
    ['Total Donors', $totalDonors, 'donors.php'],
    ['Hospitals', $totalHospitals, 'hospitals.php'],
    ['Blood Banks', $totalBanks, 'blood_banks.php'],
    ['Available Units', $totalBloodUnits, 'blood_inventory.php'],
    ['Pending Requests', $totalRequests, 'requests.php']
];

$pageTitle = "Dashboard";

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Admin Dashboard</title>

    <link rel="stylesheet"
          href="../../assets/css/admin.css">

</head>

<body>

<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <?php include __DIR__ . '/includes/header.php'; ?>

        <section class="welcome-banner">

            <h1>
                Welcome, <?= e($_SESSION['full_name']) ?>
            </h1>

            <p>
                Manage users, blood inventory,
                and hospital requests.
            </p>

        </section>

        <div class="stats-grid">

            <?php foreach ($stats as $stat): ?>

                <a class="stat-card"
                   href="<?= e($stat[2]) ?>">

                    <h3><?= e($stat[0]) ?></h3>

                    <h1><?= e($stat[1]) ?></h1>

                    <span>View details →</span>

                </a>

            <?php endforeach; ?>

        </div>

        <section class="panel">

            <h2>Blood Inventory Overview</h2>

            <div class="blood-grid">

                <?php foreach ($bloodInventory as $blood): ?>

                    <div class="blood-card">

                        <h1>
                            <?= e($blood['blood_group']) ?>
                        </h1>

                        <strong>
                            <?= e($blood['total']) ?> Units
                        </strong>

                        <p>Available</p>

                    </div>

                <?php endforeach; ?>

            </div>

        </section>

        <section class="panel">

            <h2>Recently Registered Users</h2>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Created At</th>
                        </tr>

                    </thead>

                    <tbody>
                        <?php if (!$bloodInventory): ?>

    <p>Inventory data is currently unavailable.</p>

<?php endif; ?>

                    <?php foreach ($recentUsers as $user): ?>

                        <tr>

                            <td><?= e($user['full_name']) ?></td>

                            <td><?= e($user['email']) ?></td>

                            <td><?= e($user['role_name']) ?></td>

                            <td>
                                <span class="status <?= e($user['status']) ?>">
                                    <?= e($user['status']) ?>
                                </span>
                            </td>

                            <td><?= e($user['created_at']) ?></td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

</body>
</html>
