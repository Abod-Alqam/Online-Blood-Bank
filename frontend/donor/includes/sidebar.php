<?php
require_once __DIR__ .
    '/../../../config/notifications.php';

$unreadCount = countUnreadNotifications(
    $_SESSION['user_id']
);
$currentPage = basename($_SERVER['PHP_SELF']);

$menu = [
    'dashboard.php' => 'Dashboard',
    'profile.php' => 'My Profile',
    'donations.php' => 'Donation History',
    'book_appointment.php' => 'Book Appointment',
    'appointments.php' => 'My Appointments'
];

?>

<aside class="sidebar">

    <div class="brand">
        <h2>Blood Bank</h2>
        <span>Donor Portal</span>
    </div>

    <div class="menu">

        <?php foreach ($menu as $file => $label): ?>

            <a href="<?= e($file) ?>"
               class="<?= $currentPage === $file
                   ? 'active' : '' ?>">

                <?= e($label) ?>

            </a>

        <?php endforeach; ?>
        <a href="../notifications.php">

    Notifications

    <?php if ($unreadCount > 0): ?>

        <span class="notification-count">

            <?= e($unreadCount) ?>

        </span>

    <?php endif; ?>

</a>

    </div>

    <form action="../logout.php" method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= e(csrfToken()) ?>">

        <button class="logout-btn">
            Logout
        </button>

    </form>

</aside>