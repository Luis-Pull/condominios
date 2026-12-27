<?php

use App\OrgUnits\OrgUnitsServiceProvider;
use App\Providers\AppServiceProvider;
use App\Swagger\SwaggerServiceProvider;
use App\Tenancy\TenancyServiceProvider;

return [
    AppServiceProvider::class,
    OrgUnitsServiceProvider::class,
    SwaggerServiceProvider::class,
    TenancyServiceProvider::class,
];
