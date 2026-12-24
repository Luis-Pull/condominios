<?php

use App\Providers\AppServiceProvider;
use App\Swagger\SwaggerServiceProvider;
use App\Tenancy\TenancyServiceProvider;

return [
    AppServiceProvider::class,
    SwaggerServiceProvider::class,
    TenancyServiceProvider::class,
];
