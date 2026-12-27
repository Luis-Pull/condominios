<?php

namespace App\Tenancy;

use App\Tenancy\Console\Commands\CreateTenant;
use App\Tenancy\Http\Middleware\EndTenancy;
use App\Tenancy\Http\Middleware\IdentifyTenant;
use App\Tenancy\Listeners\ProvisionTenant;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\ConfigurationUrlParser;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Stancl\JobPipeline\JobPipeline;
use Stancl\Tenancy\Events\TenancyEnded;
use Stancl\Tenancy\Events\TenancyInitialized;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;
use Stancl\Tenancy\Jobs\DeleteDatabase;
use Stancl\Tenancy\Listeners\BootstrapTenancy;
use Stancl\Tenancy\Listeners\RevertToCentralContext;

class TenancyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->expandCentralDatabaseUrl();
        $this->listenToTenancyEvents();

        // The tables of a tenant are not here: tenants:migrate reads them from the paths of config/tenancy.php.
        $this->loadMigrationsFrom(__DIR__ . '/Database/Migrations');

        $this->commands([CreateTenant::class]);

        $kernel = $this->app->make(Kernel::class);
        $kernel->prependMiddleware(EndTenancy::class);
        // The tenant goes first: the models of a route are read from its database.
        $kernel->prependToMiddlewarePriority(IdentifyTenant::class);

        if (! $this->app->routesAreCached()) {
            Route::middleware(['api', IdentifyTenant::class])
                ->prefix('api/tenants/{tenant}')
                ->name('tenants.')
                ->group(__DIR__ . '/routes/api.php');
        }
    }

    private function listenToTenancyEvents(): void
    {
        Event::listen(TenantCreated::class, ProvisionTenant::class);

        Event::listen(TenantDeleted::class, JobPipeline::make([DeleteDatabase::class])
            ->send(fn (TenantDeleted $event) => $event->tenant)
            ->toListener());

        Event::listen(TenancyInitialized::class, BootstrapTenancy::class);
        Event::listen(TenancyEnded::class, RevertToCentralContext::class);
    }

    /**
     * Write the parts of DB_URL in the central connection, in place of the URL.
     *
     * The connection of a tenant is a copy of the central one with another database. The database
     * of a URL wins over that one, so with the URL every tenant would use the central database.
     */
    private function expandCentralDatabaseUrl(): void
    {
        $connection = 'database.connections.' . config()->string('tenancy.database.central_connection');

        /** @var array<string, mixed> $settings */
        $settings = config()->array($connection);

        config([$connection => (new ConfigurationUrlParser)->parseConfiguration($settings)]);
    }
}
