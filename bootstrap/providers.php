<?php

use App\FeatureFlags\FeatureFlagsServiceProvider;
use App\OrgUnits\OrgUnitsServiceProvider;
use App\Providers\AppServiceProvider;
use App\Swagger\SwaggerServiceProvider;
use App\Tenancy\TenancyServiceProvider;

return [
    AppServiceProvider::class,
    FeatureFlagsServiceProvider::class,
    OrgUnitsServiceProvider::class,
    SwaggerServiceProvider::class,
    TenancyServiceProvider::class,
];
