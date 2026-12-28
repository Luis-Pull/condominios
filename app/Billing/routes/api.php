<?php

use App\Billing\BillingServiceProvider;
use App\Billing\Http\Controllers\ExpenseCategoryController;
use App\Billing\Http\Controllers\FundController;
use App\Billing\Http\Controllers\FundMovementController;
use App\Billing\Http\Controllers\SectorController;
use App\Billing\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

/*
| Under /api/tenants/{tenant}/billing, in the database of that tenant.
|
| An id has at most 18 digits: PostgreSQL rejects, with an error, one that does not fit in a bigint.
*/

Route::apiResource('suppliers', SupplierController::class)
    ->where(['supplier' => '[0-9]{1,18}'])
    ->middlewareFor(['index', 'show'], 'can:' . BillingServiceProvider::VIEW_CATALOG)
    ->middlewareFor('store', 'can:' . BillingServiceProvider::CREATE_CATALOG)
    ->middlewareFor(['update', 'destroy'], 'can:' . BillingServiceProvider::MANAGE_CATALOG);

Route::apiResource('expense-categories', ExpenseCategoryController::class)
    ->where(['expense_category' => '[0-9]{1,18}'])
    ->middlewareFor(['index', 'show'], 'can:' . BillingServiceProvider::VIEW_CATALOG)
    ->middlewareFor('store', 'can:' . BillingServiceProvider::CREATE_CATALOG)
    ->middlewareFor(['update', 'destroy'], 'can:' . BillingServiceProvider::MANAGE_CATALOG);

// Scoped: a fund is found only under its own site.
Route::apiResource('sites.funds', FundController::class)
    ->scoped()
    ->where(['site' => '[0-9]{1,18}', 'fund' => '[0-9]{1,18}'])
    ->middlewareFor(['index', 'show'], 'can:' . BillingServiceProvider::VIEW_SITE . ',site')
    ->middlewareFor(['store', 'update', 'destroy'], 'can:' . BillingServiceProvider::MANAGE_SITE . ',site');

Route::apiResource('sites.funds.movements', FundMovementController::class)
    ->only('index')
    ->scoped()
    ->where(['site' => '[0-9]{1,18}', 'fund' => '[0-9]{1,18}'])
    ->middlewareFor('index', 'can:' . BillingServiceProvider::VIEW_SITE . ',site');

// Scoped: a sector is found only under its own site.
Route::apiResource('sites.sectors', SectorController::class)
    ->scoped()
    ->where(['site' => '[0-9]{1,18}', 'sector' => '[0-9]{1,18}'])
    ->middlewareFor(['index', 'show'], 'can:' . BillingServiceProvider::VIEW_SITE . ',site')
    ->middlewareFor(['store', 'update', 'destroy'], 'can:' . BillingServiceProvider::MANAGE_SITE . ',site');
