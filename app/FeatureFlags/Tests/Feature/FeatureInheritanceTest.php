<?php

use App\FeatureFlags\FeatureScope;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Laravel\Pennant\Feature;

// Not RefreshDatabase: inside its transaction, PostgreSQL does not let Pennant repeat an insert.
uses(DatabaseMigrations::class);

beforeEach(function () {
    Feature::define('reservations', fn (FeatureScope $scope): mixed => $scope->inherited('reservations'));
});

it('activates the sites and departments of a tenant with it, and no other tenant', function () {
    Feature::for(new FeatureScope('acme'))->activate('reservations');
    Feature::flushCache();

    expect(Feature::for(new FeatureScope('acme', 1, 1))->active('reservations'))->toBeTrue()
        ->and(Feature::for(new FeatureScope('acme', 1))->active('reservations'))->toBeTrue()
        ->and(Feature::for(new FeatureScope('globex'))->active('reservations'))->toBeFalse()
        ->and(Feature::for(new FeatureScope('globex', 1))->active('reservations'))->toBeFalse()
        ->and(Feature::for(new FeatureScope('globex', 1, 1))->active('reservations'))->toBeFalse();
});

it('deactivates the departments of a site with it, and no other site', function () {
    Feature::for(new FeatureScope('acme'))->activate('reservations');
    Feature::for(new FeatureScope('acme', 1))->deactivate('reservations');
    Feature::flushCache();

    expect(Feature::for(new FeatureScope('acme', 1, 1))->active('reservations'))->toBeFalse()
        ->and(Feature::for(new FeatureScope('acme', 2))->active('reservations'))->toBeTrue()
        ->and(Feature::for(new FeatureScope('acme', 2, 2))->active('reservations'))->toBeTrue()
        ->and(Feature::for(new FeatureScope('acme'))->active('reservations'))->toBeTrue();
});

it('stores the value of every level that it resolves', function () {
    Feature::for(new FeatureScope('acme'))->activate('reservations', 'weekends');

    expect(Feature::for(new FeatureScope('acme', 1, 7))->value('reservations'))->toBe('weekends')
        ->and(DB::table('features')->orderBy('scope')->pluck('value', 'scope')->all())->toBe([
            'tenant:acme'                     => '"weekends"',
            'tenant:acme|site:1'              => '"weekends"',
            'tenant:acme|site:1|department:7' => '"weekends"',
        ]);
});

it('gives a tenant the default value of the feature', function () {
    Feature::define('visits', fn (FeatureScope $scope): mixed => $scope->inherited('visits', true));

    expect(Feature::for(new FeatureScope('acme', 1))->active('visits'))->toBeTrue()
        ->and(Feature::for(new FeatureScope('acme'))->active('visits'))->toBeTrue();
});

it('resolves a level together with its parents', function () {
    $department = new FeatureScope('acme', 1, 7);
    $site = new FeatureScope('acme', 1);
    $tenant = new FeatureScope('acme');

    // The department stores its parents before Pennant stores the three, so Pennant has to try again.
    expect(Feature::for([$tenant, $site, $department])->active('reservations'))->toBeFalse()
        ->and(DB::table('features')->count())->toBe(3);
});
