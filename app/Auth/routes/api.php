<?php

use App\Auth\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

/*
| Under /api/tenants/{tenant}/auth, in the database of that tenant.
*/

Route::get('/me', [AuthController::class, 'me'])->name('me');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
