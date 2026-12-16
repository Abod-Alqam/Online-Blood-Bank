<?php
require_once __DIR__ . '/api_config.php';

function jsonResponse($data, $status = 200)
{
    http_response_code($status);

    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE |
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

function apiPath()
{
    return parse_url(
        $_SERVER['REQUEST_URI'],
        PHP_URL_PATH
    );
}

function requireApiKey()
{
    $key = $_SERVER['HTTP_X_API_KEY'] ?? '';

    if (
        INTERNAL_API_KEY === '' ||
        !hash_equals(INTERNAL_API_KEY, $key)
    ) {
        jsonResponse([
            'success' => false,
            'message' => 'Unauthorized'
        ], 401);
    }
}

function requireMethod($methods)
{
    $methods = (array)$methods;

    if (!in_array(
        $_SERVER['REQUEST_METHOD'],
        $methods,
        true
    )) {
        header('Allow: ' . implode(', ', $methods));

        jsonResponse([
            'success' => false,
            'message' => 'Method Not Allowed'
        ], 405);
    }
}

function requireGet()
{
    requireMethod('GET');
}

function readJsonBody()
{
    $contentType = strtolower(
        trim(explode(
            ';',
            $_SERVER['CONTENT_TYPE'] ?? ''
        )[0])
    );

    if ($contentType !== 'application/json') {
        jsonResponse([
            'success' => false,
            'message' => 'JSON content required'
        ], 415);
    }

    $raw = file_get_contents('php://input');

    $data = json_decode($raw, true);

    if (
        json_last_error() !== JSON_ERROR_NONE ||
        !is_array($data)
    ) {
        jsonResponse([
            'success' => false,
            'message' => 'Invalid JSON body'
        ], 400);
    }

    return $data;
}
