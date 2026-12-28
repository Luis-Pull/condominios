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
            $configured = $platformClients->configured();
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        Tenant::query()->eachById(fn (Tenant $tenant) => $tenant->run(function () use ($platformClients, $tenant): void {
            $platformClients->revokeUnconfiguredDocumentation();
            [$revoked, $active] = collect($platformClients->sync())->partition('revoked', true);

            if ($active->isNotEmpty()) {
                $this->info("Tenant [{$tenant->id}] has the clients: {$active->implode('name', ', ')}.");
            }

            if ($revoked->isNotEmpty()) {
                $this->warn("Tenant [{$tenant->id}] does not accept these clients, because they are revoked: {$revoked->implode('name', ', ')}.");
            }
        }));

        if ($configured === []) {
            $this->error('No client is configured: PORTAL_CLIENT_ID and API_DOCS_CLIENT_ID are empty.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
