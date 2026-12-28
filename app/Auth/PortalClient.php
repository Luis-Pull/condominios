<?php

namespace App\Auth;

use App\Auth\Models\Client;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

/**
 * The OAuth client of the portal: public, so it has no secret and must use PKCE. It has the same id in
 * every tenant, because the portal is one application and Passport remembers a client by its id.
 */
class PortalClient
{
    /**
     * Whether the environment says something about the portal, valid or not.
     */
    public function isConfigured(): bool
    {
        return array_filter(config()->array('passport.portal')) !== [];
    }

    /**
     * Write the client in the database of the current tenant. To write it again changes only what is different,
     * and does not restore a client that was revoked in the tenant.
     *
     * @throws InvalidArgumentException When the configuration of the portal is not valid.
     */
    public function sync(): void
    {
        $settings = $this->settings();

        $client = Client::query()->find($settings['client_id'])
            ?? new Client(['id' => $settings['client_id'], 'secret' => null, 'revoked' => false]);

        $client->fill([
            'name'          => 'Portal',
            'redirect_uris' => $settings['redirect_uris'],
            'grant_types'   => ['authorization_code', 'refresh_token'],
        ])->save();
    }

    /**
     * @return array{client_id: string, redirect_uris: list<string>}
     *
     * @throws InvalidArgumentException
     */
    public function settings(): array
    {
        // Passport takes a UUID of version 5 for a client that is not of the platform.
        $validator = Validator::make(config()->array('passport.portal'), [
            'client_id'       => ['required', 'string', 'uuid:4'],
            'redirect_uris'   => ['required', 'array', 'list'],
            'redirect_uris.*' => ['string', 'url:http,https'],
        ], [
            'client_id.*'       => 'PORTAL_CLIENT_ID must be a UUID of version 4.',
            'redirect_uris.*'   => 'PORTAL_REDIRECT_URIS must have at least one URL.',
            'redirect_uris.*.*' => 'PORTAL_REDIRECT_URIS must have only complete URLs, separated by commas.',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        /** @var array{client_id: string, redirect_uris: list<string>} */
        return $validator->validated();
    }
}
