<?php

use App\Auth\Models\User;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Person;
use App\Registry\Models\SiteRole;
use App\Registry\Models\TenantRole;
use App\Registry\Models\Unit;
use App\Registry\Models\UnitHolder;
use App\Tenancy\Models\Tenant;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\InteractsWithTenants;
use Tests\Concerns\UsesPassportKeys;
use Tests\Support\TenantUser;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\patchJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

uses(InteractsWithTenants::class, UsesPassportKeys::class);

const READ_SITE = ['show site'];
const READ_ALL = ['show site', 'list departments', 'show department'];
const WRITE_DEPARTMENTS = ['create department', 'replace department', 'change department', 'delete department'];
const WRITE_SITE = ['replace site', 'change site', 'delete site'];

beforeEach(function () {
    tenancy()->initialize(Tenant::factory()->create(['id' => 'acme']));

    foreach (['Aromos', 'Olivos'] as $name) {
        $site = Site::factory()->create(['name' => $name, 'slug' => strtolower($name)]);
        Department::factory()->for($site)->create(['name' => 'Finance', 'slug' => 'finance']);
        Unit::factory()->for($site)->create();
    }
});

function siteNamed(string $name): Site
{
    return Site::query()->where('name', $name)->sole();
}

/**
 * Send the next requests as a user who is, in Olivos, what the name says: a role of the site, a kind of holder,
 * or `manager`, who is one of the tenant.
 *
 * @param  array<string, mixed>  $attributes
 */
function actingInOlivosAs(string $who, array $attributes = []): User
{
    $user = TenantUser::actingAs(Tenant::query()->findOrFail('acme'));
    $olivos = siteNamed('Olivos');

    match ($who) {
        'nobody'                 => null,
        TenantRole::ROLE_MANAGER => TenantRole::factory()->for($user)->create($attributes),
        UnitHolder::ROLE_OWNER,
        UnitHolder::ROLE_RENTER,
        UnitHolder::ROLE_OCCUPANT => UnitHolder::factory()
            ->for(Unit::query()->where('site_id', $olivos->id)->sole())
            ->for(Person::factory()->for($user))
            ->create(['role' => $who, ...$attributes]),
        default => SiteRole::factory()->for($olivos)->for($user)->create(['role' => $who, ...$attributes]),
    };

    return $user;
}

/**
 * The actions on a site and its department that are not refused. The requests that write have no valid field, so
 * the ones that are allowed answer 422 and change nothing; the deletions are sent last.
 *
 * @return list<string>
 */
function allowedActions(Site $site): array
{
    $siteUrl = "/api/tenants/acme/org-units/sites/{$site->id}";
    $departmentsUrl = "{$siteUrl}/departments";
    $departmentUrl = "{$departmentsUrl}/{$site->departments()->sole()->id}";

    $responses = [
        'show site'          => getJson($siteUrl),
        'list departments'   => getJson($departmentsUrl),
        'show department'    => getJson($departmentUrl),
        'create department'  => postJson($departmentsUrl, []),
        'replace department' => putJson($departmentUrl, ['name' => '']),
        'change department'  => patchJson($departmentUrl, ['name' => '']),
        'delete department'  => deleteJson($departmentUrl),
        'replace site'       => putJson($siteUrl, ['name' => '']),
        'change site'        => patchJson($siteUrl, ['name' => '']),
        'delete site'        => deleteJson($siteUrl),
    ];

    foreach ($responses as $response) {
        expect($response->status())->toBeIn([200, 204, 403, 409, 422]);
    }

    return array_keys(array_filter($responses, fn (TestResponse $response): bool => ! $response->isForbidden()));
}

it('answers each role in its condominium and in another one', function (string $who, array $inOlivos, array $inAromos) {
    actingInOlivosAs($who);

    expect(allowedActions(siteNamed('Olivos')))->toBe($inOlivos)
        ->and(allowedActions(siteNamed('Aromos')))->toBe($inAromos);
})->with([
    'manager'       => [TenantRole::ROLE_MANAGER, [...READ_ALL, ...WRITE_DEPARTMENTS, ...WRITE_SITE], [...READ_ALL, ...WRITE_DEPARTMENTS, ...WRITE_SITE]],
    'administrator' => [SiteRole::ROLE_ADMINISTRATOR, [...READ_ALL, ...WRITE_DEPARTMENTS], []],
    'accountant'    => [SiteRole::ROLE_ACCOUNTANT, READ_ALL, []],
    'treasurer'     => [SiteRole::ROLE_TREASURER, READ_ALL, []],
    'committee'     => [SiteRole::ROLE_COMMITTEE, READ_ALL, []],
    'caretaker'     => [SiteRole::ROLE_CARETAKER, READ_ALL, []],
    'staff'         => [SiteRole::ROLE_STAFF, READ_ALL, []],
    'owner'         => [UnitHolder::ROLE_OWNER, READ_SITE, []],
    'renter'        => [UnitHolder::ROLE_RENTER, READ_SITE, []],
    'occupant'      => [UnitHolder::ROLE_OCCUPANT, READ_SITE, []],
    'nobody'        => ['nobody', [], []],
]);

