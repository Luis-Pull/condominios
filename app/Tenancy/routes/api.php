<?php

use App\Tenancy\Http\Controllers\TenantController;
use Illuminate\Support\Facades\Route;

/*
| Under /api/tenants/{tenant}, in the database of that tenant.
*/

Route::get('/', TenantController::class)->name('show');
