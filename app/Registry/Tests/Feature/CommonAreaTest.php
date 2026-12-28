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

function commonAreasUrl(Site $site, ?CommonArea $commonArea = null): string
{
    return "/api/tenants/acme/registry/sites/{$site->id}/common-areas" . ($commonArea === null ? '' : "/{$commonArea->id}");
}

/**
 * The user that sends the requests of the test.
 */
function commonAreasUser(): User
{
    return User::query()->findOrFail(auth()->id());
}

/**
 * A condominium that the user of the requests administers.
 */
function commonAreasSite(): Site
{
    $site = Site::factory()->create();
    SiteRole::factory()->for($site)->for(commonAreasUser())->create(['role' => SiteRole::ROLE_ADMINISTRATOR]);

    return $site;
}

/**
 * @param  Closure(Building, CommonArea): array<string, int|string>  $filters  From a building of the condominium and an area of another one
 */
function filteredCommonAreasUrl(Site $site, Closure $filters, Building $building, CommonArea $foreign): string
{
    return commonAreasUrl($site) . '?' . http_build_query($filters($building, $foreign));
}

it('lists the common areas of the condominium by name, in pages', function () {
    $site = commonAreasSite();
    $building = Building::factory()->for($site)->create();
    CommonArea::factory()->create();
    $park = CommonArea::factory()->for($site)->create(['name' => 'Parque', 'status' => CommonArea::STATUS_INACTIVE]);
    $lobby = CommonArea::factory()->for($building)->create(['name' => 'Lobby']);

    getJson(commonAreasUrl($site))->assertOk()->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => [
            ['id' => $lobby->id, 'name' => 'Lobby', 'building_id' => $building->id, 'status' => 'active'],
            ['id' => $park->id, 'name' => 'Parque', 'building_id' => null, 'status' => 'inactive'],
        ],
        'errors' => null,
        'meta'   => ['current_page' => 1, 'last_page' => 1, 'per_page' => 15, 'total' => 2],
    ]);

    getJson(commonAreasUrl($site) . '?per_page=1&page=2')
        ->assertOk()
        ->assertJsonPath('data.*.name', ['Parque'])
        ->assertJsonPath('meta', ['current_page' => 2, 'last_page' => 2, 'per_page' => 1, 'total' => 2]);
});

it('lists only the common areas that the filters choose', function (Closure $filters, array $names) {
    $site = commonAreasSite();
    $north = Building::factory()->for($site)->create();
    CommonArea::factory()->for($north)->create(['name' => 'Lobby Norte']);
    CommonArea::factory()->for($north)->create(['name' => 'Terraza Norte', 'status' => CommonArea::STATUS_INACTIVE]);
    CommonArea::factory()->for(Building::factory()->for($site))->create(['name' => 'Lobby Sur']);
    CommonArea::factory()->for($site)->create(['name' => 'Parque']);
    CommonArea::factory()->for($site)->create(['name' => 'Piscina', 'status' => CommonArea::STATUS_INACTIVE]);
    // Another condominium has areas of both kinds.
    $foreign = CommonArea::factory()->for(Building::factory())->create();
    CommonArea::factory()->create();

    getJson(filteredCommonAreasUrl($site, $filters, $north, $foreign))
        ->assertOk()
        ->assertJsonPath('data.*.name', $names)
        ->assertJsonPath('meta.total', count($names));
})->with([
    'a building' => [
        fn (Building $north) => ['building_id' => $north->id],
        ['Lobby Norte', 'Terraza Norte'],
    ],
    'any building'           => [fn () => ['scope' => 'building'], ['Lobby Norte', 'Lobby Sur', 'Terraza Norte']],
    'the whole condominium'  => [fn () => ['scope' => 'site'], ['Parque', 'Piscina']],
    'a status'               => [fn () => ['status' => 'inactive'], ['Piscina', 'Terraza Norte']],
    'a building with status' => [
        fn (Building $north) => ['building_id' => $north->id, 'scope' => 'building', 'status' => 'active'],
        ['Lobby Norte'],
    ],
    'a building and the whole condominium' => [
        fn (Building $north) => ['building_id' => $north->id, 'scope' => 'site'],
        [],
    ],
    'a building of another condominium' => [
        fn (Building $north, CommonArea $foreign) => ['building_id' => $foreign->building_id],
        [],
    ],
]);

