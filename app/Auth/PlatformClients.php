<?php

namespace App\Auth;

use App\Auth\Models\Client;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

/**
 * The OAuth clients of the platform: the portal, and the page of the documentation of the API. Both are public, so
 * they have no secret and must use PKCE. Each one is created only where the environment configures it, with the same id
 * in every tenant, because it is one application and Passport remembers a client by its id. `auth:sync-clients` revokes
 * the one of the documentation when the environment no longer configures it; an earlier one of the portal stays.
 */
class PlatformClients
{
    /**
     * The name of each client and the prefix of its variables, by its key in config/passport.php.
     */
    private const array CLIENTS = [
        'portal'        => ['name' => 'Portal', 'prefix' => 'PORTAL'],
        'documentation' => ['name' => 'API documentation', 'prefix' => 'API_DOCS'],
    ];

    private const array GRANT_TYPES = ['authorization_code', 'refresh_token'];

    /**
     * Write the configured clients in the database of the current tenant. To write them again changes only what is
     * different, and does not restore a client that was revoked in the tenant.
     *
     * @return list<Client> The configured clients as they are in the tenant, also the revoked ones.
     *
     * @throws InvalidArgumentException When the configuration of a client is not valid.
     */
    public function sync(): array
    {
        $clients = [];

        foreach ($this->configured() as $settings) {
            $client = Client::query()->find($settings['client_id'])
                ?? new Client(['id' => $settings['client_id'], 'secret' => null, 'revoked' => false]);

            $client->fill([
                'name'          => $settings['name'],
                'redirect_uris' => $settings['redirect_uris'],
                'grant_types'   => self::GRANT_TYPES,
            ])->save();

            $clients[] = $client;
        }

        return $clients;
    }

    /**
     * Revoke in the current tenant the clients of the documentation that this class wrote, known by the values that it
     * gives them, and that are not configured. Their tokens are not changed.
     *
     * @throws InvalidArgumentException When the configuration of a client is not valid.
     */
    public function revokeUnconfiguredDocumentation(): void
    {
        Client::query()
            ->where('name', self::CLIENTS['documentation']['name'])
            ->where('revoked', false)
            ->whereNull(['secret', 'owner_type', 'owner_id'])
            ->whereNotIn('id', array_column($this->configured(), 'client_id'))
            ->get()
            ->filter(fn (Client $client): bool => $client->grant_types === self::GRANT_TYPES)
            ->each(fn (Client $client) => $client->update(['revoked' => true]));
    }

    /**
     * The clients about which the environment says something.
     *
     * @return list<array{name: string, client_id: string, redirect_uris: list<string>}>
     *
     * @throws InvalidArgumentException When what it says is not valid.
     */
    public function configured(): array
    {
        $clients = [];

        foreach (self::CLIENTS as $key => ['name' => $name, 'prefix' => $prefix]) {
            $values = config()->array("passport.{$key}");

            if (array_filter($values) !== []) {
                $clients[] = ['name' => $name, ...$this->validate($values, $prefix)];
            }
        }

        // The second one would replace the URLs of the first one.
        if (count(array_unique(array_map(strtolower(...), array_column($clients, 'client_id')))) < count($clients)) {
            throw new InvalidArgumentException('PORTAL_CLIENT_ID and API_DOCS_CLIENT_ID must be different.');
        }

        return $clients;
    }

    /**
     * @param  array<mixed>  $values
     * @return array{client_id: string, redirect_uris: list<string>}
     *
     * @throws InvalidArgumentException
     */
    private function validate(array $values, string $prefix): array
    {
        // Passport takes a UUID of version 5 for a client that is not of the platform.
        $validator = Validator::make($values, [
            'client_id'       => ['required', 'string', 'uuid:4'],
            'redirect_uris'   => ['required', 'array', 'list'],
            'redirect_uris.*' => ['string', 'url:http,https'],
        ], [
            'client_id.*'       => "{$prefix}_CLIENT_ID must be a UUID of version 4.",
            'redirect_uris.*'   => "{$prefix}_REDIRECT_URIS must have at least one URL.",
            'redirect_uris.*.*' => "{$prefix}_REDIRECT_URIS must have only complete URLs, separated by commas.",
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        /** @var array{client_id: string, redirect_uris: list<string>} */
        return $validator->validated();
    }
}
