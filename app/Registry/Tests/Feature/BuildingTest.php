<?php

use App\Auth\Models\User;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Building;
use App\Registry\Models\CommonArea;
use App\Registry\Models\Person;
use App\Registry\Models\SiteRole;
use App\Registry\Models\TenantRole;
use App\Registry\Models\Unit;
use App\Registry\Models\UnitHolder;
use App\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\InteractsWithTenants;
use Tests\Concerns\UsesPassportKeys;
use Tests\Support\TenantUser;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertModelExists;
use function Pest\Laravel\assertModelMissing;
use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\patchJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

uses(InteractsWithTenants::class, UsesPassportKeys::class);

beforeEach(function () {
    // The records of a test are created in this tenant, and a request to it leaves it as the current one.
    tenancy()->initialize($tenant = Tenant::factory()->create(['id' => 'acme']));
    TenantUser::actingAs($tenant);
});

function buildingsUrl(Site $site, ?Building $building = null): string
{
    return "/api/tenants/acme/registry/sites/{$site->id}/buildings" . ($building === null ? '' : "/{$building->id}");
}

/**
 * The user that sends the requests of the test.
 */
function buildingsUser(): User
{
    return User::query()->findOrFail(auth()->id());
}

/**
 * A condominium that the user of the requests administers.
 */
function administeredSite(): Site
{
    $site = Site::factory()->create();
    SiteRole::factory()->for($site)->for(buildingsUser())->create(['role' => SiteRole::ROLE_ADMINISTRATOR]);

    return $site;
}

/**
 * @return Closure(User, Site): SiteRole
 */
function siteRoleLink(string $role): Closure
{
    return fn (User $user, Site $site): SiteRole => SiteRole::factory()->for($site)->for($user)->create(['role' => $role]);
}

it('lists the buildings of the condominium by name, in pages', function () {
    $site = administeredSite();
    Building::factory()->create();
    $south = Building::factory()->for($site)->create(['name' => 'Torre Sur']);
    $north = Building::factory()->for($site)->create(['name' => 'Torre Norte', 'status' => Building::STATUS_INACTIVE]);

    getJson(buildingsUrl($site))->assertOk()->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => [
            ['id' => $north->id, 'name' => 'Torre Norte', 'status' => 'inactive'],
            ['id' => $south->id, 'name' => 'Torre Sur', 'status' => 'active'],
        ],
        'errors' => null,
        'meta'   => ['current_page' => 1, 'last_page' => 1, 'per_page' => 15, 'total' => 2],
    ]);

    getJson(buildingsUrl($site) . '?per_page=1&page=2')
        ->assertOk()
        ->assertJsonPath('data.*.name', ['Torre Sur'])
        ->assertJsonPath('meta', ['current_page' => 2, 'last_page' => 2, 'per_page' => 1, 'total' => 2]);
});

it('lists only the buildings with the status that is asked', function (string $status, string $name) {
    $site = administeredSite();
    Building::factory()->for($site)->create(['name' => 'Torre Norte']);
    Building::factory()->for($site)->create(['name' => 'Torre Sur', 'status' => Building::STATUS_INACTIVE]);
    // Another condominium has buildings with both.
    Building::factory()->create();
    Building::factory()->create(['status' => Building::STATUS_INACTIVE]);

    getJson(buildingsUrl($site) . "?status={$status}")
        ->assertOk()
        ->assertJsonPath('data.*.name', [$name])
        ->assertJsonPath('meta.total', 1);
})->with([['active', 'Torre Norte'], ['inactive', 'Torre Sur']]);

it('returns 422 for a filter or a page that is not valid', function (string $query, string $field) {
    getJson(buildingsUrl(administeredSite()) . "?{$query}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'unknown status'   => ['status=demolished', 'status'],
    'list of statuses' => ['status[]=active', 'status'],
    'size of page'     => ['per_page=101', 'per_page'],
    'page'             => ['page=0', 'page'],
]);

it('creates an active building in the condominium of the path', function () {
    $site = administeredSite();
    $otherSite = Site::factory()->create();
    $response = postJson(buildingsUrl($site), ['name' => 'Torre A', 'site_id' => $otherSite->id, 'tenant_id' => 'globex'])
        ->assertCreated();
    $id = $response->json('data.id');

    $response->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => ['id' => $id, 'name' => 'Torre A', 'status' => 'active'],
        'errors'  => null,
    ]);
    assertDatabaseHas('REG_buildings', [
        'id'        => $id,
        'tenant_id' => 'acme',
        'site_id'   => $site->id,
        'name'      => 'Torre A',
        'status'    => 'active',
    ]);
});

it('creates a building with the status of the request', function () {
    postJson(buildingsUrl(administeredSite()), ['name' => 'Torre A', 'status' => 'inactive'])
        ->assertCreated()
        ->assertJsonPath('data.status', 'inactive');
});