it('returns 422 for a filter or a page that is not valid', function (string $query, string $field) {
    getJson(commonAreasUrl(commonAreasSite()) . "?{$query}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'building that is not an id'    => ['building_id=torre', 'building_id'],
    'building that is out of range' => ['building_id=99999999999999999999', 'building_id'],
    'list of buildings'             => ['building_id[]=1', 'building_id'],
    'unknown scope'                 => ['scope=tenant', 'scope'],
    'unknown status'                => ['status=demolished', 'status'],
    'size of page'                  => ['per_page=101', 'per_page'],
    'page'                          => ['page=0', 'page'],
]);

it('creates an active common area of the whole condominium of the path', function (array $building) {
    $site = commonAreasSite();
    $otherSite = Site::factory()->create();
    $response = postJson(commonAreasUrl($site), [
        'name'      => 'Parque',
        'site_id'   => $otherSite->id,
        'tenant_id' => 'globex',
        ...$building,
    ])->assertCreated();
    $id = $response->json('data.id');

    $response->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => ['id' => $id, 'name' => 'Parque', 'building_id' => null, 'status' => 'active'],
        'errors'  => null,
    ]);
    assertDatabaseHas('REG_common_areas', [
        'id'          => $id,
        'tenant_id'   => 'acme',
        'site_id'     => $site->id,
        'building_id' => null,
        'name'        => 'Parque',
        'status'      => 'active',
    ]);
})->with([
    'without a building'   => [[]],
    'with a null building' => [['building_id' => null]],
]);

it('creates a common area in a building, with the status of the request', function (Closure $id) {
    $site = commonAreasSite();
    $building = Building::factory()->for($site)->create();

    $response = postJson(commonAreasUrl($site), [
        'name'        => 'Lobby',
        'building_id' => $id($building),
        'status'      => 'inactive',
    ])
        ->assertCreated()
        ->assertJsonPath('data.building_id', $building->id)
        ->assertJsonPath('data.status', 'inactive');

    assertDatabaseHas('REG_common_areas', [
        'id'          => $response->json('data.id'),
        'site_id'     => $site->id,
        'building_id' => $building->id,
        'status'      => 'inactive',
    ]);
})->with([
    'id as a number' => [fn (Building $building): int => $building->id],
    'id as text'     => [fn (Building $building): string => (string) $building->id],
]);

it('returns 422 and creates nothing when a field is not valid', function (array $commonArea, string $field) {
    postJson(commonAreasUrl(commonAreasSite()), $commonArea)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    expect(CommonArea::query()->count())->toBe(0);
})->with([
    'no name'                       => [['status' => 'active'], 'name'],
    'empty name'                    => [['name' => ' '], 'name'],
    'name that is not text'         => [['name' => ['Lobby']], 'name'],
    'long name'                     => [['name' => str_repeat('a', 256)], 'name'],
    'building that is not an id'    => [['name' => 'Lobby', 'building_id' => 'torre'], 'building_id'],
    'building that is out of range' => [['name' => 'Lobby', 'building_id' => '99999999999999999999'], 'building_id'],
    'more than one building'        => [['name' => 'Lobby', 'building_id' => [1, 2]], 'building_id'],
    'unknown building'              => [['name' => 'Lobby', 'building_id' => 999], 'building_id'],
    'unknown status'                => [['name' => 'Lobby', 'status' => 'demolished'], 'status'],
    'empty status'                  => [['name' => 'Lobby', 'status' => ''], 'status'],
]);

