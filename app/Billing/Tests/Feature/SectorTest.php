<?php

use App\Auth\Models\User;
use App\Billing\Models\Expense;
use App\Billing\Models\Period;
use App\Billing\Models\Sector;
use App\Billing\Models\UnitCoefficient;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Building;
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

function sectorsUrl(Site $site, ?Sector $sector = null): string
{
    return "/api/tenants/acme/billing/sites/{$site->id}/sectors" . ($sector === null ? '' : "/{$sector->id}");
}

/**
 * The user that sends the requests of the test.
 */
function sectorsUser(): User
{
    return User::query()->findOrFail(auth()->id());
}

/**
 * A condominium whose accountant is the user of the requests.
 */
function sectorsSite(): Site
{
    $site = Site::factory()->create();
    SiteRole::factory()->for($site)->for(sectorsUser())->create(['role' => SiteRole::ROLE_ACCOUNTANT]);

    return $site;
}

function generalSector(Site $site): Sector
{
    return Sector::factory()->for($site)->create(['name' => 'General', 'is_general' => true]);
}

function sectorExpense(Sector $sector): Expense
{
    return Expense::factory()
        ->for(Period::factory()->create(['site_id' => $sector->site_id]))
        ->for($sector)
        ->create();
}

it('sets up the general sector of a condominium, one per tower and one that crosses towers', function () {
    $site = sectorsSite();
    [$north, $south] = Building::factory()->for($site)->count(2)->create();

    foreach ([
        ['name' => 'General', 'is_general' => true],
        ['name' => 'Torre Norte', 'is_general' => false, 'building_id' => $north->id],
        ['name' => 'Torre Sur', 'is_general' => false, 'building_id' => $south->id],
        ['name' => 'Cocheras', 'is_general' => false, 'building_id' => null],
    ] as $sector) {
        postJson(sectorsUrl($site), $sector)->assertCreated();
    }

    getJson(sectorsUrl($site))
        ->assertOk()
        ->assertJsonPath('data.*.name', ['Cocheras', 'General', 'Torre Norte', 'Torre Sur'])
        ->assertJsonPath('data.*.is_general', [false, true, false, false])
        ->assertJsonPath('data.*.building_id', [null, null, $north->id, $south->id]);
});

it('lists only the sectors of the condominium, by name and in pages', function () {
    $site = sectorsSite();
    $parking = Sector::factory()->for($site)->create(['name' => 'Cocheras']);
    $general = generalSector($site);
    Sector::factory()->create(['name' => 'Ascensores']);

    getJson(sectorsUrl($site) . '?per_page=1')->assertOk()->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => [['id' => $parking->id, 'name' => 'Cocheras', 'is_general' => false, 'building_id' => null]],
        'errors'  => null,
        'meta'    => ['current_page' => 1, 'last_page' => 2, 'per_page' => 1, 'total' => 2],
    ]);
    getJson(sectorsUrl($site) . '?per_page=1&page=2')->assertOk()->assertJsonPath('data.*.id', [$general->id]);
});

it('returns 422 for a page that is not valid', function (string $query, string $field) {
    getJson(sectorsUrl(sectorsSite()) . "?{$query}")->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    ['per_page=101', 'per_page'],
    ['page=0', 'page'],
]);

it('creates a sector in the condominium of the path', function (Closure $id) {
    $site = sectorsSite();
    $building = Building::factory()->for($site)->create();
    $response = postJson(sectorsUrl($site), [
        'name'        => 'Torre Norte',
        'is_general'  => false,
        'building_id' => $id($building),
        'site_id'     => Site::factory()->create()->id,
        'tenant_id'   => 'globex',
    ])->assertCreated();
    $sector = ['id' => $response->json('data.id'), 'name' => 'Torre Norte', 'is_general' => false, 'building_id' => $building->id];

    $response->assertExactJson(['success' => true, 'message' => null, 'data' => $sector, 'errors' => null]);
    assertDatabaseHas('BIL_sectors', [...$sector, 'tenant_id' => 'acme', 'site_id' => $site->id]);
})->with([
    'building id as a number' => [fn (Building $building): int => $building->id],
    'building id as text'     => [fn (Building $building): string => (string) $building->id],
]);

