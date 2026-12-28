<?php

namespace App\Auth\Console\Commands;

use App\Auth\PlatformClients;
use App\Tenancy\Models\Tenant;
use Illuminate\Console\Command;
use InvalidArgumentException;

/**
 * Writes the OAuth clients of the platform in every tenant that exists, and revokes in them the client of the
 * documentation that the environment no longer configures. A new tenant is created with the configured clients.
 */
class SyncClients extends Command
{
    protected $signature = 'auth:sync-clients';

    protected $description = 'Write the OAuth clients of the portal and of the API documentation in the database of every tenant';

    public function handle(PlatformClients $platformClients): int
    {
        try {
            $names = implode(', ', array_column($platformClients->configured(), 'name'));
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        Tenant::query()->eachById(function (Tenant $tenant) use ($platformClients, $names): void {
            $tenant->run(function () use ($platformClients): void {
                $platformClients->revokeUnconfiguredDocumentation();
                $platformClients->sync();
            });

            if ($names !== '') {
                $this->info("Tenant [{$tenant->id}] has the clients: {$names}.");
            }
        });

        if ($names === '') {
            $this->error('No client is configured: PORTAL_CLIENT_ID and API_DOCS_CLIENT_ID are empty.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
