<?php

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/notifications.php';

requireLogin();

$role = $_SESSION['role'];

requireRole($role);

$userId = (int)$_SESSION['user_id'];

$database = new Database();

$conn = $database->connect('notifications_db');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Invalid request.');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'read_all') {

        $stmt = $conn->prepare(
            "UPDATE notifications
             SET is_read = 1,
                 read_at = NOW()
             WHERE user_id = ?
             AND is_read = 0"
        );

        $stmt->execute([$userId]);

    } elseif ($action === 'read') {

        $id = (int)($_POST['notification_id'] ?? 0);

        $stmt = $conn->prepare(
            "UPDATE notifications
             SET is_read = 1,
                 read_at = NOW()
             WHERE notification_id = ?
             AND user_id = ?
             AND is_read = 0"
        );

        $stmt->execute([$id, $userId]);
    }

    header('Location: notifications.php');
    exit;
}

$stmt = $conn->prepare(
    "SELECT *
     FROM notifications
     WHERE user_id = ?
     ORDER BY created_at DESC,
              notification_id DESC"
);

$stmt->execute([$userId]);

$notifications = $stmt->fetchAll();

$unread = countUnreadNotifications($userId);

$dashboards = [
    'Admin' => 'admin/dashboard.php',
    'Donor' => 'donor/dashboard.php',
    'Hospital' => 'hospital/dashboard.php',
    'Staff' => 'staff/dashboard.php'
];

$dashboard = $dashboards[$role];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Notifications</title>

    <link rel="stylesheet"
          href="../assets/css/admin.css">

</head>

<body>

<main class="notification-container">

    <header class="topbar">

        <div>

            <h2>Notifications</h2>

            <p>
                <?= e($unread ?? 'Unknown') ?>
                unread notifications
            </p>

        </div>

        <a href="<?= e($dashboard) ?>"
           class="btn btn-gray">

            Back to Dashboard

        </a>

    </header>

    <section class="panel">

        <div class="page-actions">

            <h2>All Notifications</h2>

            <form method="POST">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e(csrfToken()) ?>">

                <button class="btn"
                        name="action"
                        value="read_all">

                    Mark All as Read

                </button>

            </form>

        </div>

        <?php foreach ($notifications as $n): ?>

            <div class="notification-item
                <?= !$n['is_read'] ? 'unread' : '' ?>">

                <div class="notification-content">

                    <h3><?= e($n['title']) ?></h3>

                    <p><?= e($n['message']) ?></p>

                    <small>

                        <?= e($n['created_at']) ?>

                    </small>

                </div>

                <?php if (!$n['is_read']): ?>

                    <form method="POST">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= e(csrfToken()) ?>">

                        <input type="hidden"
                               name="notification_id"
                               value="<?= e($n['notification_id']) ?>">

                        <button class="btn"
                                name="action"
                                value="read">

                            Mark as Read

                        </button>

                    </form>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

        <?php if (empty($notifications)): ?>

            <p>No notifications yet.</p>

        <?php endif; ?>

    </section>

</main>

</body>
</html>