it('returns 422 and creates nothing when a field is not valid', function (array $building, string $field) {
    postJson(buildingsUrl(administeredSite()), $building)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    expect(Building::query()->count())->toBe(0);
})->with([
    'no name'               => [['status' => 'active'], 'name'],
    'empty name'            => [['name' => ' '], 'name'],
    'name that is not text' => [['name' => ['Torre A']], 'name'],
    'long name'             => [['name' => str_repeat('a', 256)], 'name'],
    'unknown status'        => [['name' => 'Torre A', 'status' => 'demolished'], 'status'],
    'empty status'          => [['name' => 'Torre A', 'status' => ''], 'status'],
]);

it('returns 422 only when another building of the same condominium has the name', function () {
    $site = administeredSite();
    Building::factory()->for($site)->create(['name' => 'Torre A']);
    $second = Building::factory()->for($site)->create(['name' => 'Torre B']);
    Building::factory()->create(['name' => 'Torre C']);

    $error = ['name' => 'The name has already been taken.'];
    postJson(buildingsUrl($site), ['name' => 'Torre A'])->assertUnprocessable()->assertJsonValidationErrors($error);
    putJson(buildingsUrl($site, $second), ['name' => 'Torre A'])->assertUnprocessable()->assertJsonValidationErrors($error);
    postJson(buildingsUrl($site), ['name' => 'Torre C'])->assertCreated();

    expect($second->refresh()->name)->toBe('Torre B');
});

it('returns 422 when another request takes the name after the validation', function () {
    $site = administeredSite();
    $building = Building::factory()->for($site)->create(['name' => 'Torre A']);
    $takeName = function (string $name) use ($site): void {
        Building::factory()->for($site)->createQuietly(['name' => $name]);
    };
    Building::creating(fn () => $takeName('Torre B'));
    Building::updating(fn () => $takeName('Torre C'));

    $error = ['name' => 'The name has already been taken.'];
    postJson(buildingsUrl($site), ['name' => 'Torre B'])->assertUnprocessable()->assertJsonValidationErrors($error);
    putJson(buildingsUrl($site, $building), ['name' => 'Torre C'])->assertUnprocessable()->assertJsonValidationErrors($error);

    expect(Building::query()->orderBy('name')->pluck('name')->all())->toBe(['Torre A', 'Torre B', 'Torre C']);
});

it('returns 404 when another request deletes the condominium while a building is created', function () {
    TenantRole::factory()->for(buildingsUser())->create();
    $site = Site::factory()->create();
    Building::creating(function () use ($site): void {
        $site->delete();
    });

    postJson(buildingsUrl($site), ['name' => 'Torre A'])->assertNotFound()->assertJsonPath('message', 'Not Found');

    expect(Building::query()->count())->toBe(0);
});

it('shows a building', function () {
    $site = administeredSite();
    $building = Building::factory()->for($site)->create(['name' => 'Torre A']);

    getJson(buildingsUrl($site, $building))->assertOk()->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => ['id' => $building->id, 'name' => 'Torre A', 'status' => 'active'],
        'errors'  => null,
    ]);
});

