<?php
require_once __DIR__ . '/api_config.php';

function apiRequest(
    $method,
    $endpoint,
    $data = null
) {
    $method = strtoupper($method);


    $allowedRoutes = [

        'GET' => [
            '/users/list',
            '/users/donors',
            '/blood/appointments'
        ],

        'POST' => [
            '/blood/appointments',
            '/blood/donations',
            '/requests/create',
            '/notifications/create'
        ],

        'PUT' => [
            '/users/status',
            '/blood/appointments/cancel',
            '/requests/status',
            '/notifications/read'
        ]
    ];

    if (
        !isset($allowedRoutes[$method]) ||
        !in_array(
            $endpoint,
            $allowedRoutes[$method],
            true
        )
    ) {
        return [
            'success' => false,
            'message' => 'Invalid API route'
        ];
    }

    if (INTERNAL_API_KEY === '') {
        return [
            'success' => false,
            'message' => 'API key is not configured'
        ];
    }

    $headers = [
        'Accept: application/json',
        'Content-Type: application/json',
        'X-API-Key: ' . INTERNAL_API_KEY,
        'Connection: close'
    ];

    $options = [
        'method' => $method,
        'header' => $headers,
        'timeout' => 10,
        'ignore_errors' => true,
        'follow_location' => 0,
        'max_redirects' => 0
    ];

    $url = API_GATEWAY . $endpoint;

    if ($method === 'GET' && $data !== null) {
        $url .= '?' . http_build_query($data);
        $data = null;
    }

    if ($data !== null) {
        $json = json_encode($data);

        if ($json === false) {
            return [
                'success' => false,
                'message' => 'Invalid request data'
            ];
        }

        $options['content'] = $json;
    }

    $context = stream_context_create([
        'http' => $options
    ]);

    if (function_exists('http_clear_last_response_headers')) { http_clear_last_response_headers(); }

    $response = @file_get_contents(
        $url,
        false,
        $context
    );

    if ($response === false) {
        return [
            'success' => false,
            'message' => 'Gateway unavailable'
        ];
    }

    $status = 0;

    foreach (
        (function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : ($http_response_header ?? [])) ?? []
        as $header
    ) {
        if (
            preg_match(
                '/^HTTP\/\S+\s+(\d{3})/',
                $header,
                $matches
            )
        ) {
            $status = (int) $matches[1];
        }
    }

    $result = json_decode($response, true);

    if (!is_array($result)) {
        return [
            'success' => false,
            'message' => 'Invalid API response'
        ];
    }

    if ($status < 200 || $status >= 300) {
        return [
            'success' => false,
            'message' => $result['message']
                ?? 'API request failed'
        ];
    }

    return $result;
}
