<?php

use App\FeatureFlags\Http\Controllers\FeatureController;
use Illuminate\Support\Facades\Route;

/*
| Under /api/tenants/{tenant}/features, in the database of that tenant.
*/

Route::get('/', FeatureController::class)->name('index');
