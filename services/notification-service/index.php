<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/api_response.php';

requireGet();

$path = apiPath();

try {

    if ($path !== '/health') {
        requireApiKey();
    }

    $database = new Database();
    $conn = $database->connect('notifications_db');

    if ($path === '/health') {

        $conn->query('SELECT 1');

        jsonResponse([
            'success' => true,
            'service' => 'Notification Service',
            'status' => 'online',
            'database' => 'connected'
        ]);
    }

    if ($path === '/summary') {

        $data = [

            'total_notifications' => (int)$conn->query(
                'SELECT COUNT(*) FROM notifications'
            )->fetchColumn(),

            'unread_notifications' => (int)$conn->query(
                'SELECT COUNT(*) FROM notifications
                 WHERE is_read = 0'
            )->fetchColumn()

        ];

        jsonResponse([
            'success' => true,
            'service' => 'Notification Service',
            'data' => $data
        ]);
    }

    jsonResponse([
        'success' => false,
        'message' => 'Endpoint not found'
    ], 404);

} catch (Throwable $ex) {

    error_log($ex->getMessage());

    jsonResponse([
        'success' => false,
        'service' => 'Notification Service',
        'message' => 'Service unavailable'
    ], 503);
}
