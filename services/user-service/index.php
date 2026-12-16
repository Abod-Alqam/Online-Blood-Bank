<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/api_response.php';

$path = apiPath();

try {

    if ($path !== '/health') {
        requireApiKey();
    }

    $database = new Database();
    $conn = $database->connect('users_db');

    // Health Check

    if ($path === '/health') {

        requireGet();

        $conn->query('SELECT 1');

        jsonResponse([
            'success' => true,
            'service' => 'User Service',
            'status' => 'online',
            'database' => 'connected'
        ]);
    }

    // Dashboard Summary

    if ($path === '/summary') {

        requireGet();

        $data = [

            'total_users' => (int)$conn->query(
                'SELECT COUNT(*) FROM users'
            )->fetchColumn(),

            'total_donors' => (int)$conn->query(
                'SELECT COUNT(*) FROM donors'
            )->fetchColumn(),

            'total_hospitals' => (int)$conn->query(
                'SELECT COUNT(*) FROM hospitals'
            )->fetchColumn(),

            'total_banks' => (int)$conn->query(
                'SELECT COUNT(*) FROM blood_banks'
            )->fetchColumn()

        ];

        jsonResponse([
            'success' => true,
            'service' => 'User Service',
            'data' => $data
        ]);
    }

    // List Users

    if ($path === '/list') {

        requireGet();

        $data = $conn->query(
            "SELECT
                u.user_id,
                u.full_name,
                u.email,
                u.phone,
                u.status,
                u.created_at,
                r.role_name

             FROM users u

             JOIN roles r
                ON u.role_id = r.role_id

             ORDER BY u.user_id DESC"
        )->fetchAll();

        jsonResponse([
            'success' => true,
            'service' => 'User Service',
            'data' => $data
        ]);
    }

    // List Donors

    if ($path === '/donors') {

        requireGet();

        $data = $conn->query(
            "SELECT
                d.donor_id,
                d.blood_type,
                d.gender,
                d.city,
                d.last_donation_date,
                d.is_available,
                u.full_name,
                u.email,
                u.phone,
                u.status AS account_status

             FROM donors d

             JOIN users u
                ON d.user_id = u.user_id

             ORDER BY d.donor_id DESC"
        )->fetchAll();

        jsonResponse([
            'success' => true,
            'service' => 'User Service',
            'data' => $data
        ]);
    }

    // Update User Status

    if ($path === '/status') {

        requireMethod('PUT');

        $data = readJsonBody();

        $userId = filter_var(
            $data['user_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $actorId = filter_var(
            $data['actor_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $status = $data['status'] ?? '';

        if (
            !$userId ||
            $userId <= 0 ||
            !$actorId ||
            $actorId <= 0 ||
            !in_array(
                $status,
                ['active', 'inactive'],
                true
            )
        ) {
            jsonResponse([
                'success' => false,
                'message' => 'Invalid request data'
            ], 400);
        }

        // Verify administrator

        $stmt = $conn->prepare(
            "SELECT u.status, r.role_name
             FROM users u
             JOIN roles r
                ON u.role_id = r.role_id
             WHERE u.user_id = ?"
        );

        $stmt->execute([$actorId]);

        $actor = $stmt->fetch();

        if (
            !$actor ||
            $actor['role_name'] !== 'Admin' ||
            $actor['status'] !== 'active'
        ) {
            jsonResponse([
                'success' => false,
                'message' => 'Access denied'
            ], 403);
        }

        if ($userId === $actorId) {

            jsonResponse([
                'success' => false,
                'message' => 'Cannot change your own status'
            ], 403);
        }

        $conn->beginTransaction();

        $stmt = $conn->prepare(
            "SELECT u.user_id, u.status, r.role_name
             FROM users u
             JOIN roles r
                ON u.role_id = r.role_id
             WHERE u.user_id = ?
             FOR UPDATE"
        );

        $stmt->execute([$userId]);

        $user = $stmt->fetch();

        if (!$user) {

            $conn->rollBack();

            jsonResponse([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }

        if ($user['role_name'] === 'Admin') {

            $conn->rollBack();

            jsonResponse([
                'success' => false,
                'message' => 'Protected account'
            ], 403);
        }

        $stmt = $conn->prepare(
            "UPDATE users
             SET status = ?
             WHERE user_id = ?"
        );

        $stmt->execute([$status, $userId]);

        // Synchronize linked organization status

        if ($user['role_name'] === 'Hospital') {

            $stmt = $conn->prepare(
                "UPDATE hospitals
                 SET status = ?
                 WHERE user_id = ?"
            );

            $stmt->execute([$status, $userId]);
        }

        if ($user['role_name'] === 'Staff') {

            $stmt = $conn->prepare(
                "UPDATE blood_banks
                 SET status = ?
                 WHERE user_id = ?"
            );

            $stmt->execute([$status, $userId]);
        }

        $conn->commit();

        jsonResponse([
            'success' => true,
            'message' => 'User status updated',
            'data' => [
                'user_id' => $userId,
                'status' => $status
            ]
        ]);
    }

    jsonResponse([
        'success' => false,
        'message' => 'Endpoint not found'
    ], 404);

} catch (Throwable $ex) {

    if (
        isset($conn) &&
        $conn->inTransaction()
    ) {
        $conn->rollBack();
    }

    error_log($ex->getMessage());

    jsonResponse([
        'success' => false,
        'service' => 'User Service',
        'message' => 'Service unavailable'
    ], 503);
}
