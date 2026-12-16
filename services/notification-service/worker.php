<?php
require_once __DIR__ . '/../../config/database.php';
while (true) {
    $conn = null;
    try {
        $conn = (new Database())->connect('blood_db');
        $conn->beginTransaction();
        $event = $conn->query('SELECT * FROM notification_outbox WHERE delivered_at IS NULL ORDER BY event_id LIMIT 1 FOR UPDATE')->fetch();
        if ($event) {
            $stmt = $conn->prepare('INSERT INTO notifications_db.notifications (user_id,title,message,notification_type,reference_id) VALUES (?,?,?,?,?)');
            $stmt->execute([$event['user_id'],$event['title'],$event['message'],$event['notification_type'],$event['reference_id']]);
            $stmt = $conn->prepare('UPDATE notification_outbox SET delivered_at=NOW() WHERE event_id=?');
            $stmt->execute([$event['event_id']]);
        }
        $conn->commit();
        if (!$event) sleep(2);
    } catch (Throwable $ex) {
        if ($conn && $conn->inTransaction()) $conn->rollBack();
        error_log('Outbox worker: '.$ex->getMessage());
        sleep(5);
    }
}
