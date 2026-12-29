<?php

return [
    'turnstile' => [
        'site_key' => (string) env('TURNSTILE_SITE_KEY', ''),
        'secret_key' => (string) env('TURNSTILE_SECRET_KEY', ''),
    ],

    'admin' => [
        'path' => trim((string) (env('ADMIN_PATH') ?: 'admin'), '/'),
        'username' => (string) env('ADMIN_USERNAME', ''),
        'password_hash' => (string) env('ADMIN_PASSWORD_HASH', ''),
    ],

    'operator' => [
        'path' => trim((string) (env('OPERATOR_PATH') ?: 'operator'), '/'),
    ],
];
