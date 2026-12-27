<?php

use App\OrgUnits\Http\Controllers\DepartmentController;
use App\OrgUnits\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

/*
| Under /api/tenants/{tenant}/org-units, in the database of that tenant.
|
| An id has at most 18 digits: PostgreSQL rejects, with an error, one that does not fit in a bigint.
*/

Route::apiResource('sites', SiteController::class)
    ->where(['site' => '[0-9]{1,18}']);

// Scoped: a department is found only under its own site.
Route::apiResource('sites.departments', DepartmentController::class)
    ->scoped()
    ->where(['site' => '[0-9]{1,18}', 'department' => '[0-9]{1,18}']);
