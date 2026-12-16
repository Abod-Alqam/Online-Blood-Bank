<?php

require_once __DIR__ . '/api_config.php';

function apiGet($endpoint)
{
    $allowedEndpoints = [

        '/health',

        '/users/health',
        '/users/summary',

        '/blood/health',
        '/blood/summary',
        '/blood/inventory',

        '/requests/health',
        '/requests/summary',

        '/notifications/health',
        '/notifications/summary'

    ];

    if (!in_array(
        $endpoint,
        $allowedEndpoints,
        true
    )) {
        return [
            'success' => false,
            'message' => 'Invalid endpoint'
        ];
    }

    if (!ini_get('allow_url_fopen')) {
        return [
            'success' => false,
            'message' => 'allow_url_fopen is disabled'
        ];
    }

    $url = API_GATEWAY . $endpoint;

    $context = stream_context_create([
        'http' => [

            'method' => 'GET',

            'header' => [
                'Accept: application/json',
                'X-API-Key: ' . INTERNAL_API_KEY,
                'Connection: close'
            ],

            'timeout' => 7,

            'ignore_errors' => true,

            'follow_location' => 0,

            'max_redirects' => 0

        ]
    ]);

    if (function_exists('http_clear_last_response_headers')) {
        if (function_exists('http_clear_last_response_headers')) { http_clear_last_response_headers(); }
    }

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

    $headers = (function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : ($http_response_header ?? [])) ?? [];

    $status = 0;

    foreach ($headers as $header) {

        if (preg_match(
            '/^HTTP\/\S+\s+(\d{3})/',
            $header,
            $matches
        )) {
            $status = (int)$matches[1];
        }
    }

    $data = json_decode($response, true);

    if (!is_array($data)) {
        return [
            'success' => false,
            'message' => 'Invalid API response'
        ];
    }

    if ($status !== 200) {
        return [
            'success' => false,
            'message' => $data['message']
                ?? 'API request failed'
        ];
    }

    return $data;
}
