<?php

return [

    /*
    | The guard with the session of the page where a person logs in.
    */

    'guard' => 'web',

    /*
    |--------------------------------------------------------------------------
    | Keys
    |--------------------------------------------------------------------------
    |
    | One pair signs the tokens of every tenant. Without these values Passport
    | reads the files that `php artisan passport:keys` writes in the folder
    | "storage", which are only for a local environment.
    |
    */

    'private_key' => env('PASSPORT_PRIVATE_KEY'),

    'public_key' => env('PASSPORT_PUBLIC_KEY'),

    /*
    | Always the default connection, which inside a tenant is the one of the
    | tenant. The environment cannot name another one, because a fixed connection
    | would accept the token of a tenant in every other.
    */

    'connection' => null,

    /*
    |--------------------------------------------------------------------------
    | Lifetimes
    |--------------------------------------------------------------------------
    |
    | How long a token is valid. The one of access is short because it is sent in
    | every request. The refresh token is replaced each time it is used.
    |
    */

    'access_token_minutes' => 30,

    'refresh_token_days' => 30,

];