it('returns 422 and creates nothing when a field is not valid', function (array $sector, string $field) {
    postJson(sectorsUrl(sectorsSite()), [...['name' => 'Cocheras', 'is_general' => false], ...$sector])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    expect(Sector::query()->count())->toBe(0);
})->with([
    'no name'                       => [['name' => null], 'name'],
    'empty name'                    => [['name' => ' '], 'name'],
    'name that is not text'         => [['name' => ['Cocheras']], 'name'],
    'long name'                     => [['name' => str_repeat('a', 256)], 'name'],
    'name with a null byte'         => [['name' => "a\0b"], 'name'],
    'no is_general'                 => [['is_general' => null], 'is_general'],
    'is_general that is not a bool' => [['is_general' => 'general'], 'is_general'],
    'building that is not an id'    => [['building_id' => 'torre'], 'building_id'],
    'building that is out of range' => [['building_id' => '99999999999999999999'], 'building_id'],
    'more than one building'        => [['building_id' => [1, 2]], 'building_id'],
    'unknown building'              => [['building_id' => 999], 'building_id'],
]);

it('returns 422 when a new sector does not say its name or whether it is the general one', function () {
    postJson(sectorsUrl(sectorsSite()), [])->assertUnprocessable()->assertJsonValidationErrors(['name', 'is_general']);
});

