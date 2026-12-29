<?php

return [
    'base_url' => rtrim((string) env('PAYCRAFT_BASE_URL', 'https://paysandbox.craftivelabs.com'), '/'),
    'api_key' => env('PAYCRAFT_API_KEY'),
    'webhook_secret' => env('PAYCRAFT_WEBHOOK_SECRET'),

    /*
    | Nama HTTP header tanda tangan webhook belum disebutkan eksplisit oleh Paycraft.
    | Isi melalui .env setelah dikonfirmasi (mis. X-Signature).
    | Jika kosong, verifikasi webhook akan gagal aman dan tidak membuka akses.
    */
    'webhook_signature_header' => env('PAYCRAFT_WEBHOOK_SIGNATURE_HEADER'),

    'paid_statuses' => array_values(array_filter(array_map(
        static fn (string $status): string => strtolower(trim($status)),
        explode(',', (string) env('PAYCRAFT_PAID_STATUSES', 'paid,completed')),
    ))),

    'enabled_methods' => array_values(array_filter(array_map(
        static fn (string $method): string => strtolower(trim($method)),
        explode(',', (string) env('PAYCRAFT_ENABLED_METHODS', 'qris')),
    ))),

    'timeout' => (int) env('PAYCRAFT_TIMEOUT', 15),
    'connect_timeout' => (int) env('PAYCRAFT_CONNECT_TIMEOUT', 5),
    'payment_methods_cache_ttl' => (int) env('PAYCRAFT_METHODS_CACHE_TTL', 600),

    'va_status_endpoint' => env('PAYCRAFT_VA_STATUS_ENDPOINT', '/api/v1/payments/va/{ref}'),
    'qris_status_endpoint' => env('PAYCRAFT_QRIS_STATUS_ENDPOINT', '/api/v1/payments/qris/{ref}'),

    'callback_url_va' => env('PAYCRAFT_CALLBACK_URL_VA'),
    'callback_url_qris' => env('PAYCRAFT_CALLBACK_URL_QRIS'),
];
