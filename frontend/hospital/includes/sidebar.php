<?php
require_once __DIR__ .
    '/../../../config/notifications.php';

$unreadCount = countUnreadNotifications(
    $_SESSION['user_id']
);
$currentPage = basename($_SERVER['PHP_SELF']);

$menu = [
    'dashboard.php' => 'Dashboard',
    'blood_search.php' => 'Search Blood',
    'create_request.php' => 'New Blood Request',
    'requests.php' => 'My Requests'
];

?>

<aside class="sidebar">

    <div class="brand">

        <h2>Blood Bank</h2>

        <span><?= e($hospital['hospital_name']) ?></span>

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
