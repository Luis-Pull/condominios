<?php

use App\FeatureFlags\FeatureScope;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Tenancy\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Laravel\Pennant\Feature;
use Symfony\Component\Console\Exception\RuntimeException;
use Tests\Concerns\InteractsWithTenants;

use function Pest\Laravel\assertDatabaseCount;

uses(InteractsWithTenants::class);

beforeEach(function () {
    Feature::define('reservations', fn (FeatureScope $scope): mixed => $scope->inherited('reservations'));

    // The tenant has the site 1 with the department 1, and the site 2 with the department 2.
    Tenant::factory()->create(['id' => 'acme'])->run(fn () => Department::factory()->count(2)->create());
});

it('sets the feature at the level that it names, and resets the levels under it', function (string $options, string $level, array $active) {
    $levels = [
        'tenant'       => new FeatureScope('acme'),
        'site 1'       => new FeatureScope('acme', 1),
        'department 1' => new FeatureScope('acme', 1, 1),
        'site 2'       => new FeatureScope('acme', 2),
        'department 2' => new FeatureScope('acme', 2, 2),
    ];
    $activeLevels = fn (): array => array_keys(array_filter($levels, fn (FeatureScope $scope): bool => Feature::for($scope)->active('reservations')));
    expect($activeLevels())->toBe([]);

    $exitCode = Artisan::call("features:activate reservations acme {$options}");

    expect($exitCode)->toBe(Command::SUCCESS)
        ->and(Artisan::output())->toContain("Feature [reservations] activated for [{$level}].")
        ->and($activeLevels())->toBe($active);

    $exitCode = Artisan::call("features:deactivate reservations acme {$options}");

    expect($exitCode)->toBe(Command::SUCCESS)
        ->and(Artisan::output())->toContain("Feature [reservations] deactivated for [{$level}].")
        ->and($activeLevels())->toBe([]);
})->with([
    'tenant'     => ['', 'tenant:acme', ['tenant', 'site 1', 'department 1', 'site 2', 'department 2']],
    'site'       => ['--site=1', 'tenant:acme|site:1', ['site 1', 'department 1']],
    'department' => ['--site=1 --department=1', 'tenant:acme|site:1|department:1', ['department 1']],
]);

it('fails for a feature or a level that does not exist, and stores nothing', function (string $command, string $arguments, string $message) {
    $exitCode = Artisan::call("{$command} {$arguments}");

    expect($exitCode)->toBe(Command::FAILURE)
        ->and(Artisan::output())->toContain($message);

    assertDatabaseCount('features', 0);
})->with(['features:activate', 'features:deactivate'])->with([
    'unknown feature'            => ['reservation acme', 'The feature [reservation] is not defined.'],
    'unknown tenant'             => ['reservations globex', 'The tenant [globex] does not exist.'],
    'unknown site'               => ['reservations acme --site=3', 'The tenant [acme] has no site [3].'],
    'slug of a site'             => ['reservations acme --site=olivos', 'The tenant [acme] has no site [olivos].'],
    'empty site'                 => ['reservations acme --site=', 'The tenant [acme] has no site [].'],
    'unknown department'         => ['reservations acme --site=1 --department=3', 'The site [1] has no department [3].'],
    'department of another site' => ['reservations acme --site=1 --department=2', 'The site [1] has no department [2].'],
    'department without a site'  => ['reservations acme --department=1', 'The option --department needs the option --site.'],
]);

it('rejects the option of a site without its id, which would set the whole tenant', function () {
    expect(fn () => Artisan::call('features:activate reservations acme --site'))
        ->toThrow(RuntimeException::class, 'The "--site" option requires a value.');

    assertDatabaseCount('features', 0);
});

it('does not find the site of another tenant', function () {
    Tenant::factory()->create(['id' => 'globex'])->run(fn () => Site::factory()->count(3)->create());

    $exitCode = Artisan::call('features:activate reservations acme --site=3');

    expect($exitCode)->toBe(Command::FAILURE)
        ->and(Artisan::output())->toContain('The tenant [acme] has no site [3].');
});
