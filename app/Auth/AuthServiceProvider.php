<?php

namespace App\Auth;

use Illuminate\Support\ServiceProvider;

/**
 * The accounts of the people that use a tenant.
 */
class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // The tables of a tenant are not here: tenants:migrate reads them from the paths of config/tenancy.php.
        $this->loadMigrationsFrom(__DIR__ . '/Database/Migrations');
    }
}
