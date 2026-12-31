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

    'master' => [
        'path' => trim((string) (env('MASTER_PATH') ?: 'master'), '/'),
    ],

    'exam' => [
        'duration_minutes' => 100,
        'deadline_grace_seconds' => 5,
        'heartbeat_interval_seconds' => 15,
        'max_idle_gap_seconds' => 60,
    ],

    'report' => [
        'min_participants_for_average' => 10,
        'peer_average_cache_seconds' => 600,
        'target_seconds_per_question' => 54,
        'slow_question_seconds' => 90,
        'low_accuracy_threshold_percent' => 60.0,
        'low_tkp_avg_threshold' => 3.5,
        'many_slow_questions_threshold' => 5,
        'many_empty_questions_threshold' => 5,
    ],
];