it('updates only the fields of the request, and never the condominium', function () {
    $site = administeredSite();
    $otherSite = administeredSite();
    $building = Building::factory()->for($site)->create(['name' => 'Torre A', 'status' => Building::STATUS_INACTIVE]);

    patchJson(buildingsUrl($site, $building), ['name' => 'Torre B', 'site_id' => $otherSite->id])
        ->assertOk()
        ->assertJsonPath('data', ['id' => $building->id, 'name' => 'Torre B', 'status' => 'inactive']);
    assertDatabaseHas('REG_buildings', ['id' => $building->id, 'site_id' => $site->id, 'name' => 'Torre B', 'status' => 'inactive']);

    // Its own name is not a repeated one.
    putJson(buildingsUrl($site, $building), ['name' => 'Torre B', 'status' => 'active'])
        ->assertOk()
        ->assertJsonPath('data.status', 'active');
    putJson(buildingsUrl($site, $building), ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors('name');
});

it('deletes a building that is not in use', function () {
    $site = administeredSite();
    $building = Building::factory()->for($site)->create();

    deleteJson(buildingsUrl($site, $building))->assertNoContent();

    assertModelMissing($building);
});

it('returns 409 and keeps the building when it is in use, and lets it be made inactive', function (Closure $use) {
    $site = administeredSite();
    $building = Building::factory()->for($site)->create();
    $use($building);

    deleteJson(buildingsUrl($site, $building))->assertConflict()->assertExactJson([
        'success' => false,
        'message' => 'The building is in use and cannot be deleted. Make it inactive instead.',
        'data'    => null,
        'errors'  => null,
    ]);
    assertModelExists($building);

    patchJson(buildingsUrl($site, $building), ['status' => 'inactive'])->assertOk()->assertJsonPath('data.status', 'inactive');
})->with([
    'unit'         => fn (Building $building) => Unit::factory()->for($building)->create(),
    'deleted unit' => fn (Building $building) => Unit::factory()->for($building)->create()->delete(),
    'common area'  => fn (Building $building) => CommonArea::factory()->for($building)->create(),
]);

it('returns 500 when the database fails to create or delete a building for another reason', function () {
    $site = administeredSite();
    $building = Building::factory()->for($site)->create();
    $loseTable = fn () => Schema::rename('REG_buildings', 'REG_lost_buildings');
    Building::creating($loseTable);
    Building::deleting($loseTable);

    // The deletion runs in a transaction, which brings the table back.
    deleteJson(buildingsUrl($site, $building))->assertInternalServerError();
    postJson(buildingsUrl($site), ['name' => 'Torre A'])->assertInternalServerError();
});

it('returns 404 for a building of another condominium, and leaves it as it is', function () {
    // The user administers both: only the path is wrong.
    $site = administeredSite();
    $building = Building::factory()->for(administeredSite())->create(['name' => 'Torre A']);

    getJson(buildingsUrl($site, $building))->assertNotFound();
    putJson(buildingsUrl($site, $building), ['name' => 'Torre B'])->assertNotFound();
    patchJson(buildingsUrl($site, $building), ['name' => 'Torre B'])->assertNotFound();
    deleteJson(buildingsUrl($site, $building))->assertNotFound();

    assertDatabaseHas('REG_buildings', ['id' => $building->id, 'name' => 'Torre A']);
});

it('returns 404 for a building or a condominium that does not exist', function (string $id) {
    $site = administeredSite();

    getJson(buildingsUrl($site) . '/' . $id)->assertNotFound()->assertJsonPath('success', false);
    getJson("/api/tenants/acme/registry/sites/{$id}/buildings")->assertNotFound();
    postJson("/api/tenants/acme/registry/sites/{$id}/buildings", ['name' => 'Torre A'])->assertNotFound();
})->with([
    'unknown'                 => '999',
    'text'                    => 'torre',
    'too long for the column' => '99999999999999999999',
]);

it('answers each user as their link with the condominium allows', function (Closure $link, bool $reads, bool $writes) {
    $site = Site::factory()->create();
    $building = Building::factory()->for($site)->create(['name' => 'Torre A']);
    $link(buildingsUser(), $site);

    getJson(buildingsUrl($site))->assertStatus($reads ? 200 : 403);
    getJson(buildingsUrl($site, $building))->assertStatus($reads ? 200 : 403);
    postJson(buildingsUrl($site), ['name' => 'Torre B'])->assertStatus($writes ? 201 : 403);
    putJson(buildingsUrl($site, $building), ['name' => 'Torre C'])->assertStatus($writes ? 200 : 403);
    patchJson(buildingsUrl($site, $building), ['name' => 'Torre D'])->assertStatus($writes ? 200 : 403);
    deleteJson(buildingsUrl($site, $building))->assertStatus($writes ? 204 : 403);

    expect(Building::query()->pluck('name')->all())->toBe($writes ? ['Torre B'] : ['Torre A']);
})->with([
    'manager of the tenant' => [fn (User $user) => TenantRole::factory()->for($user)->create(), true, true],
    'administrator'         => [siteRoleLink(SiteRole::ROLE_ADMINISTRATOR), true, true],
    'accountant'            => [siteRoleLink(SiteRole::ROLE_ACCOUNTANT), true, false],
    'treasurer'             => [siteRoleLink(SiteRole::ROLE_TREASURER), true, false],
    'committee'             => [siteRoleLink(SiteRole::ROLE_COMMITTEE), true, false],
    'caretaker'             => [siteRoleLink(SiteRole::ROLE_CARETAKER), true, false],
    'staff'                 => [siteRoleLink(SiteRole::ROLE_STAFF), true, false],
    'holder of a unit'      => [fn (User $user, Site $site) => UnitHolder::factory()
        ->for(Unit::factory()->for($site))
        ->for(Person::factory()->for($user))
        ->create(), true, false],
    'administrator of one internal area' => [fn (User $user, Site $site) => SiteRole::factory()
        ->for(Department::factory()->for($site))
        ->for($user)
        ->create(['role' => SiteRole::ROLE_ADMINISTRATOR]), true, false],
    'administrator of another condominium' => [fn () => administeredSite(), false, false],
    'user without a link'                  => [fn () => null, false, false],
]);

it('answers 401 without a token', function () {
    $site = Site::factory()->create();
    auth()->forgetGuards();

    getJson(buildingsUrl($site))->assertUnauthorized();
});
