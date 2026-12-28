<?php

use App\Billing\BillingServiceProvider;
use App\Billing\Http\Controllers\ExpenseCategoryController;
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
