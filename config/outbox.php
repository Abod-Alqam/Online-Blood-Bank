<?php
// Durable event written in the same transaction as the request update.
function queueNotification(PDO $conn, $userId, $title, $message, $type, $referenceId) {
    $stmt = $conn->prepare('INSERT INTO blood_db.notification_outbox (user_id,title,message,notification_type,reference_id) VALUES (?,?,?,?,?)');
    $stmt->execute([$userId,$title,$message,$type,$referenceId]);
}
