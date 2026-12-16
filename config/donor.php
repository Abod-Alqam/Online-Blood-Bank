<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/database.php';

requireRole('Donor');

$database = new Database();

$usersConn = $database->connect('users_db');
$bloodConn = $database->connect('blood_db');

$stmt = $usersConn->prepare(
    "SELECT d.*, u.full_name, u.email, u.phone
     FROM donors d
     JOIN users u ON d.user_id = u.user_id
     WHERE d.user_id = ?"
);

$stmt->execute([$_SESSION['user_id']]);

$donor = $stmt->fetch();

if (!$donor) {
    http_response_code(403);
    exit('Donor profile not found.');
}

$donorId = (int)$donor['donor_id'];