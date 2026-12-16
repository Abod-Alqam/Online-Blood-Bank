<?php

define(
    'API_GATEWAY',
    getenv('API_GATEWAY_URL') ?: 'http://127.0.0.1:8000'
);

define('SERVICES', [

    'users' =>
        getenv('USER_SERVICE_URL') ?: 'http://127.0.0.1:8001',

    'blood' =>
        getenv('BLOOD_SERVICE_URL') ?: 'http://127.0.0.1:8002',

    'requests' =>
        getenv('REQUEST_SERVICE_URL') ?: 'http://127.0.0.1:8003',

    'notifications' =>
        getenv('NOTIFICATION_SERVICE_URL') ?: 'http://127.0.0.1:8004'

]);

define(
    'INTERNAL_API_KEY',
    getenv('INTERNAL_API_KEY') ?: ''
);
