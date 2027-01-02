<?php

return [
    'library_id' => trim((string) env('BUNNY_LIBRARY_ID', '')),
    'api_key' => (string) env('BUNNY_API_KEY', ''),
    'token_key' => (string) env('BUNNY_TOKEN_KEY', ''),

    'api_base_url' => rtrim((string) env('BUNNY_API_BASE_URL', 'https://video.bunnycdn.com'), '/'),
    'tus_endpoint' => (string) env('BUNNY_TUS_ENDPOINT', 'https://video.bunnycdn.com/tusupload'),
    'embed_base_url' => rtrim((string) env('BUNNY_EMBED_BASE_URL', 'https://iframe.mediadelivery.net/embed'), '/'),

    'upload_signature_ttl' => (int) env('BUNNY_UPLOAD_SIGNATURE_TTL', 3600),
    'embed_token_ttl' => (int) env('BUNNY_EMBED_TOKEN_TTL', 10800),
    'timeout' => (int) env('BUNNY_HTTP_TIMEOUT', 15),
];
