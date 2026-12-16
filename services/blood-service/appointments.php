<?php

function handleAppointments($conn, $path)
{
    if (!in_array($path, [
        '/appointments',
        '/appointments/cancel'
    ], true)) {
        return;
    }

    $method = $_SERVER['REQUEST_METHOD'];

    if ($path === '/appointments/cancel') {
        requireMethod('PUT');
    } else {
        requireMethod(['GET', 'POST']);
    }

    $data = $method === 'GET'
        ? $_GET
        : readJsonBody();

    $actorId = filter_var(
        $data['actor_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    if (!$actorId || $actorId <= 0) {
        jsonResponse([
            'success' => false,
            'message' => 'Invalid user ID'
        ], 400);
    }

    if ($method !== 'GET') {
        $conn->beginTransaction();
    }

    // Verify donor account

    $sql = "SELECT d.donor_id
            FROM users_db.donors d
            JOIN users_db.users u
                ON d.user_id = u.user_id
            JOIN users_db.roles r
                ON u.role_id = r.role_id
            WHERE u.user_id = ?
            AND u.status = 'active'
            AND r.role_name = 'Donor'";

    if ($method !== 'GET') {
        $sql .= " FOR UPDATE";
    }

    $stmt = $conn->prepare($sql);

    $stmt->execute([$actorId]);

    $donor = $stmt->fetch();

    if (!$donor) {
        appointmentError(
            $conn,
            'Access denied',
            403
        );
    }

    $donorId = (int)$donor['donor_id'];

    // GET: List appointments

    if (
        $path === '/appointments' &&
        $method === 'GET'
    ) {
        $stmt = $conn->prepare(
            "SELECT appointment_id,
                    bank_id,
                    appointment_date,
                    appointment_time,
                    status,
                    notes
             FROM appointments
             WHERE donor_id = ?
             ORDER BY appointment_date DESC,
                      appointment_time DESC"
        );

        $stmt->execute([$donorId]);

        jsonResponse([
            'success' => true,
            'data' => $stmt->fetchAll()
        ]);
    }

    // POST: Book appointment

    if (
        $path === '/appointments' &&
        $method === 'POST'
    ) {
        $bankId = filter_var(
            $data['bank_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $date = $data['appointment_date'] ?? '';
        $time = $data['appointment_time'] ?? '';

        $notes = $data['notes'] ?? '';

        if (
            !$bankId ||
            $bankId <= 0 ||
            !is_string($date) ||
            !is_string($time) ||
            !is_string($notes) ||
            strlen($notes) > 1000 ||
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ||
            !preg_match('/^\d{2}:\d{2}$/', $time)
        ) {
            appointmentError(
                $conn,
                'Invalid appointment data',
                400
            );
        }

        $timezone = new DateTimeZone('Asia/Amman');

        $appointment = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i',
            $date . ' ' . $time,
            $timezone
        );

        $now = new DateTimeImmutable(
            'now',
            $timezone
        );

        if (
            !$appointment ||
            $appointment->format('Y-m-d H:i')
                !== $date . ' ' . $time ||
            $appointment <= $now
        ) {
            appointmentError(
                $conn,
                'Appointment must be in the future',
                400
            );
        }

        // Check blood bank

        $stmt = $conn->prepare(
            "SELECT bank_id
             FROM users_db.blood_banks
             WHERE bank_id = ?
             AND status = 'active'"
        );

        $stmt->execute([$bankId]);

        if (!$stmt->fetch()) {
            appointmentError(
                $conn,
                'Blood bank not available',
                404
            );
        }

        // Prevent duplicate booking

        $stmt = $conn->prepare(
            "SELECT appointment_id
             FROM appointments
             WHERE donor_id = ?
             AND appointment_date = ?
             AND appointment_time = ?
             AND status IN (
                 'pending',
                 'confirmed'
             )
             LIMIT 1"
        );

        $stmt->execute([
            $donorId,
            $date,
            $time
        ]);

        if ($stmt->fetch()) {
            appointmentError(
                $conn,
                'Appointment already exists',
                409
            );
        }

        // Insert appointment

        $stmt = $conn->prepare(
            "INSERT INTO appointments
            (
                donor_id,
                bank_id,
                appointment_date,
                appointment_time,
                status,
                notes
            )
            VALUES (?, ?, ?, ?, 'pending', ?)"
        );

        $stmt->execute([
            $donorId,
            $bankId,
            $date,
            $time,
            trim($notes)
        ]);

        $appointmentId = (int)$conn->lastInsertId();

        $conn->commit();

        jsonResponse([
            'success' => true,
            'message' => 'Appointment booked successfully',
            'data' => [
                'appointment_id' => $appointmentId,
                'status' => 'pending'
            ]
        ], 201);
    }

    // PUT: Cancel appointment

    if ($path === '/appointments/cancel') {

        $appointmentId = filter_var(
            $data['appointment_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if (!$appointmentId || $appointmentId <= 0) {
            appointmentError(
                $conn,
                'Invalid appointment ID',
                400
            );
        }

        $stmt = $conn->prepare(
            "UPDATE appointments
             SET status = 'cancelled'
             WHERE appointment_id = ?
             AND donor_id = ?
             AND status IN ('pending', 'confirmed')"
        );

        $stmt->execute([
            $appointmentId,
            $donorId
        ]);

        if ($stmt->rowCount() === 0) {
            appointmentError(
                $conn,
                'Appointment cannot be cancelled',
                409
            );
        }

        $conn->commit();

        jsonResponse([
            'success' => true,
            'message' => 'Appointment cancelled'
        ]);
    }
}

function appointmentError(
    $conn,
    $message,
    $status
) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    jsonResponse([
        'success' => false,
        'message' => $message
    ], $status);
}
