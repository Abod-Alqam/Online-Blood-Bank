<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/database.php';

requireRole('Hospital');

$database = new Database();

$usersConn = $database->connect('users_db');

$bloodConn = $database->connect('blood_db');

$requestConn = $database->connect('requests_db');

$stmt = $usersConn->prepare(
    "SELECT *
     FROM hospitals
     WHERE user_id = ?
     AND status = 'active'"
);

$stmt->execute([$_SESSION['user_id']]);

$hospital = $stmt->fetch();

if (!$hospital) {

    http_response_code(403);

    exit('Hospital account is not active.');
}

$hospitalId = (int)$hospital['hospital_id'];

$userId = (int)$_SESSION['user_id'];
