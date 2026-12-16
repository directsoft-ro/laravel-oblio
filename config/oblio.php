<?php

declare(strict_types=1);

return [

    /*
    | Driver: "oblio" (real API), "log" (logs requests) or "null" (no-op).
    */
    'driver' => env('OBLIO_DRIVER', 'oblio'),

    'base_uri' => env('OBLIO_BASE_URI', 'https://www.oblio.eu/api'),

    /*
    | client_id is the e-mail you log in with, client_secret is found in
    | Oblio > Setari > Date Cont.
    */
    'client_id' => env('OBLIO_CLIENT_ID'),

    'client_secret' => env('OBLIO_CLIENT_SECRET'),

    /*
    | Default company CIF used when a method is called without one.
    */
    'cif' => env('OBLIO_CIF'),

    'timeout' => env('OBLIO_TIMEOUT', 30),

    /*
    | Retries on HTTP 429 and connection errors. "times" is the total number
    | of attempts. Document creation is only retried when it carries an
    | idempotencyKey, so retries never create duplicates.
    */
    'retry' => [
        'times' => env('OBLIO_RETRY_TIMES', 3),
        'sleep_ms' => env('OBLIO_RETRY_SLEEP_MS', 1000),
    ],

    /*
    | Automatic tokens: when client_id and client_secret are set, tokens are
    | cached in this cache store (null = default) and renewed "leeway"
    | seconds before they expire.
    */
    'token' => [
        'cache_store' => env('OBLIO_TOKEN_CACHE_STORE'),
        'leeway' => env('OBLIO_TOKEN_LEEWAY', 60),
    ],

    'http_user_agent' => env('OBLIO_HTTP_USER_AGENT'),
];
