<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/database.php';

requireRole('Staff');

$database = new Database();

$usersConn = $database->connect('users_db');
$bloodConn = $database->connect('blood_db');

$stmt = $usersConn->prepare(
    "SELECT * FROM blood_banks
     WHERE user_id = ?
     AND status = 'active'"
);

$stmt->execute([$_SESSION['user_id']]);

$bank = $stmt->fetch();

if (!$bank) {
    http_response_code(403);
    exit("Blood bank account is not active.");
}

$bankId = (int) $bank['bank_id'];
$staffId = (int) $_SESSION['user_id'];