it('returns 422 for a building of another condominium', function () {
    // The user administers both.
    $site = commonAreasSite();
    $foreign = Building::factory()->for(commonAreasSite())->create();
    $park = CommonArea::factory()->for($site)->create(['name' => 'Parque']);

    $error = ['building_id' => 'The selected building id is invalid.'];
    postJson(commonAreasUrl($site), ['name' => 'Lobby', 'building_id' => $foreign->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($error);
    patchJson(commonAreasUrl($site, $park), ['building_id' => $foreign->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($error);

    expect(CommonArea::query()->get()->map->only(['name', 'building_id'])->all())
        ->toBe([['name' => 'Parque', 'building_id' => null]]);
});

it('accepts the same name in two buildings, in the whole condominium and in another condominium', function () {
    $site = commonAreasSite();
    [$north, $south] = Building::factory()->for($site)->count(2)->create();
    CommonArea::factory()->create(['name' => 'Lobby']);

    foreach ([$north->id, $south->id, null] as $buildingId) {
        postJson(commonAreasUrl($site), ['name' => 'Lobby', 'building_id' => $buildingId])->assertCreated();
    }

    expect(CommonArea::query()->whereBelongsTo($site)->orderBy('id')->pluck('building_id')->all())
        ->toBe([$north->id, $south->id, null]);
});

it('returns 422 for a repeated name in the same place', function (Closure $place) {
    $site = commonAreasSite();
    $buildingId = $place($site);
    CommonArea::factory()->for($site)->create(['name' => 'Parque', 'building_id' => $buildingId]);
    $second = CommonArea::factory()->for($site)->create(['name' => 'Piscina', 'building_id' => $buildingId]);

    $error = ['name' => 'The name has already been taken.'];
    postJson(commonAreasUrl($site), ['name' => 'Parque', 'building_id' => $buildingId])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($error);
    putJson(commonAreasUrl($site, $second), ['name' => 'Parque'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($error);

    expect(CommonArea::query()->orderBy('name')->pluck('name')->all())->toBe(['Parque', 'Piscina']);
})->with([
    'a building'            => [fn (Site $site): int => Building::factory()->for($site)->create()->id],
    'the whole condominium' => [fn (): null => null],
]);

it('returns 422 when a common area moves to a place that has its name', function () {
    $site = commonAreasSite();
    $building = Building::factory()->for($site)->create();
    $ofBuilding = CommonArea::factory()->for($building)->create(['name' => 'Lobby']);
    $ofSite = CommonArea::factory()->for($site)->create(['name' => 'Lobby']);

    $error = ['name' => 'The name has already been taken.'];
    patchJson(commonAreasUrl($site, $ofBuilding), ['building_id' => null])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($error);
    patchJson(commonAreasUrl($site, $ofSite), ['building_id' => $building->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($error);
    // With another name, it fits.
    patchJson(commonAreasUrl($site, $ofSite), ['building_id' => $building->id, 'name' => 'Terraza'])->assertOk();

    expect($ofBuilding->refresh()->building_id)->toBe($building->id)
        ->and($ofSite->refresh()->building_id)->toBe($building->id);
});

it('returns 422 when another request takes the name after the validation', function () {
    $site = commonAreasSite();
    $building = Building::factory()->for($site)->create();
    $commonArea = CommonArea::factory()->for($building)->create(['name' => 'Lobby']);
    $takeName = function (string $name) use ($building): void {
        CommonArea::factory()->for($building)->createQuietly(['name' => $name]);
    };
    CommonArea::creating(fn () => $takeName('Terraza'));
    CommonArea::updating(fn () => $takeName('Gimnasio'));

    $error = ['name' => 'The name has already been taken.'];
    postJson(commonAreasUrl($site), ['name' => 'Terraza', 'building_id' => $building->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($error);
    putJson(commonAreasUrl($site, $commonArea), ['name' => 'Gimnasio'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($error);

    expect(CommonArea::query()->orderBy('name')->pluck('name')->all())->toBe(['Gimnasio', 'Lobby', 'Terraza']);
});

it('returns 422 when another request deletes the building after the validation', function () {
    $site = commonAreasSite();
    $park = CommonArea::factory()->for($site)->create(['name' => 'Parque']);
    [$north, $south] = Building::factory()->for($site)->count(2)->create();
    CommonArea::creating(function () use ($north): void {
        $north->delete();
    });
    CommonArea::updating(function () use ($south): void {
        $south->delete();
    });

    $error = ['building_id' => 'The selected building id is invalid.'];
    postJson(commonAreasUrl($site), ['name' => 'Lobby', 'building_id' => $north->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($error);
    patchJson(commonAreasUrl($site, $park), ['building_id' => $south->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($error);

    expect(CommonArea::query()->sole()->building_id)->toBeNull();
});

it('returns 404 when another request deletes the condominium while a common area is created', function () {
    TenantRole::factory()->for(commonAreasUser())->create();
    $site = Site::factory()->create();
    CommonArea::creating(function () use ($site): void {
        $site->delete();
    });

    postJson(commonAreasUrl($site), ['name' => 'Parque'])->assertNotFound()->assertJsonPath('message', 'Not Found');

    expect(CommonArea::query()->count())->toBe(0);
});

it('returns 500 when the database fails to create a common area for another reason', function () {
    CommonArea::creating(fn () => Schema::rename('REG_common_areas', 'REG_lost_common_areas'));

    postJson(commonAreasUrl(commonAreasSite()), ['name' => 'Parque'])->assertInternalServerError();
});

it('shows a common area', function () {
    $site = commonAreasSite();
    $building = Building::factory()->for($site)->create();
    $lobby = CommonArea::factory()->for($building)->create(['name' => 'Lobby']);

    getJson(commonAreasUrl($site, $lobby))->assertOk()->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => ['id' => $lobby->id, 'name' => 'Lobby', 'building_id' => $building->id, 'status' => 'active'],
        'errors'  => null,
    ]);
});

it('updates only the fields of the request, and never the condominium', function () {
    $site = commonAreasSite();
    $otherSite = commonAreasSite();
    $building = Building::factory()->for($site)->create();
    $lobby = CommonArea::factory()->for($building)->create(['name' => 'Lobby', 'status' => CommonArea::STATUS_INACTIVE]);

    patchJson(commonAreasUrl($site, $lobby), ['name' => 'Terraza', 'site_id' => $otherSite->id])
        ->assertOk()
        ->assertJsonPath('data', [
            'id'          => $lobby->id,
            'name'        => 'Terraza',
            'building_id' => $building->id,
            'status'      => 'inactive',
        ]);
    assertDatabaseHas('REG_common_areas', [
        'id'          => $lobby->id,
        'site_id'     => $site->id,
        'building_id' => $building->id,
        'name'        => 'Terraza',
        'status'      => 'inactive',
    ]);

    // Its own name is not a repeated one.
    putJson(commonAreasUrl($site, $lobby), ['name' => 'Terraza', 'status' => 'active'])
        ->assertOk()
        ->assertJsonPath('data.status', 'active');
    putJson(commonAreasUrl($site, $lobby), ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors('name');
});

it('moves a common area between a building and the whole condominium', function () {
    $site = commonAreasSite();
    [$north, $south] = Building::factory()->for($site)->count(2)->create();
    $gym = CommonArea::factory()->for($north)->create(['name' => 'Gimnasio']);

    foreach ([$south->id, null, $north->id] as $buildingId) {
        patchJson(commonAreasUrl($site, $gym), ['building_id' => $buildingId])
            ->assertOk()
            ->assertJsonPath('data.building_id', $buildingId);

        expect(CommonArea::query()->sole()->building_id)->toBe($buildingId);
    }
});

it('deletes a common area', function () {
    $site = commonAreasSite();
    $commonArea = CommonArea::factory()->for($site)->create();

    deleteJson(commonAreasUrl($site, $commonArea))->assertNoContent();

    assertModelMissing($commonArea);
});

it('returns 404 for a common area of another condominium, and leaves it as it is', function () {
    // The user administers both: only the path is wrong.
    $site = commonAreasSite();
    $commonArea = CommonArea::factory()->for(commonAreasSite())->create(['name' => 'Parque']);

    getJson(commonAreasUrl($site, $commonArea))->assertNotFound();
    putJson(commonAreasUrl($site, $commonArea), ['name' => 'Piscina'])->assertNotFound();
    patchJson(commonAreasUrl($site, $commonArea), ['name' => 'Piscina'])->assertNotFound();
    deleteJson(commonAreasUrl($site, $commonArea))->assertNotFound();

    assertDatabaseHas('REG_common_areas', ['id' => $commonArea->id, 'name' => 'Parque']);
});

it('returns 404 for a common area or a condominium that does not exist', function (string $id) {
    $site = commonAreasSite();

    getJson(commonAreasUrl($site) . '/' . $id)->assertNotFound()->assertJsonPath('success', false);
    getJson("/api/tenants/acme/registry/sites/{$id}/common-areas")->assertNotFound();
    postJson("/api/tenants/acme/registry/sites/{$id}/common-areas", ['name' => 'Parque'])->assertNotFound();
})->with([
    'unknown'                 => '999',
    'text'                    => 'parque',
    'too long for the column' => '99999999999999999999',
]);

it('answers each user as their link with the condominium allows', function (Closure $link, bool $reads, bool $writes) {
    $site = Site::factory()->create();
    $commonArea = CommonArea::factory()->for($site)->create(['name' => 'Parque']);
    $link(commonAreasUser(), $site);

    getJson(commonAreasUrl($site))->assertStatus($reads ? 200 : 403);
    getJson(commonAreasUrl($site, $commonArea))->assertStatus($reads ? 200 : 403);
    postJson(commonAreasUrl($site), ['name' => 'Piscina'])->assertStatus($writes ? 201 : 403);
    putJson(commonAreasUrl($site, $commonArea), ['name' => 'Jardín'])->assertStatus($writes ? 200 : 403);
    patchJson(commonAreasUrl($site, $commonArea), ['name' => 'Terraza'])->assertStatus($writes ? 200 : 403);
    deleteJson(commonAreasUrl($site, $commonArea))->assertStatus($writes ? 204 : 403);

    expect(CommonArea::query()->pluck('name')->all())->toBe($writes ? ['Piscina'] : ['Parque']);
})->with(function (): array {
    $role = fn (string $role): Closure => fn (User $user, Site $site): SiteRole => SiteRole::factory()
        ->for($site)
        ->for($user)
        ->create(['role' => $role]);

    return [
        'manager of the tenant' => [fn (User $user) => TenantRole::factory()->for($user)->create(), true, true],
        'administrator'         => [$role(SiteRole::ROLE_ADMINISTRATOR), true, true],
        'accountant'            => [$role(SiteRole::ROLE_ACCOUNTANT), true, false],
        'treasurer'             => [$role(SiteRole::ROLE_TREASURER), true, false],
        'committee'             => [$role(SiteRole::ROLE_COMMITTEE), true, false],
        'caretaker'             => [$role(SiteRole::ROLE_CARETAKER), true, false],
        'staff'                 => [$role(SiteRole::ROLE_STAFF), true, false],
        'holder of a unit'      => [fn (User $user, Site $site) => UnitHolder::factory()
            ->for(Unit::factory()->for($site))
            ->for(Person::factory()->for($user))
            ->create(), true, false],
        'administrator of one internal area' => [fn (User $user, Site $site) => SiteRole::factory()
            ->for(Department::factory()->for($site))
            ->for($user)
            ->create(['role' => SiteRole::ROLE_ADMINISTRATOR]), true, false],
        'administrator of another condominium' => [fn () => commonAreasSite(), false, false],
        'user without a link'                  => [fn () => null, false, false],
    ];
});

it('answers 401 without a token', function () {
    $site = Site::factory()->create();
    auth()->forgetGuards();

    getJson(commonAreasUrl($site))->assertUnauthorized();
});
