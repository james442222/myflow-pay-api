<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Frontend
    |--------------------------------------------------------------------------
    |
    | Base URL of the merchant dashboard / checkout front-end. Used to build
    | hosted payment link URLs and the links embedded in transactional email.
    |
    */

    'frontend_url' => env('FRONTEND_URL', 'http://localhost:3000'),

    /*
    |--------------------------------------------------------------------------
    | Commission
    |--------------------------------------------------------------------------
    |
    | Platform fee applied to every collected payment. It is computed once, at
    | payment creation, and persisted on the payment row so historical
    | reporting is never affected by a later change of this value.
    |
    */

    'commission_rate' => (float) env('MYFLOWPAY_COMMISSION_RATE', 0.035),

    /*
    |--------------------------------------------------------------------------
    | Minimum payment amount, per currency
    |--------------------------------------------------------------------------
    */

    'minimum_amounts' => [
        'USD' => 0.1,
        'default' => 100,
    ],

    /*
    |--------------------------------------------------------------------------
    | Storage
    |--------------------------------------------------------------------------
    |
    | Disks used for merchant uploads. Digital products must never live on a
    | publicly readable disk: they are streamed by the API only after the
    | matching payment has been verified.
    |
    */

    'disks' => [
        'public' => env('MYFLOWPAY_PUBLIC_DISK', 'public'),
        'digital' => env('MYFLOWPAY_DIGITAL_DISK', 'local'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Password reset
    |--------------------------------------------------------------------------
    */

    'password_reset_ttl' => (int) env('MYFLOWPAY_PASSWORD_RESET_TTL', 60),

];
