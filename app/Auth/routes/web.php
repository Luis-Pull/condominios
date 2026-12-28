<?php

use App\Auth\Http\Controllers\LoginController;
use Illuminate\Support\Facades\Route;
use Laravel\Passport\Http\Controllers\AccessTokenController;
use Laravel\Passport\Http\Controllers\AuthorizationController;

/*
| The pages of a tenant where a person logs in, under /tenants/{tenant}. They are not in /api: a guest is
| sent to the login page, and the endpoints of OAuth answer in the format of its standard.
*/

Route::middleware('web')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/oauth/authorize', [AuthorizationController::class, 'authorize'])->name('oauth.authorize');
});

// A client calls it from the browser without needing a cookie: it has no session.
Route::post('/oauth/token', [AccessTokenController::class, 'issueToken'])->middleware('throttle')->name('oauth.token');
