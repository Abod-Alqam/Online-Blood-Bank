
<header class="topbar">

    <div>
        <h2><?= e($pageTitle ?? 'Dashboard') ?></h2>
        <p>Online Blood Bank System</p>
    </div>

    <div class="admin-profile">

        <div class="avatar">A</div>

        <div>
            <strong>
                <?= e($_SESSION['full_name']) ?>
            </strong>

            <small>Administrator</small>
        </div>

    </div>

</header>
