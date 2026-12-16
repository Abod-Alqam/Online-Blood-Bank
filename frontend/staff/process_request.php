<?php
require_once __DIR__ . '/../../config/staff.php';
require_once __DIR__ . '/../../config/api_request.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? '')) { http_response_code(403); exit('Invalid request.'); }
$id = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) { http_response_code(400); exit('Invalid request ID.'); }
$result = apiRequest('PUT','/requests/status',['actor_id'=>$staffId,'request_id'=>$id,'action'=>$_POST['action'] ?? '', 'reason'=>$_POST['reason'] ?? '']);
$_SESSION['request_message'] = $result['message'] ?? 'Request processed.';
header('Location: request_details.php?id='.$id); exit;
