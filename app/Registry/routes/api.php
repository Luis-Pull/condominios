<?php

use App\Registry\Http\Controllers\BuildingController;
use App\Registry\Http\Controllers\CommonAreaController;
use App\Registry\Http\Controllers\UnitController;
use Illuminate\Support\Facades\Route;

/*
| Under /api/tenants/{tenant}/registry, in the database of that tenant.
|
| Every route declares its permission in the condominium of the path: SitePolicy::view to read, or UnitPolicy::view
| for one unit, and registry.manage, which RegistryServiceProvider defines, to write.
|
| An id has at most 18 digits: PostgreSQL rejects, with an error, one that does not fit in a bigint.
*/

// Scoped: a building is found only under its own site.
Route::apiResource('sites.buildings', BuildingController::class)
    ->scoped()
    ->where(['site' => '[0-9]{1,18}', 'building' => '[0-9]{1,18}'])
    ->middlewareFor(['index', 'show'], 'can:view,site')
    ->middlewareFor(['store', 'update', 'destroy'], 'can:registry.manage,site');

// Scoped: a common area is found only under its own site.
Route::apiResource('sites.common-areas', CommonAreaController::class)
    ->scoped()
    ->where(['site' => '[0-9]{1,18}', 'common_area' => '[0-9]{1,18}'])
    ->middlewareFor(['index', 'show'], 'can:view,site')
    ->middlewareFor(['store', 'update', 'destroy'], 'can:registry.manage,site');

// Scoped too. Whoever enters the condominium lists only the units that they may see, so to open one has its own permission.
Route::apiResource('sites.units', UnitController::class)
    ->scoped()
    ->where(['site' => '[0-9]{1,18}', 'unit' => '[0-9]{1,18}'])
    ->middlewareFor('index', 'can:view,site')
    ->middlewareFor('show', 'can:view,unit')
    ->middlewareFor(['store', 'update', 'destroy'], 'can:registry.manage,site');
