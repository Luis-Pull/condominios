<?php

use App\FeatureFlags\FeatureScope;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Tenancy\Http\Middleware\IdentifyTenant;
use App\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Feature;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;
use Tests\Concerns\InteractsWithTenants;

use function Pest\Laravel\getJson;
use function Pest\Laravel\withoutExceptionHandling;

uses(InteractsWithTenants::class);

beforeEach(function () {
    Feature::define('scope', fn (?FeatureScope $scope): string => $scope?->featureScopeSerialize() ?? 'none');
});

it('is the most specific level that the route names', function () {
    Route::middleware(['api', IdentifyTenant::class])->prefix('api/tenants/{tenant}/test')->group(function (): void {
        Route::get('/', fn (): mixed => Feature::value('scope'));
        Route::get('sites/{site}', fn (Site $site): mixed => Feature::value('scope'));
        Route::get('sites/{site}/departments/{department}', fn (Site $site, Department $department): mixed => Feature::value('scope'))
            ->scopeBindings();
    });

    tenancy()->initialize(Tenant::factory()->create(['id' => 'acme']));
    // With another site first, the id of the site is not the one of the department.
    Site::factory()->create();
    $department = Department::factory()->create();
    $site = "sites/{$department->site_id}";

    expect(getJson('/api/tenants/acme/test')->assertOk()->content())->toBe('tenant:acme')
        ->and(getJson("/api/tenants/acme/test/{$site}")->assertOk()->content())->toBe("tenant:acme|site:{$department->site_id}")
        ->and(getJson("/api/tenants/acme/test/{$site}/departments/{$department->id}")->assertOk()->content())
        ->toBe("tenant:acme|site:{$department->site_id}|department:{$department->id}");
});

it('is the one that the middleware of Pennant checks', function () {
    Feature::define('reservations', fn (FeatureScope $scope): mixed => $scope->inherited('reservations'));
    Route::get('api/tenants/{tenant}/test/{site}', fn (Site $site): string => 'ok')
        ->middleware(['api', IdentifyTenant::class, EnsureFeaturesAreActive::using('reservations')]);

    tenancy()->initialize(Tenant::factory()->create(['id' => 'acme']));
    [$active, $inactive] = [Site::factory()->create(), Site::factory()->create()];
    Feature::for(new FeatureScope('acme', $active->id))->activate('reservations');

    getJson("/api/tenants/acme/test/{$active->id}")->assertOk();
    getJson("/api/tenants/acme/test/{$inactive->id}")->assertBadRequest();
});

it('is the current tenant without a route, and none outside a tenant', function () {
    $tenant = Tenant::factory()->create(['id' => 'acme']);

    expect($tenant->run(fn (): mixed => Feature::value('scope')))->toBe('tenant:acme')
        ->and(Feature::value('scope'))->toBe('none');
});

it('does not give another tenant the levels of the route', function () {
    Tenant::factory()->create(['id' => 'globex']);
    tenancy()->initialize(Tenant::factory()->create(['id' => 'acme']));
    $department = Department::factory()->create();

    Route::get('api/tenants/{tenant}/test/{site}/{department}', fn (Site $site, Department $department): mixed => Tenant::query()
        ->findOrFail('globex')
        ->run(fn (): mixed => Feature::value('scope')))
        ->middleware(['api', IdentifyTenant::class]);

    expect(getJson("/api/tenants/acme/test/{$department->site_id}/{$department->id}")->assertOk()->content())
        ->toBe('tenant:globex');
});

it('rejects a level of the route that is not read from the database', function () {
    Tenant::factory()->create(['id' => 'acme']);
    Route::get('api/tenants/{tenant}/test/{site}', fn (string $site): mixed => Feature::value('scope'))
        ->middleware(['api', IdentifyTenant::class]);

    withoutExceptionHandling();

    expect(fn () => getJson('/api/tenants/acme/test/99'))
        ->toThrow(LogicException::class, 'The route parameter [site] must be bound to its model before a feature is checked.');
});
