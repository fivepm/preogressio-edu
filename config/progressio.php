<?php

return [
    'display_timezone' => (string) env('APP_DISPLAY_TIMEZONE', 'Asia/Jakarta'),

    'turnstile' => [
        'site_key' => (string) env('TURNSTILE_SITE_KEY', ''),
        'secret_key' => (string) env('TURNSTILE_SECRET_KEY', ''),
    ],

    'admin' => [
        'path' => trim((string) (env('ADMIN_PATH') ?: 'admin'), '/'),
        'name' => trim((string) (env('ADMIN_NAME') ?: 'Administrator')),
        'username' => (string) env('ADMIN_USERNAME', ''),
        'password_hash' => (string) env('ADMIN_PASSWORD_HASH', ''),
    ],

    'operator' => [
        'path' => trim((string) (env('OPERATOR_PATH') ?: 'operator'), '/'),
    ],

    'exam' => [
        'duration_minutes' => 100,
        'deadline_grace_seconds' => 5,
        'heartbeat_interval_seconds' => 15,
        'max_idle_gap_seconds' => 60,
    ],
];
