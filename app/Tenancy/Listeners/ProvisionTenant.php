<?php

namespace App\Tenancy\Listeners;

use App\Auth\PlatformClients;
use App\Tenancy\Models\Tenant;
use Illuminate\Contracts\Container\Container;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Jobs\CreateDatabase;
use Stancl\Tenancy\Jobs\MigrateDatabase;
use Stancl\Tenancy\Tenancy;
use Throwable;

/**
 * Creates and migrates the database of a new tenant, and writes in it the OAuth clients that the environment
 * configures. A tenant exists only with its database ready: a failure removes the tenant and what was created for it.
 */
class ProvisionTenant
{
    public function __construct(
        private Container $container,
        private Tenancy $tenancy,
        private PlatformClients $platformClients,
    ) {}

    public function handle(TenantCreated $event): void
    {
        /** @var Tenant $tenant */
        $tenant = $event->tenant;
        $databaseCreated = false;

        try {
            $databaseCreated = $this->container->call([new CreateDatabase($tenant), 'handle']) !== false;

            if ($databaseCreated) {
                (new MigrateDatabase($tenant))->handle();
                $tenant->run(fn () => $this->platformClients->sync());
            }
        } catch (Throwable $exception) {
            $this->undo($tenant, $databaseCreated);

            throw $exception;
        }
    }

    private function undo(Tenant $tenant, bool $databaseCreated): void
    {
        $this->tenancy->end();

        if ($databaseCreated) {
            rescue(fn () => $tenant->database()->manager()->deleteDatabase($tenant));
        }

        rescue(fn () => $tenant->deleteQuietly());
    }
}
