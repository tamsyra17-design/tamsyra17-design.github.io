<?php

// Browser cross-origin access to the API. The storefront renders on the
// server (those fetches ignore CORS), but checkout, login and the rental
// quote post from the customer's browser, so every address the storefront
// is opened at must be listed — with and without "www.", or checkout fails
// there with a connection error. Credentials stay off because the API
// authenticates with bearer tokens, not cookies.

$origins = array_values(array_filter(array_map(
    'trim',
    explode(',', (string) env('CORS_ALLOWED_ORIGINS', implode(',', [
        'https://aleiz.qzz.io',
        'https://www.aleiz.qzz.io',
        'https://aleizom.com',
        'https://www.aleizom.com',
    ]))),
)));

if (env('APP_ENV') === 'local') {
    $origins = array_merge($origins, ['http://localhost:3000', 'http://localhost:3001']);
}

return [

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => $origins,

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Accept', 'Authorization', 'Content-Type', 'X-Requested-With'],

    'exposed_headers' => [],

    'max_age' => 3600,

    'supports_credentials' => false,

];
