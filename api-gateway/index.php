<?php
require_once __DIR__ . '/../config/api_response.php';

$method = $_SERVER['REQUEST_METHOD'];
$path = apiPath();

if ($path === '/health') {

    requireGet();

    jsonResponse([
        'success' => true,
        'service' => 'API Gateway',
        'status' => 'online'
    ]);
}

$routes = [
    '/requests/status' => ['PUT', 'requests', '/status'],

    '/blood/appointments' =>
        [['GET', 'POST'], 'blood', '/appointments'],

    '/blood/appointments/cancel' =>
        ['PUT', 'blood', '/appointments/cancel'],

    '/users/health' =>
        ['GET', 'users', '/health'],

    '/users/summary' =>
        ['GET', 'users', '/summary'],

    '/users/list' =>
        ['GET', 'users', '/list'],

    '/users/donors' =>
        ['GET', 'users', '/donors'],

    '/users/status' =>
        ['PUT', 'users', '/status'],

    '/blood/health' =>
        ['GET', 'blood', '/health'],

    '/blood/summary' =>
        ['GET', 'blood', '/summary'],

    '/blood/inventory' =>
        ['GET', 'blood', '/inventory'],

    '/requests/health' =>
        ['GET', 'requests', '/health'],

    '/requests/summary' =>
        ['GET', 'requests', '/summary'],

    '/notifications/health' =>
        ['GET', 'notifications', '/health'],

    '/notifications/summary' =>
        ['GET', 'notifications', '/summary']

];

if (!isset($routes[$path])) {

    jsonResponse([
        'success' => false,
        'message' => 'Route not found'
    ], 404);
}

[$allowedMethod, $service, $endpoint] =
    $routes[$path];

requireMethod($allowedMethod);

if ($endpoint !== '/health') {
    requireApiKey();
}

if (!function_exists('curl_init')) {

    jsonResponse([
        'success' => false,
        'message' => 'PHP cURL is not enabled'
    ], 500);
}

$url = SERVICES[$service] . $endpoint;
if ($method === 'GET' && $path === '/blood/appointments') {
    $url .= '?' . http_build_query([
        'actor_id' => $_GET['actor_id'] ?? ''
    ]);
}

$headers = [
    'Accept: application/json',
    'X-API-Key: ' . INTERNAL_API_KEY
];

$options = [

    CURLOPT_RETURNTRANSFER => true,

    CURLOPT_CONNECTTIMEOUT => 2,

    CURLOPT_TIMEOUT => 5,

    CURLOPT_FOLLOWLOCATION => false,

    CURLOPT_CUSTOMREQUEST => $method

];

if (in_array($method, ['POST', 'PUT'], true)) {

    $body = readJsonBody();

    $headers[] = 'Content-Type: application/json';

    $options[CURLOPT_POSTFIELDS] =
        json_encode($body);
}

$options[CURLOPT_HTTPHEADER] = $headers;

$ch = curl_init($url);

curl_setopt_array($ch, $options);

$response = curl_exec($ch);

$status = curl_getinfo(
    $ch,
    CURLINFO_HTTP_CODE
);

if ($response === false) {

    error_log(curl_error($ch));

    jsonResponse([
        'success' => false,
        'service' => $service,
        'message' => 'Service unavailable'
    ], 503);
}

$data = json_decode($response, true);

if (!is_array($data)) {

    jsonResponse([
        'success' => false,
        'message' => 'Invalid service response'
    ], 502);
}

jsonResponse(
    $data,
    $status >= 200 && $status <= 599
    ? $status : 502
);
