<?php

return [
    /*
    |--------------------------------------------------------------------------
    | OG Hire Frontend Configuration
    |--------------------------------------------------------------------------
    |
    | Single configuration mechanism to enable or disable frontend mock mode.
    | When false, frontend services call real Laravel/API endpoints and never
    | silently fall back to mock data.
    |
    */
    'use_mock' => env('OG_HIRE_MOCK', false),

    'api_base' => env('OG_HIRE_API_BASE', '/api'),

    'display_timezone' => 'Asia/Kolkata',

    'date_format' => 'DD/MM/YYYY',

    'currency_symbol' => '₹',

    /*
    |--------------------------------------------------------------------------
    | Security & Upload Defaults (Owner-Approved)
    |--------------------------------------------------------------------------
    */
    'lockout_max_attempts' => (int) env('OG_HIRE_LOCKOUT_ATTEMPTS', 5),
    'lockout_minutes' => (int) env('OG_HIRE_LOCKOUT_MINUTES', 15),
    'resume_max_size_kb' => (int) env('OG_HIRE_RESUME_MAX_KB', 10240),
];
