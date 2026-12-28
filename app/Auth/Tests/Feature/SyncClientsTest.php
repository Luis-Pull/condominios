<?php

use App\Auth\Models\Client;
use App\Tenancy\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithTenants;

use function Pest\Laravel\travel;

uses(InteractsWithTenants::class);

/**
 * @param  list<string>  $redirectUris
 */
function configurePortal(?string $clientId = '0b9f3f0e-6f0c-4c53-9d0f-3a1f5c0f8a11', array $redirectUris = ['https://portal.test/callback']): void
{
    config(['passport.portal' => ['client_id' => $clientId, 'redirect_uris' => $redirectUris]]);
}

/**
 * @return list<array<string, mixed>>
 */
function clientsOf(Tenant $tenant): array
{
    /** @var list<array<string, mixed>> */
    return $tenant->run(fn (): array => DB::table('oauth_clients')->get()->map(fn ($row): array => (array) $row)->all());
}

it('writes the same public client in every tenant that exists', function () {
    $tenants = Tenant::factory()->count(2)->create();
    configurePortal();

    expect(Artisan::call('auth:sync-clients'))->toBe(Command::SUCCESS);

    foreach ($tenants as $tenant) {
        $tenant->run(function (): void {
            $client = Client::query()->sole();

            expect($client->getKey())->toBe('0b9f3f0e-6f0c-4c53-9d0f-3a1f5c0f8a11')
                ->and($client->confidential())->toBeFalse()
                ->and($client->getAttribute('revoked'))->toBeFalse()
                ->and($client->redirect_uris)->toBe(['https://portal.test/callback'])
                ->and($client->grant_types)->toBe(['authorization_code', 'refresh_token']);
        });
    }
});

it('changes only what is different when it runs again', function () {
    configurePortal();
    $tenant = Tenant::factory()->create();
    $before = clientsOf($tenant);

    travel(1)->hours();
    Artisan::call('auth:sync-clients');
    expect(clientsOf($tenant))->toBe($before);

    $tenant->run(fn () => Client::query()->update(['revoked' => true]));
    configurePortal(redirectUris: ['https://new.portal.test/callback', 'http://localhost:5173/callback']);
    Artisan::call('auth:sync-clients');

    $tenant->run(function (): void {
        $client = Client::query()->sole();

        expect($client->redirect_uris)->toBe(['https://new.portal.test/callback', 'http://localhost:5173/callback'])
            ->and($client->getAttribute('revoked'))->toBeTrue();
    });
});

it('creates a tenant with the client of the portal', function () {
    configurePortal();

    expect(clientsOf(Tenant::factory()->create()))->toHaveCount(1)
        ->and(tenant())->toBeNull();
});

it('writes the client of the documentation next to the one of the portal, and each one alone', function () {
    $documentation = ['client_id' => '5d0c1f0a-3b1e-4a57-8f5e-6f2f0f6d7c22', 'redirect_uris' => ['http://localhost:8000/api/oauth2-callback']];
    $tenant = Tenant::factory()->create();
    config(['passport.documentation' => $documentation]);

    expect(Artisan::call('auth:sync-clients'))->toBe(Command::SUCCESS);
    expect($tenant->run(fn () => Client::query()->pluck('id')->all()))->toBe([$documentation['client_id']]);

    configurePortal();
    Artisan::call('auth:sync-clients');

    $tenant->run(function () use ($documentation): void {
        $client = Client::query()->findOrFail($documentation['client_id']);

        expect(Client::query()->count())->toBe(2)
            ->and($client->confidential())->toBeFalse()
            ->and($client->redirect_uris)->toBe($documentation['redirect_uris'])
            ->and($client->grant_types)->toBe(['authorization_code', 'refresh_token']);
    });
});

it('fails and writes nothing when the client of the documentation is not valid', function (string $clientId, string $redirectUri, string $message) {
    $tenant = Tenant::factory()->create();
    configurePortal();
    config(['passport.documentation' => ['client_id' => $clientId, 'redirect_uris' => [$redirectUri]]]);

    expect(Artisan::call('auth:sync-clients'))->toBe(Command::FAILURE)
        ->and(Artisan::output())->toContain($message)
        ->and(clientsOf($tenant))->toBe([]);
})->with([
    'not a UUID'           => ['docs', 'http://localhost:8000/api/oauth2-callback', 'API_DOCS_CLIENT_ID must be a UUID of version 4.'],
    'not a complete URL'   => ['5d0c1f0a-3b1e-4a57-8f5e-6f2f0f6d7c22', '/api/oauth2-callback', 'API_DOCS_REDIRECT_URIS must have only complete URLs'],
    'the id of the portal' => ['0B9F3F0E-6F0C-4C53-9D0F-3A1F5C0F8A11', 'http://localhost:8000/api/oauth2-callback', 'PORTAL_CLIENT_ID and API_DOCS_CLIENT_ID must be different.'],
]);

it('creates a tenant without a client while none is configured', function () {
    expect(clientsOf(Tenant::factory()->create()))->toBe([]);
});

it('fails and writes nothing when the portal is not well configured', function (?string $clientId, string $redirectUri, string $message) {
    $tenant = Tenant::factory()->create();
    configurePortal($clientId, $redirectUri === '' ? [] : [$redirectUri]);

    expect(Artisan::call('auth:sync-clients'))->toBe(Command::FAILURE)
        ->and(Artisan::output())->toContain($message)
        ->and(clientsOf($tenant))->toBe([]);
})->with([
    'nothing'                => [null, '', 'No client is configured'],
    'no id'                  => ['', 'https://portal.test/callback', 'PORTAL_CLIENT_ID must be a UUID of version 4.'],
    'not a UUID'             => ['portal', 'https://portal.test/callback', 'PORTAL_CLIENT_ID must be a UUID of version 4.'],
    'a UUID of version 5'    => ['e62ba4a3-dafc-5450-8638-0e73b8a9aed1', 'https://portal.test/callback', 'PORTAL_CLIENT_ID must be a UUID of version 4.'],
    'no URL'                 => ['0b9f3f0e-6f0c-4c53-9d0f-3a1f5c0f8a11', '', 'PORTAL_REDIRECT_URIS must have at least one URL.'],
    'a URL without a scheme' => ['0b9f3f0e-6f0c-4c53-9d0f-3a1f5c0f8a11', 'portal.test/callback', 'PORTAL_REDIRECT_URIS must have only complete URLs'],
    'a script'               => ['0b9f3f0e-6f0c-4c53-9d0f-3a1f5c0f8a11', 'javascript://portal.test/%0aalert(1)', 'PORTAL_REDIRECT_URIS must have only complete URLs'],
]);

it('leaves no tenant when the portal is not well configured', function () {
    configurePortal(redirectUris: ['portal.test']);

    expect(fn () => Tenant::factory()->create())->toThrow(InvalidArgumentException::class, 'PORTAL_REDIRECT_URIS')
        ->and(Tenant::query()->count())->toBe(0)
        ->and(tenant())->toBeNull();
});
