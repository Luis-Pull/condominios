<?php

use App\Tenancy\Models\Tenant;
use Illuminate\Routing\Route as RegisteredRoute;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\InteractsWithTenants;
use Tests\Concerns\UsesPassportKeys;
use Tests\Support\TenantUser;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

uses(InteractsWithTenants::class, UsesPassportKeys::class);

/**
 * The routes of a tenant that do not have the group `tenant.api`, or that leave out a part of it.
 *
 * @return list<string>
 */
function openTenantRoutes(): array
{
    $group = collect(Route::resolveMiddleware(['tenant.api']));

    return array_values(collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RegisteredRoute $route): bool => str_starts_with($route->uri(), 'api/tenants/{'))
        ->reject(fn (RegisteredRoute $route): bool => in_array('tenant.api', $route->gatherMiddleware(), true)
            && $group->diff(Route::gatherRouteMiddleware($route))->isEmpty())
        ->map(fn (RegisteredRoute $route): string => $route->uri())
        ->all());
}

it('requires a token of the tenant in every route of a tenant', function () {
    expect(openTenantRoutes())->toBe([]);
});

it('finds a route of a tenant that is open', function () {
    Route::get('api/tenants/{tenant}/no-group', fn (): string => 'open')->middleware('api');
    Route::get('api/tenants/{tenant}/no-guard', fn (): string => 'open')->middleware('tenant.api')->withoutMiddleware('auth:api');

    expect(openTenantRoutes())->toBe(['api/tenants/{tenant}/no-group', 'api/tenants/{tenant}/no-guard']);
});

it('answers 401 without a token, before it looks for a record', function () {
    Tenant::factory()->create(['id' => 'acme']);

    get('/api/tenants/acme/org-units/sites/999')->assertUnauthorized()->assertExactJson([
        'success' => false,
        'message' => 'Unauthenticated.',
        'data'    => null,
        'errors'  => null,
    ]);
});

it('answers 403 to a user of another tenant, before it looks for a record', function () {
    Tenant::factory()->create(['id' => 'globex']);
    TenantUser::actingAs(Tenant::factory()->create(['id' => 'acme']));

    getJson('/api/tenants/acme')->assertOk();
    getJson('/api/tenants/globex/org-units/sites/999')->assertForbidden()->assertExactJson([
        'success' => false,
        'message' => 'The user is not of this tenant.',
        'data'    => null,
        'errors'  => null,
    ]);
});
