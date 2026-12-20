<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default admin account (seeded once)
    |--------------------------------------------------------------------------
    |
    | Set MANAGER_ADMIN_EMAIL and MANAGER_ADMIN_PASSWORD in .env before the first deploy
    | (no defaults here, so no password ends up in the repository), then change the
    | password from the manager profile page after signing in.
    |
    */

    'admin' => [
        'name' => env('MANAGER_ADMIN_NAME', 'Admin'),
        'email' => env('MANAGER_ADMIN_EMAIL'),
        'password' => env('MANAGER_ADMIN_PASSWORD'),
    ],

];
