<?php

return [

    /*
    |--------------------------------------------------------------------------
    | HTTPS
    |--------------------------------------------------------------------------
    | Turn this on in production (APP_FORCE_HTTPS=true). It forces every
    | generated URL (asset(), url()) to use https and sends the HSTS header.
    | Keep it off on a local network, where the API runs over plain http.
    */
    'force_https' => (bool) env('APP_FORCE_HTTPS', false),

    /*
    |--------------------------------------------------------------------------
    | Rate limits (requests per minute)
    |--------------------------------------------------------------------------
    */
    'rate_limits' => [
        'login' => (int) env('RATE_LIMIT_LOGIN', 5),
        'mfa' => (int) env('RATE_LIMIT_MFA', 5),
        'password_reset' => (int) env('RATE_LIMIT_PASSWORD_RESET', 5),
        'register' => (int) env('RATE_LIMIT_REGISTER', 5),
        'contact' => (int) env('RATE_LIMIT_CONTACT', 5),
        'captcha' => (int) env('RATE_LIMIT_CAPTCHA', 30),
    ],

];
