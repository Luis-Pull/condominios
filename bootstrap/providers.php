<?php

use App\Auth\AuthServiceProvider;
use App\Billing\BillingServiceProvider;
use App\Collections\CollectionsServiceProvider;
use App\Documents\DocumentsServiceProvider;
use App\FeatureFlags\FeatureFlagsServiceProvider;
use App\OrgUnits\OrgUnitsServiceProvider;
use App\Providers\AppServiceProvider;
use App\Registry\RegistryServiceProvider;
use App\Swagger\SwaggerServiceProvider;
use App\Tenancy\TenancyServiceProvider;

return [
    AppServiceProvider::class,
    AuthServiceProvider::class,
    BillingServiceProvider::class,
    CollectionsServiceProvider::class,
    DocumentsServiceProvider::class,
    FeatureFlagsServiceProvider::class,
    OrgUnitsServiceProvider::class,
    RegistryServiceProvider::class,
    SwaggerServiceProvider::class,
    TenancyServiceProvider::class,
];
