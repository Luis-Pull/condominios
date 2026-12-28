<?php

use App\FeatureFlags\FeatureScope;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Laravel\Pennant\Feature;
use Tests\Concerns\InteractsWithTenants;
use Tests\Concerns\UsesPassportKeys;
use Tests\Support\TenantUser;

use function Pest\Laravel\deleteJson;

uses(InteractsWithTenants::class, UsesPassportKeys::class);

beforeEach(function () {
    Feature::define('reservations', fn (FeatureScope $scope): mixed => $scope->inherited('reservations'));

    // Each tenant has the site 1 with the department 1, and the site 2 with the department 2.
    foreach (['acme', 'acme-2'] as $id) {
        Tenant::factory()->create(['id' => $id])->run(fn () => Department::factory()->count(2)->create());
    }

    Feature::for([
        new FeatureScope('acme'),
        new FeatureScope('acme', 1),
        new FeatureScope('acme', 1, 1),
        new FeatureScope('acme', 2),
        new FeatureScope('acme', 2, 2),
        new FeatureScope('acme', 12),
        new FeatureScope('acme-2'),
        new FeatureScope('acme-2', 1),
        new FeatureScope('acme-2', 1, 1),
    ])->activate(['reservations', 'retired']);
});

/**
 * The levels that have a value of both features.
 *
 * @return list<string>
 */
function levelsWithFeatures(): array
{
    tenancy()->end();

    /** @var list<string> */
    return DB::table('features')->groupBy('scope')->havingRaw('count(*) = 2')->orderByRaw('min(id)')->pluck('scope')->all();
}

it('forgets the features of a deleted tenant and of its levels, and of no other tenant', function () {
    Tenant::query()->findOrFail('acme')->delete();

    expect(levelsWithFeatures())->toBe(['tenant:acme-2', 'tenant:acme-2|site:1', 'tenant:acme-2|site:1|department:1'])
        ->and(DB::table('features')->count())->toBe(6);

    // A new tenant with the same id starts without the features of the deleted one.
    Tenant::factory()->create(['id' => 'acme']);
    expect(Feature::for(new FeatureScope('acme'))->active('reservations'))->toBeFalse();
});

it('forgets the features of a deleted department, and then the ones of its site', function () {
    TenantUser::actingAsManager(Tenant::query()->findOrFail('acme'));

    deleteJson('/api/tenants/acme/org-units/sites/1/departments/1')->assertNoContent();

    $others = ['tenant:acme|site:2', 'tenant:acme|site:2|department:2', 'tenant:acme|site:12', 'tenant:acme-2', 'tenant:acme-2|site:1', 'tenant:acme-2|site:1|department:1'];
    expect(levelsWithFeatures())->toBe(['tenant:acme', 'tenant:acme|site:1', ...$others]);

    // A value that a request stored for the department while it was deleted goes with the site.
    Feature::for(new FeatureScope('acme', 1, 1))->activate('reservations');
    deleteJson('/api/tenants/acme/org-units/sites/1')->assertNoContent();

    expect(levelsWithFeatures())->toBe(['tenant:acme', ...$others])
        ->and(DB::table('features')->count())->toBe(14);
});

it('keeps the features of a site that is in use and cannot be deleted', function () {
    TenantUser::actingAsManager(Tenant::query()->findOrFail('acme'));

    deleteJson('/api/tenants/acme/org-units/sites/1')->assertConflict();

    expect(levelsWithFeatures())->toHaveCount(9);
});

it('forgets the features only when the deletion is committed', function () {
    tenancy()->initialize(Tenant::query()->findOrFail('acme'));

    DB::beginTransaction();
    Department::query()->findOrFail(1)->delete();
    DB::rollBack();

    expect(levelsWithFeatures())->toHaveCount(9);
});

it('forgets the features of a site that was just created', function () {
    tenancy()->initialize(Tenant::query()->findOrFail('acme'));
    $site = Site::factory()->create();
    Feature::for(new FeatureScope('acme', $site->id))->activate(['reservations', 'retired']);

    $site->delete();

    expect(levelsWithFeatures())->toHaveCount(9);
});