it('returns 422 for a building of another condominium', function () {
    // The user is the accountant of both.
    $site = sectorsSite();
    $foreign = Building::factory()->for(sectorsSite())->create();
    $sector = Sector::factory()->for($site)->create(['name' => 'Cocheras']);

    $error = ['building_id' => 'The selected building id is invalid.'];
    postJson(sectorsUrl($site), ['name' => 'Torre', 'is_general' => false, 'building_id' => $foreign->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($error);
    patchJson(sectorsUrl($site, $sector), ['building_id' => $foreign->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($error);

    expect(Sector::query()->sole()->building_id)->toBeNull();
});

it('returns 422 for a name that another sector of the condominium has', function () {
    $site = sectorsSite();
    Sector::factory()->for($site)->create(['name' => 'Cocheras']);
    $second = Sector::factory()->for($site)->create(['name' => 'Bauleras']);

    $error = ['name' => 'The name has already been taken.'];
    postJson(sectorsUrl($site), ['name' => 'Cocheras', 'is_general' => false])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($error);
    putJson(sectorsUrl($site, $second), ['name' => 'Cocheras'])->assertUnprocessable()->assertJsonValidationErrors($error);

    expect($second->refresh()->name)->toBe('Bauleras');
    // In another condominium the name is free.
    postJson(sectorsUrl(sectorsSite()), ['name' => 'Cocheras', 'is_general' => false])->assertCreated();
});

it('returns 422 for a second general sector of the condominium', function () {
    $site = sectorsSite();
    generalSector($site);
    $parking = Sector::factory()->for($site)->create(['name' => 'Cocheras']);

    $error = ['is_general' => 'The condominium already has a general sector.'];
    postJson(sectorsUrl($site), ['name' => 'Todos', 'is_general' => true])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($error);
    patchJson(sectorsUrl($site, $parking), ['is_general' => true])->assertUnprocessable()->assertJsonValidationErrors($error);

    expect(Sector::query()->where('is_general', true)->pluck('name')->all())->toBe(['General']);
    // Another condominium has its own.
    postJson(sectorsUrl(sectorsSite()), ['name' => 'General', 'is_general' => true])->assertCreated();
});

it('returns 422 for a general sector of a building', function () {
    $site = sectorsSite();
    $building = Building::factory()->for($site)->create();
    $tower = Sector::factory()->for($site)->create(['name' => 'Torre', 'building_id' => $building->id]);

    $error = ['building_id' => 'The general sector cannot have a building.'];
    postJson(sectorsUrl($site), ['name' => 'General', 'is_general' => true, 'building_id' => $building->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($error);
    // It keeps its building.
    patchJson(sectorsUrl($site, $tower), ['is_general' => true])->assertUnprocessable()->assertJsonValidationErrors($error);
    expect(Sector::query()->sole()->is_general)->toBeFalse();

    $general = generalSector($site);
    patchJson(sectorsUrl($site, $general), ['building_id' => $building->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($error);
    expect($general->refresh()->building_id)->toBeNull();
});

it('makes a sector the general one when the condominium has none', function () {
    $site = sectorsSite();
    $building = Building::factory()->for($site)->create();
    $sector = Sector::factory()->for($site)->create(['name' => 'Todos', 'building_id' => $building->id]);

    patchJson(sectorsUrl($site, $sector), ['is_general' => true, 'building_id' => null])
        ->assertOk()
        ->assertJsonPath('data', ['id' => $sector->id, 'name' => 'Todos', 'is_general' => true, 'building_id' => null]);
});

it('returns 422 when the general sector would stop being the general one', function () {
    $site = sectorsSite();
    $general = generalSector($site);

    putJson(sectorsUrl($site, $general), ['name' => 'Todos', 'is_general' => false])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['is_general' => 'The general sector cannot stop being the general one.']);
    expect($general->refresh()->only(['name', 'is_general']))->toBe(['name' => 'General', 'is_general' => true]);

    // Its other fields do change, also when the request repeats that it is the general one.
    putJson(sectorsUrl($site, $general), ['name' => 'Todos', 'is_general' => true])
        ->assertOk()
        ->assertJsonPath('data.name', 'Todos');
});

it('returns 422 when another request takes the name after the validation', function () {
    $site = sectorsSite();
    $sector = Sector::factory()->for($site)->create(['name' => 'Cocheras']);
    $takeName = function (string $name) use ($site): void {
        Sector::factory()->for($site)->createQuietly(['name' => $name]);
    };
    Sector::creating(fn () => $takeName('Bauleras'));
    Sector::updating(fn () => $takeName('Locales'));

    $error = ['name' => 'The name has already been taken.'];
    postJson(sectorsUrl($site), ['name' => 'Bauleras', 'is_general' => false])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($error);
    putJson(sectorsUrl($site, $sector), ['name' => 'Locales'])->assertUnprocessable()->assertJsonValidationErrors($error);

    expect($sector->refresh()->name)->toBe('Cocheras');
});

it('returns 422 when another request deletes the building after the validation', function () {
    $site = sectorsSite();
    $building = Building::factory()->for($site)->create();
    Sector::creating(function () use ($building): void {
        $building->delete();
    });

    postJson(sectorsUrl($site), ['name' => 'Torre', 'is_general' => false, 'building_id' => $building->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['building_id' => 'The selected building id is invalid.']);

    expect(Sector::query()->count())->toBe(0);
});

it('returns 500 when the database fails for another reason', function () {
    $site = sectorsSite();
    $sector = Sector::factory()->for($site)->create();
    $loseTable = function (): void {
        Schema::rename('BIL_sectors', 'BIL_lost_sectors');
    };
    Sector::creating($loseTable);
    Sector::deleting($loseTable);

    postJson(sectorsUrl($site), ['name' => 'Cocheras', 'is_general' => false])->assertInternalServerError();
    deleteJson(sectorsUrl($site, $sector))->assertInternalServerError();
});

it('shows a sector', function () {
    $site = sectorsSite();
    $building = Building::factory()->for($site)->create();
    $sector = Sector::factory()->for($site)->create(['name' => 'Torre', 'building_id' => $building->id]);

    getJson(sectorsUrl($site, $sector))->assertOk()->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => ['id' => $sector->id, 'name' => 'Torre', 'is_general' => false, 'building_id' => $building->id],
        'errors'  => null,
    ]);
});

it('updates only the fields of the request, and never the condominium', function () {
    $site = sectorsSite();
    $otherSite = sectorsSite();
    $building = Building::factory()->for($site)->create();
    $sector = Sector::factory()->for($site)->create(['name' => 'Torre', 'building_id' => $building->id]);

    patchJson(sectorsUrl($site, $sector), ['name' => 'Torre Norte', 'site_id' => $otherSite->id])
        ->assertOk()
        ->assertJsonPath('data', [
            'id' => $sector->id, 'name' => 'Torre Norte', 'is_general' => false, 'building_id' => $building->id,
        ]);
    expect($sector->refresh()->site_id)->toBe($site->id);

    // Its own name is not a repeated one, and a null building takes it out of the tower.
    putJson(sectorsUrl($site, $sector), ['name' => 'Torre Norte', 'building_id' => null])
        ->assertOk()
        ->assertJsonPath('data.building_id', null);
    putJson(sectorsUrl($site, $sector), ['name' => '', 'is_general' => null])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'is_general']);
});

it('deletes a sector', function () {
    $site = sectorsSite();
    $sector = Sector::factory()->for($site)->create();

    deleteJson(sectorsUrl($site, $sector))->assertNoContent();

    assertModelMissing($sector);
});

it('returns 409 for the general sector, which is not deleted', function () {
    $site = sectorsSite();
    $general = generalSector($site);

    deleteJson(sectorsUrl($site, $general))
        ->assertConflict()
        ->assertJsonPath('message', 'The general sector of the condominium cannot be deleted.');

    assertModelExists($general);
});

it('returns 409 for a sector in use, which is not deleted', function (Closure $use) {
    $site = sectorsSite();
    $sector = Sector::factory()->for($site)->create();
    $use($sector);

    deleteJson(sectorsUrl($site, $sector))
        ->assertConflict()
        ->assertJsonPath('message', 'The sector has coefficients or expenses and cannot be deleted.');

    assertModelExists($sector);
})->with([
    'coefficient'     => [fn (Sector $sector) => UnitCoefficient::factory()->for($sector)->create()],
    'expense'         => [fn (Sector $sector) => sectorExpense($sector)],
    'deleted expense' => [fn (Sector $sector) => sectorExpense($sector)->delete()],
]);

it('returns 404 for a sector of another condominium, and leaves it as it is', function () {
    // The user is the accountant of both: only the path is wrong.
    $site = sectorsSite();
    $sector = Sector::factory()->for(sectorsSite())->create(['name' => 'Cocheras']);

    getJson(sectorsUrl($site, $sector))->assertNotFound();
    putJson(sectorsUrl($site, $sector), ['name' => 'Bauleras'])->assertNotFound();
    patchJson(sectorsUrl($site, $sector), ['name' => 'Bauleras'])->assertNotFound();
    deleteJson(sectorsUrl($site, $sector))->assertNotFound();

    assertDatabaseHas('BIL_sectors', ['id' => $sector->id, 'name' => 'Cocheras']);
});

it('returns 404 for a sector or a condominium that does not exist', function (string $id) {
    getJson(sectorsUrl(sectorsSite()) . '/' . $id)->assertNotFound()->assertJsonPath('success', false);
    getJson("/api/tenants/acme/billing/sites/{$id}/sectors")->assertNotFound();
    postJson("/api/tenants/acme/billing/sites/{$id}/sectors", ['name' => 'Cocheras', 'is_general' => false])->assertNotFound();
})->with([
    'unknown'                 => '999',
    'text'                    => 'cocheras',
    'too long for the column' => '99999999999999999999',
]);

it('answers each user as their link with the condominium allows', function (Closure $link, bool $reads, bool $writes) {
    $site = Site::factory()->create();
    $sector = Sector::factory()->for($site)->create(['name' => 'Cocheras']);
    $link(sectorsUser(), $site);

    getJson(sectorsUrl($site))->assertStatus($reads ? 200 : 403);
    getJson(sectorsUrl($site, $sector))->assertStatus($reads ? 200 : 403);
    postJson(sectorsUrl($site), ['name' => 'Bauleras', 'is_general' => false])->assertStatus($writes ? 201 : 403);
    putJson(sectorsUrl($site, $sector), ['name' => 'Locales'])->assertStatus($writes ? 200 : 403);
    patchJson(sectorsUrl($site, $sector), ['name' => 'Oficinas'])->assertStatus($writes ? 200 : 403);
    deleteJson(sectorsUrl($site, $sector))->assertStatus($writes ? 204 : 403);

    expect(Sector::query()->pluck('name')->all())->toBe($writes ? ['Bauleras'] : ['Cocheras']);
})->with(function (): array {
    $role = fn (string $role): Closure => fn (User $user, Site $site): SiteRole => SiteRole::factory()
        ->for($site)
        ->for($user)
        ->create(['role' => $role]);
    $areaRole = fn (string $role): Closure => fn (User $user, Site $site): SiteRole => SiteRole::factory()
        ->for(Department::factory()->for($site))
        ->for($user)
        ->create(['role' => $role]);

    return [
        'manager of the tenant'              => [fn (User $user) => TenantRole::factory()->for($user)->create(), true, true],
        'administrator'                      => [$role(SiteRole::ROLE_ADMINISTRATOR), true, true],
        'accountant'                         => [$role(SiteRole::ROLE_ACCOUNTANT), true, true],
        'treasurer'                          => [$role(SiteRole::ROLE_TREASURER), true, false],
        'committee'                          => [$role(SiteRole::ROLE_COMMITTEE), true, false],
        'caretaker'                          => [$role(SiteRole::ROLE_CARETAKER), true, false],
        'administrator of one internal area' => [$areaRole(SiteRole::ROLE_ADMINISTRATOR), true, false],
        'accountant of one internal area'    => [$areaRole(SiteRole::ROLE_ACCOUNTANT), true, false],
        'staff'                              => [$role(SiteRole::ROLE_STAFF), false, false],
        'holder of a unit'                   => [fn (User $user, Site $site) => UnitHolder::factory()
            ->for(Unit::factory()->for($site))
            ->for(Person::factory()->for($user))
            ->create(), false, false],
        'accountant of another condominium' => [fn () => sectorsSite(), false, false],
        'user without a link'               => [fn () => null, false, false],
    ];
});

it('answers 401 without a token', function () {
    $site = Site::factory()->create();
    auth()->forgetGuards();

    getJson(sectorsUrl($site))->assertUnauthorized();
});
