<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/api_client.php';

requireRole('Admin');

$services = [

    [
        'name' => 'API Gateway',
        'port' => 8000,
        'endpoint' => '/health',
        'database' => 'None'
    ],

    [
        'name' => 'User Service',
        'port' => 8001,
        'endpoint' => '/users/health',
        'database' => 'users_db'
    ],

    [
        'name' => 'Blood Service',
        'port' => 8002,
        'endpoint' => '/blood/health',
        'database' => 'blood_db'
    ],

    [
        'name' => 'Request Service',
        'port' => 8003,
        'endpoint' => '/requests/health',
        'database' => 'requests_db'
    ],

    [
        'name' => 'Notification Service',
        'port' => 8004,
        'endpoint' => '/notifications/health',
        'database' => 'notifications_db'
    ]

];

$onlineCount = 0;

foreach ($services as &$service) {

    $start = microtime(true);

    $response = apiGet(
        $service['endpoint']
    );

    $service['response_time'] = round(
        (microtime(true) - $start) * 1000,
        2
    );

    $service['online'] =
        ($response['success'] ?? false) === true;

    $service['message'] =
        $response['message'] ?? 'Connected';

    if ($service['online']) {
        $onlineCount++;
    }
}

unset($service);

$pageTitle = 'Service Monitoring';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Service Monitoring</title>

    <link rel="stylesheet"
          href="../../assets/css/admin.css">

</head>

<body>

<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <?php include __DIR__ . '/includes/header.php'; ?>

        <section class="welcome-banner">

            <h1>Distributed System Monitoring</h1>

            <p>
                Monitor independent services
                and API Gateway connectivity.
            </p>

        </section>

        <div class="stats-grid">

            <div class="stat-card">

                <h3>Total Services</h3>

                <h1><?= count($services) ?></h1>

            </div>

            <div class="stat-card">

                <h3>Online Services</h3>

                <h1 style="color:#15803d">
                    <?= $onlineCount ?>
                </h1>

            </div>

            <div class="stat-card">

                <h3>Unavailable via Gateway</h3>

                <h1 style="color:#b91c1c">
                    <?= count($services) - $onlineCount ?>
                </h1>

            </div>

        </div>

        <section class="panel">

            <div class="page-actions">

                <h2>Microservices Status</h2>

                <a href="services.php" class="btn">
                    Refresh Status
                </a>

            </div>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>Service</th>
                            <th>Port</th>
                            <th>Database</th>
                            <th>Status</th>
                            <th>Response Time</th>
                            <th>Details</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($services as $s): ?>

                        <tr>

                            <td>
                                <?= e($s['name']) ?>
                            </td>

                            <td>
                                <?= e($s['port']) ?>
                            </td>

                            <td>
                                <?= e($s['database']) ?>
                            </td>

                            <td>

                                <span class="status
                                    <?= $s['online']
                                        ? 'active' : 'inactive' ?>">

                                    <?= $s['online']
                                        ? 'Online' : 'Unavailable' ?>

                                </span>

                            </td>

                            <td>
                                <?= e($s['response_time']) ?> ms
                            </td>

                            <td>
                                <?= e($s['message']) ?>
                            </td>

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
