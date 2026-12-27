<?php

use App\FeatureFlags\FeatureFlagsServiceProvider;
use App\OrgUnits\OrgUnitsServiceProvider;
use App\Providers\AppServiceProvider;
use App\Registry\RegistryServiceProvider;
use App\Swagger\SwaggerServiceProvider;
use App\Tenancy\TenancyServiceProvider;

return [
    AppServiceProvider::class,
    FeatureFlagsServiceProvider::class,
    OrgUnitsServiceProvider::class,
    RegistryServiceProvider::class,
    SwaggerServiceProvider::class,
    TenancyServiceProvider::class,
];
