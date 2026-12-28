<?php

use App\Auth\Models\User;
use App\Tenancy\Http\Middleware\IdentifyTenant;
use App\Tenancy\Models\Tenant;
use Carbon\CarbonInterval;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use Tests\Concerns\InteractsWithTenants;
use Tests\Concerns\UsesPassportKeys;

use function Pest\Laravel\getJson;
use function Pest\Laravel\withToken;

uses(InteractsWithTenants::class, UsesPassportKeys::class);

it('creates the tables of Passport in the database of the tenant, not in the central one', function () {
    $tables = ['oauth_access_tokens', 'oauth_auth_codes', 'oauth_clients', 'oauth_device_codes', 'oauth_refresh_tokens'];
    $existingTables = fn (): array => array_values(array_filter($tables, Schema::hasTable(...)));

    expect(Tenant::factory()->create()->run($existingTables))->toBe($tables)
        ->and($existingTables())->toBe([]);
});

it('registers only the routes of Passport that the portal uses, inside a tenant', function () {
    $routes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route): bool => str_starts_with($route->getActionName(), 'Laravel\Passport\\') || str_starts_with($route->uri(), 'oauth'))
        ->map(fn ($route): string => $route->uri());

    expect($routes->values()->all())->toBe(['tenants/{tenant}/oauth/authorize', 'tenants/{tenant}/oauth/token']);
});

it('issues short tokens and does not offer the grant of devices', function () {
    expect(CarbonInterval::instance(Passport::tokensExpireIn())->totalMinutes)->toEqual(30)
        ->and(CarbonInterval::instance(Passport::refreshTokensExpireIn())->totalDays)->toEqual(30)
        ->and(Passport::$deviceCodeGrantEnabled)->toBeFalse();
});

it('accepts a token only in the tenant that issued it', function () {
    Route::middleware(['api', IdentifyTenant::class, 'auth:api'])
        ->get('api/tenants/{tenant}/test-user', fn (Request $request): array => ['email' => $request->user()?->email]);

    // Both users have the id 1, each one in its own database.
    foreach (['acme', 'globex'] as $id) {
        Tenant::factory()->create(['id' => $id])->run(function () use ($id): void {
            User::factory()->create(['email' => "ana@{$id}.example"]);
            app(ClientRepository::class)->createPersonalAccessGrantClient('Tests');
        });
    }

    $token = '';
    Tenant::query()->findOrFail('acme')->run(function () use (&$token): void {
        $token = User::query()->sole()->createToken('test')->accessToken;
    });

    getJson('/api/tenants/acme/test-user')->assertUnauthorized();

    // One application answers every request of a test, and its guard keeps the user of the previous one.
    Auth::forgetGuards();
    withToken($token)->getJson('/api/tenants/acme/test-user')->assertOk()->assertExactJson(['email' => 'ana@acme.example']);

    Auth::forgetGuards();
    withToken($token)->getJson('/api/tenants/globex/test-user')->assertUnauthorized();
});
