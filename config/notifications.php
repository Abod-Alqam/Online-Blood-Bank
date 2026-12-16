<?php

require_once __DIR__ . '/database.php';

function sendNotification(
    $userId,
    $title,
    $message,
    $type = 'system',
    $referenceId = null
) {
    try {

        $database = new Database();

        $conn = $database->connect('notifications_db');

        $stmt = $conn->prepare(
            "INSERT INTO notifications
            (
                user_id,
                title,
                message,
                notification_type,
                reference_id
            )
            VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $userId,
            $title,
            $message,
            $type,
            $referenceId
        ]);

        return true;

    } catch (Throwable $ex) {

        error_log($ex->getMessage());

        return false;
    }
}

function countUnreadNotifications($userId)
{
    try {

        $database = new Database();

        $conn = $database->connect('notifications_db');

        $stmt = $conn->prepare(
            "SELECT COUNT(*)
             FROM notifications
             WHERE user_id = ?
             AND is_read = 0"
        );

        $stmt->execute([$userId]);

        return (int)$stmt->fetchColumn();

    } catch (Throwable $ex) {

        error_log($ex->getMessage());

        return null;
    }
}
