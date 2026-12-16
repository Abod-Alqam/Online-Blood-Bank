<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/api_response.php';



$path = apiPath();

try {

    if ($path !== '/health') {
        requireApiKey();
    }

    $database = new Database();
    $conn = $database->connect('requests_db');
    if ($path === '/status') { require_once __DIR__ . '/process.php'; processBloodRequest($database); }
    requireGet();

    if ($path === '/health') {

        $conn->query('SELECT 1');

        jsonResponse([
            'success' => true,
            'service' => 'Request Service',
            'status' => 'online',
            'database' => 'connected'
        ]);
    }

    if ($path === '/summary') {

        $data = [

            'total_requests' => (int)$conn->query(
                'SELECT COUNT(*) FROM blood_requests'
            )->fetchColumn(),

            'pending_requests' => (int)$conn->query(
                "SELECT COUNT(*) FROM blood_requests
                 WHERE status = 'pending'"
            )->fetchColumn(),

            'approved_requests' => (int)$conn->query(
                "SELECT COUNT(*) FROM blood_requests
                 WHERE status = 'approved'"
            )->fetchColumn(),

            'completed_requests' => (int)$conn->query(
                "SELECT COUNT(*) FROM blood_requests
                 WHERE status = 'completed'"
            )->fetchColumn(),

            'rejected_requests' => (int)$conn->query(
                "SELECT COUNT(*) FROM blood_requests
                 WHERE status = 'rejected'"
            )->fetchColumn()

        ];

        jsonResponse([
            'success' => true,
            'service' => 'Request Service',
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
        'service' => 'Request Service',
        'message' => 'Service unavailable'
    ], 503);
}
