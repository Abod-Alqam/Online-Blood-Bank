<?php
require_once __DIR__ . '/../../config/outbox.php';
function processBloodRequest($database) {
    requireMethod('PUT');
    $data = readJsonBody();
    $staffId = filter_var($data['actor_id'] ?? null, FILTER_VALIDATE_INT);
    $requestId = filter_var($data['request_id'] ?? null, FILTER_VALIDATE_INT);
    $action = $data['action'] ?? '';
    $reason = is_string($data['reason'] ?? null) ? trim($data['reason']) : '';
    if (!$staffId || !$requestId || $requestId < 1) jsonResponse(['success'=>false,'message'=>'Invalid IDs'],400);
    $users = $database->connect('users_db');
    $stmt = $users->prepare("SELECT b.bank_id FROM blood_banks b JOIN users u ON u.user_id=b.user_id JOIN roles r ON r.role_id=u.role_id WHERE u.user_id=? AND u.status='active' AND b.status='active' AND r.role_name='Staff'");
    $stmt->execute([$staffId]);
    $bankId = $stmt->fetchColumn();
    if (!$bankId) jsonResponse(['success'=>false,'message'=>'Access denied'],403);
$conn = $database->connect('blood_db');

try {

    $conn->beginTransaction();

    $stmt = $conn->prepare(
        "SELECT *
         FROM requests_db.blood_requests
         WHERE request_id = ?
         AND bank_id = ?
         FOR UPDATE"
    );

    $stmt->execute([$requestId, $bankId]);

    $request = $stmt->fetch();

    if (!$request) {

        throw new RuntimeException(
            'Request not found.'
        );
    }

    $stmt = $conn->prepare(
        "SELECT *
         FROM requests_db.request_details
         WHERE request_id = ?
         ORDER BY detail_id
         FOR UPDATE"
    );

    $stmt->execute([$requestId]);

    $details = $stmt->fetchAll();

    if (!$details) {

        throw new RuntimeException(
            'Request details not found.'
        );
    }

    // APPROVE AND RESERVE

    if ($action === 'approve') {

        if ($request['status'] !== 'pending') {

            throw new RuntimeException(
                'Only pending requests can be approved.'
            );
        }

        foreach ($details as $detail) {

            $quantity =
                (int)$detail['quantity_requested'];

            if ($quantity < 1 || $quantity > 1000) {

                throw new RuntimeException(
                    'Invalid requested quantity.'
                );
            }

            $stmt = $conn->prepare(
                "SELECT unit_id
                 FROM blood_db.blood_units
                 WHERE bank_id = ?
                 AND blood_type_id = ?
                 AND component_type = ?
                 AND status = 'available'
                 AND expiry_date >= CURRENT_DATE
                 ORDER BY expiry_date ASC, unit_id ASC
                 LIMIT $quantity
                 FOR UPDATE"
            );

            $stmt->execute([
                $bankId,
                $detail['blood_type_id'],
                $detail['component_type']
            ]);

            $units = $stmt->fetchAll();

            if (count($units) < $quantity) {

                throw new RuntimeException(
                    'Insufficient blood units available.'
                );
            }

            foreach ($units as $unit) {

                $unitId = $unit['unit_id'];

                $stmt = $conn->prepare(
                    "UPDATE blood_db.blood_units
                     SET status = 'reserved'
                     WHERE unit_id = ?
                     AND bank_id = ?
                     AND status = 'available'
                     AND expiry_date >= CURRENT_DATE"
                );

                $stmt->execute([
                    $unitId,
                    $bankId
                ]);

                if ($stmt->rowCount() !== 1) {

                    throw new RuntimeException(
                        'Unit reservation failed.'
                    );
                }

                $stmt = $conn->prepare(
                    "INSERT INTO blood_db.blood_reservations
                     (
                        request_id,
                        detail_id,
                        unit_id,
                        reserved_by
                     )
                     VALUES (?, ?, ?, ?)"
                );

                $stmt->execute([
                    $requestId,
                    $detail['detail_id'],
                    $unitId,
                    $staffId
                ]);

                $stmt = $conn->prepare(
                    "INSERT INTO blood_db.inventory_transactions
                     (
                        unit_id,
                        bank_id,
                        request_id,
                        transaction_type,
                        performed_by
                     )
                     VALUES (?, ?, ?, 'reserved', ?)"
                );

                $stmt->execute([
                    $unitId,
                    $bankId,
                    $requestId,
                    $staffId
                ]);
            }

            $stmt = $conn->prepare(
                "UPDATE requests_db.request_details
                 SET quantity_approved = ?
                 WHERE detail_id = ?"
            );

            $stmt->execute([
                $quantity,
                $detail['detail_id']
            ]);
        }

        $stmt = $conn->prepare(
            "UPDATE requests_db.blood_requests
             SET status = 'approved',
                 approved_by = ?
             WHERE request_id = ?"
        );

        $stmt->execute([
            $staffId,
            $requestId
        ]);

        $message =
            'Request approved and units reserved.';
    }

    // REJECT REQUEST

    elseif ($action === 'reject') {

        if (
            $request['status'] !== 'pending' ||
            $reason === '' ||
            mb_strlen($reason) > 500
        ) {

            throw new RuntimeException(
                'Enter a valid rejection reason.'
            );
        }

        $stmt = $conn->prepare(
            "UPDATE requests_db.blood_requests
             SET status = 'rejected',
                 rejection_reason = ?
             WHERE request_id = ?"
        );

        $stmt->execute([
            $reason,
            $requestId
        ]);

        $message = 'Request rejected.';
    }

    // COMPLETE DELIVERY

    elseif ($action === 'deliver') {

        if ($request['status'] !== 'approved') {

            throw new RuntimeException(
                'Request is not approved.'
            );
        }

        foreach ($details as $detail) {

            $stmt = $conn->prepare(
                "SELECT
                    br.reservation_id,
                    br.unit_id
                 FROM blood_db.blood_reservations br
                 JOIN blood_db.blood_units bu
                    ON br.unit_id = bu.unit_id
                 WHERE br.request_id = ?
                 AND br.detail_id = ?
                 AND br.status = 'reserved'
                 AND bu.bank_id = ?
                 AND bu.status = 'reserved'
                 AND bu.expiry_date >= CURRENT_DATE
                 FOR UPDATE"
            );

            $stmt->execute([
                $requestId,
                $detail['detail_id'],
                $bankId
            ]);

            $reserved = $stmt->fetchAll();

            $approved =
                (int)$detail['quantity_approved'];

            if (
                $approved < 1 ||
                count($reserved) !== $approved
            ) {

                throw new RuntimeException(
                    'Reserved units are missing or expired.'
                );
            }

            foreach ($reserved as $item) {

                $stmt = $conn->prepare(
                    "UPDATE blood_db.blood_units
                     SET status = 'issued'
                     WHERE unit_id = ?
                     AND bank_id = ?
                     AND status = 'reserved'
                     AND expiry_date >= CURRENT_DATE"
                );

                $stmt->execute([
                    $item['unit_id'],
                    $bankId
                ]);

                if ($stmt->rowCount() !== 1) {

                    throw new RuntimeException(
                        'Unable to issue unit.'
                    );
                }

                $stmt = $conn->prepare(
                    "UPDATE blood_db.blood_reservations
                     SET status = 'delivered',
                         delivered_at = NOW()
                     WHERE reservation_id = ?"
                );

                $stmt->execute([
                    $item['reservation_id']
                ]);

                $stmt = $conn->prepare(
                    "INSERT INTO blood_db.inventory_transactions
                     (
                        unit_id,
                        bank_id,
                        request_id,
                        transaction_type,
                        performed_by
                     )
                     VALUES (?, ?, ?, 'issued', ?)"
                );

                $stmt->execute([
                    $item['unit_id'],
                    $bankId,
                    $requestId,
                    $staffId
                ]);
            }

            $stmt = $conn->prepare(
                "UPDATE requests_db.request_details
                 SET quantity_delivered = ?
                 WHERE detail_id = ?"
            );

            $stmt->execute([
                count($reserved),
                $detail['detail_id']
            ]);
        }

        $stmt = $conn->prepare(
            "UPDATE requests_db.blood_requests
             SET status = 'completed'
             WHERE request_id = ?"
        );

        $stmt->execute([$requestId]);

        $message = 'Demo delivery completed.';
    }

    else {

        throw new RuntimeException(
            'Invalid action.'
        );
    }


    $titles = [
    'approve' => 'Blood Request Approved',
    'reject' => 'Blood Request Rejected',
    'deliver' => 'Blood Request Completed'
];

$messages = [
    'approve' =>
        'Your request has been approved and units reserved.',

    'reject' =>
        'Your request was rejected. Reason: ' . $reason,

    'deliver' =>
        'Your demo blood delivery has been completed.'
];

if (isset($titles[$action])) {

    queueNotification($conn,
        $request['requested_by'],
        $titles[$action],
        $messages[$action],
        'request_status',
        $requestId
    );
}

    $conn->commit();
    jsonResponse(['success'=>true,'message'=>$message]);
} catch (Throwable $ex) {
    if ($conn->inTransaction()) $conn->rollBack();
    error_log($ex->getMessage());
    jsonResponse(['success'=>false,'message'=>$ex instanceof PDOException ? 'Database operation failed.' : $ex->getMessage()], 409);
}
}
