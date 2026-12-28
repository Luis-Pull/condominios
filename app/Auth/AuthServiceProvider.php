<?php

namespace App\Auth;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\ServiceProvider;
use Stancl\Tenancy\Events\RevertedToCentralContext;
use Stancl\Tenancy\Events\TenancyBootstrapped;

/**
 * The accounts of the people that use a tenant.
 */
class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // The tables of a tenant are not here: tenants:migrate reads them from the paths of config/tenancy.php.
        $this->loadMigrationsFrom(__DIR__ . '/Database/Migrations');

        Event::listen([TenancyBootstrapped::class, RevertedToCentralContext::class], $this->forgetPasswordBroker(...));
    }

    /**
     * Make the next use of the password broker build it again, with the connection of the current tenant.
     *
     * The broker keeps the connection it was built with. In a process that serves several tenants,
     * such as a queue worker, it would write the token of a tenant in the database of another one.
     */
    private function forgetPasswordBroker(): void
    {
        $this->app->forgetInstance('auth.password');
        Password::clearResolvedInstance('auth.password');
    }
}
