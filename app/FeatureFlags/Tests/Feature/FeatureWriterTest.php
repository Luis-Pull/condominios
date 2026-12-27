<?php

use App\FeatureFlags\FeatureScope;
use App\FeatureFlags\FeatureWriter;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Laravel\Pennant\Events\FeatureUpdated;
use Laravel\Pennant\Feature;

// Not RefreshDatabase: inside its transaction, PostgreSQL does not let Pennant repeat an insert.
uses(DatabaseMigrations::class);

beforeEach(function () {
    Feature::define('reservations', fn (FeatureScope $scope): mixed => $scope->inherited('reservations'));
});

/**
 * The stored values of a feature, by level.
 *
 * @return array<array-key, mixed>
 */
function storedLevels(string $feature): array
{
    return DB::table('features')->where('name', $feature)->orderBy('id')->pluck('value', 'scope')->all();
}

it('reaches the sites and departments that already have a value', function () {
    $department = new FeatureScope('acme', 1, 7);
    expect(Feature::for($department)->active('reservations'))->toBeFalse();

    app(FeatureWriter::class)->set('reservations', new FeatureScope('acme'), true);

    expect(Feature::for($department)->active('reservations'))->toBeTrue()
        ->and(Feature::for(new FeatureScope('acme', 1))->active('reservations'))->toBeTrue();
});

it('deletes only the values of the levels under the one that it sets', function (FeatureScope $scope, array $kept) {
    Feature::define('surveys', false);
    $levels = [
        new FeatureScope('acme'),
        new FeatureScope('acme', 1),
        new FeatureScope('acme', 1, 7),
        new FeatureScope('acme', 12),
        new FeatureScope('acme', 12, 7),
        new FeatureScope('acme-2'),
        new FeatureScope('acme-2', 1),
    ];
    Feature::for($levels)->activate(['reservations', 'surveys'], 'before');

    app(FeatureWriter::class)->set('reservations', $scope, 'after');

    expect(storedLevels('reservations'))->toEqual($kept)
        ->and(storedLevels('surveys'))->toHaveCount(count($levels));
})->with([
    'tenant' => [new FeatureScope('acme'), [
        'tenant:acme'          => '"after"',
        'tenant:acme-2'        => '"before"',
        'tenant:acme-2|site:1' => '"before"',
    ]],
    'site' => [new FeatureScope('acme', 1), [
        'tenant:acme'                      => '"before"',
        'tenant:acme|site:1'               => '"after"',
        'tenant:acme|site:12'              => '"before"',
        'tenant:acme|site:12|department:7' => '"before"',
        'tenant:acme-2'                    => '"before"',
        'tenant:acme-2|site:1'             => '"before"',
    ]],
    'department' => [new FeatureScope('acme', 1, 7), [
        'tenant:acme'                      => '"before"',
        'tenant:acme|site:1'               => '"before"',
        'tenant:acme|site:1|department:7'  => '"after"',
        'tenant:acme|site:12'              => '"before"',
        'tenant:acme|site:12|department:7' => '"before"',
        'tenant:acme-2'                    => '"before"',
        'tenant:acme-2|site:1'             => '"before"',
    ]],
]);

it('changes nothing when it cannot reset the levels under the one that it sets', function () {
    $tenant = new FeatureScope('acme');
    Feature::for([$tenant, new FeatureScope('acme', 1)])->deactivate('reservations');
    // The table disappears after the value is set and before the levels are deleted.
    Event::listen(FeatureUpdated::class, fn () => config(['pennant.stores.database.table' => 'missing']));

    expect(fn () => app(FeatureWriter::class)->set('reservations', $tenant, true))->toThrow(QueryException::class);

    config(['pennant.stores.database.table' => 'features']);
    expect(Feature::for($tenant)->active('reservations'))->toBeFalse()
        ->and(storedLevels('reservations'))->toBe(['tenant:acme' => 'false', 'tenant:acme|site:1' => 'false']);
});
