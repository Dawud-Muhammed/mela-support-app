<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Dedicated Staff Sign-In Path
    |--------------------------------------------------------------------------
    |
    | Staff sign-in is intentionally unlisted from the public homepage and
    | served at a configurable path with X-Robots-Tag: noindex headers.
    |
    */
    'staff_login_path' => trim((string) env('STAFF_LOGIN_PATH', 'union/access'), '/') ?: 'union/access',

    'bootstrap' => [
        'union_email' => env('UNION_BOOTSTRAP_EMAIL'),
        'union_name' => env('UNION_BOOTSTRAP_NAME', 'BiT Union Lead'),
        'union_password' => env('UNION_BOOTSTRAP_PASSWORD'),

        'oversight_email' => env('OVERSIGHT_BOOTSTRAP_EMAIL'),
        'oversight_name' => env('OVERSIGHT_BOOTSTRAP_NAME', 'BiT Independent Oversight'),
        'oversight_password' => env('OVERSIGHT_BOOTSTRAP_PASSWORD'),
    ],
];
