<?php

declare(strict_types=1);

return [

    /**
     * Driver used by the Oblio facade and container binding.
     *
     * - "oblio": calls the real Oblio API.
     * - "log": logs each request (personal data redacted) instead of sending it.
     * - "null": sends nothing and returns empty responses.
     *
     * An empty value falls back to "null"; an unknown name throws an
     * InvalidArgumentException. Oblio::fake() switches the driver to "fake"
     * in tests.
     *
     * Env: OBLIO_DRIVER. Default: "oblio".
     */
    'driver' => env('OBLIO_DRIVER', 'oblio'),

    /**
     * Base URL of the Oblio API. A trailing slash is trimmed. An empty value
     * throws an exception on the first request.
     *
     * Env: OBLIO_BASE_URI. Default: "https://www.oblio.eu/api".
     */
    'base_uri' => env('OBLIO_BASE_URI', 'https://www.oblio.eu/api'),

    /**
     * Client ID used for automatic token retrieval: the e-mail address you
     * log in to Oblio with.
     *
     * Env: OBLIO_CLIENT_ID.
     */
    'client_id' => env('OBLIO_CLIENT_ID'),

    /**
     * Client secret used for automatic token retrieval. Find it in
     * Oblio > Setari > Date Cont.
     *
     * Without client_id and client_secret, pass credentials per call with
     * Oblio::withCredentials() or a token with Oblio::withToken().
     *
     * Env: OBLIO_CLIENT_SECRET.
     */
    'client_secret' => env('OBLIO_CLIENT_SECRET'),

    /**
     * Default company CIF, used when a method is called without one. Also the
     * default for the --cif option of the oblio:webhooks:create command.
     *
     * Env: OBLIO_CIF.
     */
    'cif' => env('OBLIO_CIF'),

    /**
     * Timeout for each HTTP request, in seconds. A non-numeric value falls
     * back to 30.
     *
     * Env: OBLIO_TIMEOUT. Default: 30.
     */
    'timeout' => env('OBLIO_TIMEOUT', 30),

    /*
    | Retries on HTTP 429 and connection errors. "times" is the total number
    | of attempts. Reads, edits and cancel/restore are retried. Document
    | creation, collect, delete, e-invoice sending and webhook changes are
    | only retried when they carry an idempotencyKey, so retries never
    | create duplicates.
    */
    'retry' => [

        /**
         * Total number of attempts, including the first request. A value of 1
         * or less disables retries.
         *
         * Env: OBLIO_RETRY_TIMES. Default: 3.
         */
        'times' => env('OBLIO_RETRY_TIMES', 3),

        /**
         * Pause between attempts, in milliseconds.
         *
         * Env: OBLIO_RETRY_SLEEP_MS. Default: 1000.
         */
        'sleep_ms' => env('OBLIO_RETRY_SLEEP_MS', 1000),
    ],

    /*
    | Automatic tokens: when client_id and client_secret are set, tokens are
    | cached in this cache store (null = default) and renewed "leeway"
    | seconds before they expire.
    */
    'token' => [

        /**
         * Name of the Laravel cache store used to cache access tokens. Null
         * uses the default cache store.
         *
         * Env: OBLIO_TOKEN_CACHE_STORE. Default: null.
         */
        'cache_store' => env('OBLIO_TOKEN_CACHE_STORE'),

        /**
         * Seconds before a token's expiry at which it is renewed, so a request
         * never goes out with a token that is about to expire.
         *
         * Env: OBLIO_TOKEN_LEEWAY. Default: 60.
         */
        'leeway' => env('OBLIO_TOKEN_LEEWAY', 60),
    ],

    /**
     * Optional User-Agent header sent with every API request. Null or empty
     * keeps the Laravel HTTP client default.
     *
     * Env: OBLIO_HTTP_USER_AGENT. Default: null.
     */
    'http_user_agent' => env('OBLIO_HTTP_USER_AGENT'),

    /*
    | Redaction for the "log" driver. Each list replaces the default one, so
    | copy the defaults below when you only want to add a key.
    */
    'log' => [

        /**
         * Payload keys whose value is logged as "[redacted]", at any depth.
         *
         * Default: personal data and credentials.
         */
        'redact' => [
            'email',
            'phone',
            'iban',
            'contact',
            'address',
            'api_key',
            'client_secret',
            'issuerId',
            'deputyIdentityCard',
        ],

        /**
         * Payload keys holding an array whose every value is logged as
         * "[redacted]", while the inner keys stay visible.
         *
         * Default: ["client"].
         */
        'redact_groups' => ['client'],
    ],
];
