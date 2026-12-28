<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS)
    |--------------------------------------------------------------------------
    |
    | The portal calls the API and the endpoint of the tokens from its own
    | origin. The pages of a tenant are not here: the browser opens them.
    |
    */

    'paths' => ['api/*', 'tenants/*/oauth/token'],

    'allowed_methods' => ['*'],

    // Without a value no other origin is allowed.
    'allowed_origins' => array_values(array_filter(array_map(trim(...), explode(',', (string) env('PORTAL_ORIGINS'))))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // The token goes in a header: the portal sends no cookie.
    'supports_credentials' => false,

];
