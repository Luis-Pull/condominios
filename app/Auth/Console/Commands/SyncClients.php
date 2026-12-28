<?php

namespace App\Auth\Console\Commands;

use App\Auth\PortalClient;
use App\Tenancy\Models\Tenant;
use Illuminate\Console\Command;
use InvalidArgumentException;

/**
 * Writes the OAuth client of the portal in every tenant that exists. A new tenant is created with it.
 */
class SyncClients extends Command
{
    protected $signature = 'auth:sync-clients';

    protected $description = 'Write the OAuth client of the portal in the database of every tenant';

    public function handle(PortalClient $portalClient): int
    {
        try {
            $portalClient->settings();
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        Tenant::query()->eachById(function (Tenant $tenant) use ($portalClient): void {
            $tenant->run(fn () => $portalClient->sync());

            $this->info("Tenant [{$tenant->id}] has the client of the portal.");
        });

        return self::SUCCESS;
    }
}
