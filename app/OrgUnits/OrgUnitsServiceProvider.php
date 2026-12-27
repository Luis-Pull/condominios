<?php

namespace App\OrgUnits;

use App\Tenancy\Http\Middleware\IdentifyTenant;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class OrgUnitsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (! $this->app->routesAreCached()) {
            Route::middleware(['api', IdentifyTenant::class])
                ->prefix('api/tenants/{tenant}/org-units')
                ->name('tenants.org-units.')
                ->group(__DIR__ . '/routes/api.php');
        }
    }
}
