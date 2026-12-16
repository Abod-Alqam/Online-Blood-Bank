<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/api_response.php';
require_once __DIR__ . '/appointments.php';


$path = apiPath();

try {

    if ($path !== '/health') {
        requireApiKey();
    }

    $database = new Database();
    $conn = $database->connect('blood_db');
    
    handleAppointments($conn, $path);

    requireGet();

    if ($path === '/health') {

        $conn->query('SELECT 1');

        jsonResponse([
            'success' => true,
            'service' => 'Blood Service',
            'status' => 'online',
            'database' => 'connected'
        ]);
    }

    if ($path === '/summary') {

        $data = [

            'total_donations' => (int) $conn->query(
                "SELECT COUNT(*) FROM donations
                 WHERE status = 'completed'"
            )->fetchColumn(),

            'available_units' => (int) $conn->query(
                "SELECT COUNT(*) FROM blood_units
                 WHERE status = 'available'
                 AND expiry_date >= CURRENT_DATE"
            )->fetchColumn(),

            'reserved_units' => (int) $conn->query(
                "SELECT COUNT(*) FROM blood_units
                 WHERE status = 'reserved'
                 AND expiry_date >= CURRENT_DATE"
            )->fetchColumn(),

            'pending_tests' => (int) $conn->query(
                "SELECT COUNT(*) FROM blood_units
                 WHERE status = 'quarantine'"
            )->fetchColumn()

        ];

        jsonResponse([
            'success' => true,
            'service' => 'Blood Service',
            'data' => $data
        ]);
    }

    if ($path === '/inventory') {

        $data = $conn->query(
            "SELECT bt.blood_group,
                    COUNT(bu.unit_id) AS total

             FROM blood_types bt

             LEFT JOIN blood_units bu
                ON bt.blood_type_id = bu.blood_type_id
                AND bu.status = 'available'
                AND bu.expiry_date >= CURRENT_DATE

             GROUP BY bt.blood_type_id,
                      bt.blood_group

             ORDER BY bt.blood_type_id"
        )->fetchAll();

        jsonResponse([
            'success' => true,
            'service' => 'Blood Service',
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
        'service' => 'Blood Service',
        'message' => 'Service unavailable'
    ], 503);
}
