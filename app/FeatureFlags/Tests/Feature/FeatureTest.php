<?php

use App\FeatureFlags\FeatureFlagsServiceProvider;
use App\FeatureFlags\FeatureScope;
use App\FeatureFlags\FeatureWriter;
use App\OrgUnits\Models\Department;
use App\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\File;
use Laravel\Pennant\Feature;
use Tests\Concerns\InteractsWithTenants;
use Tests\Concerns\UsesPassportKeys;
use Tests\Support\TenantUser;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\getJson;

uses(InteractsWithTenants::class, UsesPassportKeys::class);

const FEATURES = '/api/tenants/acme/features';

beforeEach(function () {
    Feature::define('reservations', fn (FeatureScope $scope): mixed => $scope->inherited('reservations'));

    // The tenant has the site 1 with the department 1, and the site 2 with the department 2.
    $tenant = Tenant::factory()->create(['id' => 'acme']);
    $tenant->run(fn () => Department::factory()->count(2)->create());
    TenantUser::actingAs($tenant);
});

it('lists the features by name, with their value', function () {
    Feature::define('access', fn (FeatureScope $scope): string => 'weekends');

    getJson(FEATURES)->assertOk()->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => [
            ['name' => 'access', 'active' => true, 'value' => 'weekends'],
            ['name' => 'reservations', 'active' => false, 'value' => false],
        ],
        'errors' => null,
    ]);
});

it('lists the features of the most specific level that the query names', function () {
    $globex = Tenant::factory()->create(['id' => 'globex']);
    $globex->run(fn () => Department::factory()->create());
    app(FeatureWriter::class)->set('reservations', new FeatureScope('acme', 1), true);
    app(FeatureWriter::class)->set('reservations', new FeatureScope('acme', 2, 2), true);

    $isActive = fn (string $url): bool => getJson($url)->assertOk()->json('data.0.active') === true;
    $active = array_filter([
        'tenant'       => FEATURES,
        'site 1'       => FEATURES . '?site=1',
        'department 1' => FEATURES . '?site=1&department=1',
        'site 2'       => FEATURES . '?site=2',
        'department 2' => FEATURES . '?site=2&department=2',
    ], $isActive);

    TenantUser::actingAs($globex);
    $activeInGlobex = array_filter(['/api/tenants/globex/features', '/api/tenants/globex/features?site=1'], $isActive);

    expect(array_keys($active))->toBe(['site 1', 'department 1', 'department 2'])
        ->and($activeInGlobex)->toBe([]);
});

it('lists the feature classes of the modules', function () {
    $appPath = storage_path('framework/testing/app-' . getmypid());
    $class = $appPath . '/Sample/Features/Surveys.php';
    File::ensureDirectoryExists(dirname($class));
    File::put($class, <<<'PHP'
        <?php

        namespace App\Sample\Features;

        #[\Laravel\Pennant\Attributes\Name('surveys')]
        class Surveys
        {
            public function resolve(\App\FeatureFlags\FeatureScope $scope): mixed
            {
                return $scope->inherited('surveys');
            }
        }
        PHP);

    try {
        require $class;
        app()->useAppPath($appPath);
        app()->register(FeatureFlagsServiceProvider::class, force: true);
    } finally {
        File::deleteDirectory($appPath);
    }

    app(FeatureWriter::class)->set('surveys', new FeatureScope('acme'), true);

    getJson(FEATURES . '?site=1')->assertOk()->assertJsonPath('data', [
        ['name' => 'reservations', 'active' => false, 'value' => false],
        ['name' => 'surveys', 'active' => true, 'value' => true],
    ]);
});

it('returns 404 for a level that does not exist, and stores nothing', function (string $url) {
    getJson($url)->assertNotFound()->assertJsonPath('success', false);

    // The request leaves its tenant as the current one, and the features are in the central database.
    tenancy()->end();
    assertDatabaseCount('features', 0);
})->with([
    'tenant'                    => '/api/tenants/globex/features',
    'site'                      => FEATURES . '?site=3',
    'site 0'                    => FEATURES . '?site=0',
    'department'                => FEATURES . '?site=1&department=3',
    'department of other site'  => FEATURES . '?site=1&department=2',
    'site of a department only' => FEATURES . '?site=3&department=1',
]);

it('returns 422 for a level that is not valid, and stores nothing', function (string $query, string $field) {
    getJson(FEATURES . $query)->assertUnprocessable()->assertJsonValidationErrors($field);

    // The request leaves its tenant as the current one, and the features are in the central database.
    tenancy()->end();
    assertDatabaseCount('features', 0);
})->with([
    'department without its site' => ['?department=1', 'site'],
    'empty site'                  => ['?site=', 'site'],
    'empty department'            => ['?site=1&department=', 'department'],
    'slug of a site'              => ['?site=olivos', 'site'],
    'site too long'               => ['?site=99999999999999999999', 'site'],
    'list of sites'               => ['?site[]=1', 'site'],
]);
