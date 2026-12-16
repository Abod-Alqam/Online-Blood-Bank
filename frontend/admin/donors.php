<?php
require_once __DIR__ . '/../../config/auth.php';

requireRole('Admin');

$database = new Database();
$conn = $database->connect('users_db');

$search = trim($_GET['search'] ?? '');
$bloodType = trim($_GET['blood_type'] ?? '');

$bloodTypes = [
    'A+', 'A-',
    'B+', 'B-',
    'AB+', 'AB-',
    'O+', 'O-'
];

$sql = "SELECT
            d.donor_id,
            d.blood_type,
            d.gender,
            d.date_of_birth,
            d.city,
            d.last_donation_date,
            d.is_available,
            u.full_name,
            u.email,
            u.phone,
            u.status AS account_status,

            (
                SELECT COUNT(*)
                FROM blood_db.donations dn
                WHERE dn.donor_id = d.donor_id
                AND dn.status = 'completed'
            ) AS total_donations

        FROM donors d

        JOIN users u
            ON d.user_id = u.user_id

        WHERE (
            u.full_name LIKE ?
            OR u.email LIKE ?
            OR d.city LIKE ?
            OR u.phone LIKE ?
        )";

$params = [
    "%$search%",
    "%$search%",
    "%$search%",
    "%$search%"
];

if (in_array($bloodType, $bloodTypes, true)) {

    $sql .= " AND d.blood_type = ?";

    $params[] = $bloodType;
}

$sql .= " ORDER BY d.donor_id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$donors = $stmt->fetchAll();

$pageTitle = 'Donors Management';
?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Donors Management</title>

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

                <h2>Registered Donors</h2>

            </div>

            <form method="GET" class="search-form">

                <input type="text"
                       name="search"
                       placeholder="Search donor, phone or city"
                       value="<?= e($search) ?>">

                <select name="blood_type">

                    <option value="">All Blood Types</option>

                    <?php foreach ($bloodTypes as $type): ?>

                        <option
                            value="<?= e($type) ?>"
                            <?= $bloodType === $type
                                ? 'selected' : '' ?>>

                            <?= e($type) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <button class="btn">Search</button>

                <a href="donors.php"
                   class="btn btn-gray">Reset</a>

            </form>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Donor Name</th>
                            <th>Blood Type</th>
                            <th>Gender</th>
                            <th>City</th>
                            <th>Phone</th>
                            <th>Last Donation</th>
                            <th>Donations</th>
                            <th>Availability</th>
                            <th>Account</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($donors as $d): ?>

                        <tr>

                            <td><?= e($d['donor_id']) ?></td>

                            <td>
                                <?= e($d['full_name']) ?>

                                <br>

                                <small>
                                    <?= e($d['email']) ?>
                                </small>
                            </td>

                            <td>
                                <strong style="color:#b91c1c">
                                    <?= e($d['blood_type']) ?>
                                </strong>
                            </td>

                            <td><?= e($d['gender']) ?></td>

                            <td><?= e($d['city']) ?></td>

                            <td><?= e($d['phone'] ?? '-') ?></td>

                            <td>
                                <?= e(
                                    $d['last_donation_date']
                                    ?? 'Never'
                                ) ?>
                            </td>

                            <td><?= e($d['total_donations']) ?></td>

                            <td>

                                <?php if (
                                    $d['is_available'] === null
                                ): ?>

                                    <span>Unknown</span>

                                <?php elseif (
                                    (int)$d['is_available'] === 1
                                ): ?>

                                    <span class="status active">
                                        Available
                                    </span>

                                <?php else: ?>

                                    <span class="status inactive">
                                        Unavailable
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <span class="status <?= e($d['account_status']) ?>">

                                    <?= e($d['account_status']) ?>

                                </span>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($donors)): ?>

                        <tr>
                            <td colspan="10">
                                No donors found.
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
