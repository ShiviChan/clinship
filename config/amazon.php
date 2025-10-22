<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Amazon Selling Partner API Credentials
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for the Amazon SP-API.
    | It's best practice to load these from your .env file.
    |
    */

    'refresh_token' => env('AMAZON_REFRESH_TOKEN'),
    'client_id'     => env('AMAZON_CLIENT_ID'),
    'client_secret' => env('AMAZON_CLIENT_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | Amazon API Rate Limiting & Retry Configuration
    |--------------------------------------------------------------------------
    |
    | These settings control how the application handles Amazon API rate limits
    | and retry mechanisms to ensure reliable API communication.
    |
    */

    'rate_limiting' => [
        'max_requests_per_second' => env('AMAZON_MAX_TPS', 50),
        'safety_margin' => env('AMAZON_SAFETY_MARGIN', 2),
        'base_sleep_time_ms' => env('AMAZON_BASE_SLEEP_MS', 100),
    ],

    'retry_settings' => [
        'max_retries' => env('AMAZON_MAX_RETRIES', 3),
        'max_rate_limit_retries' => env('AMAZON_MAX_RATE_LIMIT_RETRIES', 5),
        'backoff_multiplier' => env('AMAZON_BACKOFF_MULTIPLIER', 2),
        'max_backoff_seconds' => env('AMAZON_MAX_BACKOFF_SECONDS', 5),
        'jitter_percentage' => env('AMAZON_JITTER_PERCENTAGE', 10),
    ],

    'api_timeouts' => [
        // Increased from 10 to 15 to handle slow DNS resolution
        // DNS resolution can take 5-10 seconds in some cases
        'connect_timeout' => env('AMAZON_CONNECT_TIMEOUT', 15),
        'request_timeout' => env('AMAZON_REQUEST_TIMEOUT', 30),
        'token_refresh_timeout' => env('AMAZON_TOKEN_TIMEOUT', 30),
    ],
];