it('lists only the sites that the user may enter', function (string $who, array $names) {
    actingInOlivosAs($who);

    getJson('/api/tenants/acme/org-units/sites')
        ->assertOk()
        ->assertJsonPath('data.*.name', $names)
        ->assertJsonPath('meta.total', count($names));
})->with([
    'manager'       => [TenantRole::ROLE_MANAGER, ['Aromos', 'Olivos']],
    'administrator' => [SiteRole::ROLE_ADMINISTRATOR, ['Olivos']],
    'committee'     => [SiteRole::ROLE_COMMITTEE, ['Olivos']],
    'staff'         => [SiteRole::ROLE_STAFF, ['Olivos']],
    'owner'         => [UnitHolder::ROLE_OWNER, ['Olivos']],
    'nobody'        => ['nobody', []],
]);

it('lets only a manager create a site', function (string $who, int $status) {
    actingInOlivosAs($who);

    postJson('/api/tenants/acme/org-units/sites', ['name' => 'Cedros'])->assertStatus($status);

    expect(Site::query()->where('name', 'Cedros')->exists())->toBe($status === 201);
})->with([
    'manager'       => [TenantRole::ROLE_MANAGER, 201],
    'administrator' => [SiteRole::ROLE_ADMINISTRATOR, 403],
    'committee'     => [SiteRole::ROLE_COMMITTEE, 403],
    'staff'         => [SiteRole::ROLE_STAFF, 403],
    'owner'         => [UnitHolder::ROLE_OWNER, 403],
    'nobody'        => ['nobody', 403],
]);

it('refuses in the shared envelope, before it validates the fields', function () {
    actingInOlivosAs(UnitHolder::ROLE_OWNER);

    putJson('/api/tenants/acme/org-units/sites/' . siteNamed('Olivos')->id, ['slug' => 'aromos'])
        ->assertForbidden()
        ->assertExactJson([
            'success' => false,
            'message' => 'This action is unauthorized.',
            'data'    => null,
            'errors'  => null,
        ]);
});

it('gives nothing to a role or a holding that ended', function (string $who) {
    actingInOlivosAs($who, ['ends_on' => '2026-01-31']);

    expect(allowedActions(siteNamed('Olivos')))->toBe([]);
    getJson('/api/tenants/acme/org-units/sites')->assertOk()->assertJsonPath('data', []);
    postJson('/api/tenants/acme/org-units/sites', ['name' => 'Cedros'])->assertForbidden();
})->with([TenantRole::ROLE_MANAGER, SiteRole::ROLE_ADMINISTRATOR, UnitHolder::ROLE_OWNER]);

it('lets the administrator of one internal area read the departments, and write none', function () {
    actingInOlivosAs(SiteRole::ROLE_ADMINISTRATOR, ['department_id' => siteNamed('Olivos')->departments()->sole()->id]);

    expect(allowedActions(siteNamed('Olivos')))->toBe(READ_ALL);
});

it('documents the 403 of the routes that require a role', function () {
    config([
        'l5-swagger.defaults.generate_always' => true,
        'l5-swagger.defaults.paths.docs'      => storage_path('framework/testing/api-docs'),
    ]);
    $documentation = getJson('/api/docs')->assertOk();

    $others = collect($documentation->collect('paths'))
        ->filter(fn (mixed $operations, string $path): bool => str_contains($path, '/org-units/'))
        ->flatMap(fn (mixed $operations, string $path): array => array_map(fn (string $method): string => "{$path}.{$method}", array_keys((array) $operations)))
        ->reject(fn (string $endpoint): bool => $documentation->json("paths.{$endpoint}.responses.403.\$ref") === '#/components/responses/Forbidden')
        ->values()
        ->all();

    // The list of sites refuses no user of the tenant: it is empty for the one who enters none.
    expect($others)->toBe(['/api/tenants/{tenant}/org-units/sites.get']);
});
