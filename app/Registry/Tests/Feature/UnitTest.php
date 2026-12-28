<?php

use App\Auth\Models\User;
use App\Billing\Models\Period;
use App\Billing\Models\Sector;
use App\Billing\Models\Statement;
use App\Billing\Models\UnitCoefficient;
use App\Documents\Models\Document;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Registry\Http\Requests\UnitRequest;
use App\Registry\Models\Building;
use App\Registry\Models\Person;
use App\Registry\Models\SiteRole;
use App\Registry\Models\TenantRole;
use App\Registry\Models\Unit;
use App\Registry\Models\UnitHolder;
use App\Tenancy\Models\Tenant;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\InteractsWithTenants;
use Tests\Concerns\UsesPassportKeys;
use Tests\Support\TenantUser;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertNotSoftDeleted;
use function Pest\Laravel\assertSoftDeleted;
use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\json;
use function Pest\Laravel\patchJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;
use function Pest\Laravel\travelTo;

uses(InteractsWithTenants::class, UsesPassportKeys::class);

beforeEach(function () {
    travelTo('2026-06-15 12:00:00');
    // The records of a test are created in this tenant, and a request to it leaves it as the current one.
    tenancy()->initialize($tenant = Tenant::factory()->create(['id' => 'acme']));
    TenantUser::actingAs($tenant);
});

function unitsUrl(Site $site, ?Unit $unit = null): string
{
    return "/api/tenants/acme/registry/sites/{$site->id}/units" . ($unit === null ? '' : "/{$unit->id}");
}

/**
 * The user that sends the requests of the test.
 */
function unitsUser(): User
{
    return User::query()->findOrFail(auth()->id());
}

/**
 * Give the user of the requests a role in a condominium, by default a new one.
 *
 * @param  array<string, mixed>  $attributes
 */
function siteWithRole(string $role = SiteRole::ROLE_ADMINISTRATOR, ?Site $site = null, array $attributes = []): Site
{
    $site ??= Site::factory()->create();
    SiteRole::factory()->for($site)->for(unitsUser())->create(['role' => $role, ...$attributes]);

    return $site;
}

/**
 * Make the user of the requests a holder of a unit, with their only person of the registry.
 *
 * @param  array<string, mixed>  $attributes
 */
function holdUnitOfRequests(Unit $unit, array $attributes = []): void
{
    $person = Person::query()->where('user_id', unitsUser()->id)->first() ?? Person::factory()->for(unitsUser())->create();
    UnitHolder::factory()->for($unit)->for($person)->create($attributes);
}

/**
 * What another request does after this one is validated, and before it writes.
 */
function afterUnitValidation(Closure $change): void
{
    app()->afterResolving(UnitRequest::class, fn () => $change());
}

it('lists the units of the condominium by code, in pages', function () {
    $site = siteWithRole();
    Unit::factory()->create();
    Unit::factory()->for($site)->create()->delete();
    $tower = Building::factory()->for($site)->create(['name' => 'Torre A']);
    $apartment = Unit::factory()->for($tower)->create(['code' => 'A-101', 'floor' => '1']);
    $parking = Unit::factory()->for($site)->for($apartment, 'parentUnit')
        ->create(['code' => 'C-01', 'type' => Unit::TYPE_PARKING, 'status' => Unit::STATUS_INACTIVE]);

    getJson(unitsUrl($site))->assertOk()->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => [
            [
                'id'             => $apartment->id,
                'code'           => 'A-101',
                'type'           => 'apartment',
                'floor'          => '1',
                'status'         => 'active',
                'building'       => ['id' => $tower->id, 'name' => 'Torre A'],
                'parent_unit_id' => null,
            ],
            [
                'id'             => $parking->id,
                'code'           => 'C-01',
                'type'           => 'parking',
                'floor'          => null,
                'status'         => 'inactive',
                'building'       => null,
                'parent_unit_id' => $apartment->id,
            ],
        ],
        'errors' => null,
        'meta'   => ['current_page' => 1, 'last_page' => 1, 'per_page' => 15, 'total' => 2],
    ]);

    getJson(unitsUrl($site) . '?per_page=1&page=2')
        ->assertOk()
        ->assertJsonPath('data.*.code', ['C-01'])
        ->assertJsonPath('meta', ['current_page' => 2, 'last_page' => 2, 'per_page' => 1, 'total' => 2]);
});

it('reads the buildings of a page with one query', function () {
    $site = siteWithRole();
    Unit::factory()->count(3)->sequence(fn () => ['building_id' => Building::factory()->for($site)])->create();

    $queries = 0;
    Event::listen(function (QueryExecuted $query) use (&$queries): void {
        $queries += (int) str_contains($query->sql, 'from "REG_buildings"');
    });

    getJson(unitsUrl($site))->assertOk()->assertJsonCount(3, 'data');

    expect($queries)->toBe(1);
});

it('lists only the units that match every filter', function (string $query, array $codes) {
    $site = siteWithRole();
    $tower = Building::factory()->for($site)->create();
    Unit::factory()->for($tower)->create(['code' => 'A-101']);
    Unit::factory()->for($tower)->create(['code' => 'A-102', 'status' => Unit::STATUS_INACTIVE]);
    Unit::factory()->for($site)->create(['code' => 'C-01', 'type' => Unit::TYPE_PARKING]);
    // Another condominium has one like them.
    Unit::factory()->create(['code' => 'A-101']);

    getJson(unitsUrl($site) . '?' . str_replace('{tower}', (string) $tower->id, $query))
        ->assertOk()
        ->assertJsonPath('data.*.code', $codes)
        ->assertJsonPath('meta.total', count($codes));
})->with([
    'building'         => ['building_id={tower}', ['A-101', 'A-102']],
    'unknown building' => ['building_id=999', []],
    'type'             => ['type=parking', ['C-01']],
    'status'           => ['status=inactive', ['A-102']],
    'code'             => ['code=A-101', ['A-101']],
    'part of a code'   => ['code=A-10', []],
    'several'          => ['building_id={tower}&type=apartment&status=active', ['A-101']],
]);

it('returns 422 for a filter or a page of units that is not valid', function (string $query, string $field) {
    getJson(unitsUrl(siteWithRole()) . "?{$query}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'building that is not an id'  => ['building_id=torre', 'building_id'],
    'building too long to be one' => ['building_id=99999999999999999999', 'building_id'],
    'unknown type'                => ['type=castle', 'type'],
    'unknown status'              => ['status=demolished', 'status'],
    'list of codes'               => ['code[]=A-101', 'code'],
    'size of page'                => ['per_page=101', 'per_page'],
    'page'                        => ['page=0', 'page'],
]);

it('creates an active unit in the condominium of the path', function () {
    $site = siteWithRole();
    $otherSite = Site::factory()->create();
    $response = postJson(unitsUrl($site), [
        'code'      => 'A-101',
        'type'      => 'apartment',
        'site_id'   => $otherSite->id,
        'tenant_id' => 'globex',
    ])->assertCreated();
    $id = $response->json('data.id');

    $response->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => [
            'id'             => $id,
            'code'           => 'A-101',
            'type'           => 'apartment',
            'floor'          => null,
            'status'         => 'active',
            'building'       => null,
            'parent_unit_id' => null,
        ],
        'errors' => null,
    ]);
    assertDatabaseHas('REG_units', ['id' => $id, 'tenant_id' => 'acme', 'site_id' => $site->id, 'code' => 'A-101']);
});

it('creates a unit with every field, of each type', function (string $type, bool $hasMainUnit) {
    $site = siteWithRole();
    $tower = Building::factory()->for($site)->create(['name' => 'Torre A']);
    $main = $hasMainUnit ? Unit::factory()->for($site)->create() : null;

    // A form sends the ids as text.
    $response = postJson(unitsUrl($site), [
        'code'           => 'X-01',
        'type'           => $type,
        'floor'          => 'PB',
        'status'         => 'inactive',
        'building_id'    => (string) $tower->id,
        'parent_unit_id' => (string) $main?->id,
    ])->assertCreated();

    $response->assertJsonPath('data', [
        'id'             => $response->json('data.id'),
        'code'           => 'X-01',
        'type'           => $type,
        'floor'          => 'PB',
        'status'         => 'inactive',
        'building'       => ['id' => $tower->id, 'name' => 'Torre A'],
        'parent_unit_id' => $main?->id,
    ]);
})->with([
    'apartment'  => ['apartment', false],
    'parking'    => ['parking', true],
    'storage'    => ['storage', true],
    'commercial' => ['commercial', false],
    'other'      => ['other', false],
]);

it('returns 422 when a unit that is not a parking or a storage would have a main unit', function (string $type) {
    $site = siteWithRole();
    $main = Unit::factory()->for($site)->create();
    $unit = Unit::factory()->for($site)->create(['type' => $type]);
    $parking = Unit::factory()->for($site)->for($main, 'parentUnit')->create(['type' => Unit::TYPE_PARKING]);
    $error = ['parent_unit_id' => 'Only a parking space or a storage room can have a main unit.'];

    postJson(unitsUrl($site), ['code' => 'X-01', 'type' => $type, 'parent_unit_id' => $main->id])
        ->assertUnprocessable()->assertJsonValidationErrors($error);
    patchJson(unitsUrl($site, $unit), ['parent_unit_id' => $main->id])
        ->assertUnprocessable()->assertJsonValidationErrors($error);
    patchJson(unitsUrl($site, $parking), ['type' => $type, 'parent_unit_id' => $main->id])
        ->assertUnprocessable()->assertJsonValidationErrors($error);
    patchJson(unitsUrl($site, $parking), ['type' => $type])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['type' => 'A unit that has a main unit must be a parking space or a storage room.']);

    assertDatabaseCount('REG_units', 3);
    assertDatabaseHas('REG_units', ['id' => $unit->id, 'type' => $type, 'parent_unit_id' => null]);
    assertDatabaseHas('REG_units', ['id' => $parking->id, 'type' => 'parking', 'parent_unit_id' => $main->id]);
})->with(['apartment', 'commercial', 'other']);

it('changes the type and the main unit of a unit together', function () {
    $site = siteWithRole();
    $main = Unit::factory()->for($site)->create();
    $unit = Unit::factory()->for($site)->create();

    patchJson(unitsUrl($site, $unit), ['type' => 'parking', 'parent_unit_id' => $main->id])
        ->assertOk()->assertJsonPath('data.type', 'parking')->assertJsonPath('data.parent_unit_id', $main->id);
    patchJson(unitsUrl($site, $unit), ['type' => 'storage'])
        ->assertOk()->assertJsonPath('data.type', 'storage')->assertJsonPath('data.parent_unit_id', $main->id);
    patchJson(unitsUrl($site, $unit), ['type' => 'apartment', 'parent_unit_id' => null])
        ->assertOk()->assertJsonPath('data.type', 'apartment')->assertJsonPath('data.parent_unit_id', null);
});

it('returns 422 and creates nothing when a field of a unit is not valid', function (array $fields, string $field) {
    postJson(unitsUrl(siteWithRole()), [...['code' => 'A-101', 'type' => 'apartment'], ...$fields])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    assertDatabaseCount('REG_units', 0);
})->with([
    'no code'                     => [['code' => null], 'code'],
    'empty code'                  => [['code' => ' '], 'code'],
    'code that is not text'       => [['code' => ['A-101']], 'code'],
    'long code'                   => [['code' => str_repeat('a', 256)], 'code'],
    'no type'                     => [['type' => null], 'type'],
    'unknown type'                => [['type' => 'castle'], 'type'],
    'floor that is not text'      => [['floor' => ['1']], 'floor'],
    'long floor'                  => [['floor' => str_repeat('1', 256)], 'floor'],
    'unknown status'              => [['status' => 'demolished'], 'status'],
    'empty status'                => [['status' => ''], 'status'],
    'building that is not an id'  => [['building_id' => 'torre'], 'building_id'],
    'building that is a list'     => [['building_id' => [1]], 'building_id'],
    'unknown building'            => [['building_id' => 999], 'building_id'],
    'building too long to be one' => [['building_id' => '99999999999999999999'], 'building_id'],
    'main unit that is not an id' => [['type' => 'parking', 'parent_unit_id' => 'A-101'], 'parent_unit_id'],
    'unknown main unit'           => [['type' => 'parking', 'parent_unit_id' => 999], 'parent_unit_id'],
]);

it('requires a code and a type only to create a unit', function () {
    $site = siteWithRole();
    $unit = Unit::factory()->for($site)->create();

    postJson(unitsUrl($site), [])->assertUnprocessable()->assertJsonValidationErrors(['code', 'type']);
    patchJson(unitsUrl($site, $unit), [])->assertOk();
    patchJson(unitsUrl($site, $unit), ['code' => '', 'type' => ''])->assertUnprocessable()->assertJsonValidationErrors(['code', 'type']);
});

it('returns 422 only when another unit of the same condominium has the code, even a deleted one', function () {
    $site = siteWithRole();
    Unit::factory()->for($site)->create(['code' => 'A-101']);
    Unit::factory()->for($site)->create(['code' => 'A-102'])->delete();
    $third = Unit::factory()->for($site)->create(['code' => 'A-103']);
    Unit::factory()->create(['code' => 'A-104']);

    foreach (['A-101', 'A-102'] as $code) {
        $error = ['code' => 'The code has already been taken.'];
        postJson(unitsUrl($site), ['code' => $code, 'type' => 'apartment'])->assertUnprocessable()->assertJsonValidationErrors($error);
        putJson(unitsUrl($site, $third), ['code' => $code])->assertUnprocessable()->assertJsonValidationErrors($error);
    }

    postJson(unitsUrl($site), ['code' => 'A-104', 'type' => 'apartment'])->assertCreated();
    expect($third->refresh()->code)->toBe('A-103');
});

it('returns 422 for a building or a main unit that cannot be the one of the unit', function (string $field, Closure $id) {
    $site = siteWithRole();
    $unit = Unit::factory()->for($site)->create(['type' => Unit::TYPE_PARKING]);
    $fields = [$field => $id($site, $unit)];

    patchJson(unitsUrl($site, $unit), $fields)->assertUnprocessable()->assertJsonValidationErrors($field);

    assertDatabaseHas('REG_units', ['id' => $unit->id, 'building_id' => null, 'parent_unit_id' => null]);
})->with([
    'building of another condominium'  => ['building_id', fn () => Building::factory()->for(siteWithRole())->create()->id],
    'main unit of another condominium' => ['parent_unit_id', fn () => Unit::factory()->for(siteWithRole())->create()->id],
    'the unit itself'                  => ['parent_unit_id', fn (Site $site, Unit $unit) => $unit->id],
    'accessory unit'                   => ['parent_unit_id', fn (Site $site) => Unit::factory()->for($site)
        ->for(Unit::factory()->for($site), 'parentUnit')->create()->id],
    'deleted unit' => ['parent_unit_id', function (Site $site): int {
        $deleted = Unit::factory()->for($site)->create();
        $deleted->delete();

        return $deleted->id;
    }],
]);

it('returns 422 when the main unit of others is given a main unit', function () {
    $site = siteWithRole();
    [$main, $other] = Unit::factory()->count(2)->for($site)->create(['type' => Unit::TYPE_STORAGE]);
    $parking = Unit::factory()->for($site)->for($main, 'parentUnit')->create();

    patchJson(unitsUrl($site, $main), ['parent_unit_id' => $other->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['parent_unit_id' => 'A unit that is the main one of others cannot have a main unit.']);
    patchJson(unitsUrl($site, $main), ['parent_unit_id' => null])->assertOk();

    // A deleted one does not count.
    $parking->delete();
    patchJson(unitsUrl($site, $main), ['parent_unit_id' => $other->id])->assertOk()->assertJsonPath('data.parent_unit_id', $other->id);
});

it('validates again what another request changes before the unit is written', function (Closure $change, string $field) {
    $site = siteWithRole();
    $tower = Building::factory()->for($site)->create();
    [$main, $other] = Unit::factory()->count(2)->for($site)->create();
    afterUnitValidation(fn () => $change($site, $tower, $main, $other));

    postJson(unitsUrl($site), ['code' => 'C-01', 'type' => 'parking', 'building_id' => $tower->id, 'parent_unit_id' => $main->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    expect(Unit::query()->where('type', Unit::TYPE_PARKING)->exists())->toBeFalse();
})->with([
    'takes the code'                => [fn (Site $site) => Unit::factory()->for($site)->create(['code' => 'C-01']), 'code'],
    'deletes the building'          => [fn (Site $site, Building $tower) => $tower->delete(), 'building_id'],
    'deletes the main unit'         => [fn (Site $site, Building $tower, Unit $main) => $main->delete(), 'parent_unit_id'],
    'makes the main unit accessory' => [fn (Site $site, Building $tower, Unit $main, Unit $other) => $main->update(['parent_unit_id' => $other->id]), 'parent_unit_id'],
]);

it('saves the fields of an update over what another request saved meanwhile', function () {
    $site = siteWithRole();
    $unit = Unit::factory()->for($site)->create(['code' => 'A-101', 'floor' => '1']);
    afterUnitValidation(fn () => Unit::query()->findOrFail($unit->id)->update(['status' => 'inactive', 'floor' => '2']));

    patchJson(unitsUrl($site, $unit), ['status' => 'active'])
        ->assertOk()
        ->assertJsonPath('data.status', 'active')
        ->assertJsonPath('data.floor', '2');

    assertDatabaseHas('REG_units', ['id' => $unit->id, 'status' => 'active', 'floor' => '2']);
});

it('checks the main unit of an update with the unit that another request saved meanwhile', function (bool $changesType) {
    $site = siteWithRole();
    $main = Unit::factory()->for($site)->create();
    $unit = Unit::factory()->for($site)->create(['type' => Unit::TYPE_PARKING]);
    $type = ['type' => 'apartment'];
    $mainUnit = ['parent_unit_id' => $main->id];
    [$meanwhile, $fields, $field] = $changesType ? [$type, $mainUnit, 'parent_unit_id'] : [$mainUnit, $type, 'type'];
    afterUnitValidation(fn () => Unit::query()->findOrFail($unit->id)->update($meanwhile));

    patchJson(unitsUrl($site, $unit), $fields)->assertUnprocessable()->assertJsonValidationErrors($field);

    assertDatabaseHas('REG_units', ['id' => $unit->id, 'type' => 'parking', 'parent_unit_id' => null, ...$meanwhile]);
})->with(['changes the type' => true, 'sets a main unit' => false]);

it('returns 404 when another request deletes the unit before it is updated or deleted', function (string $method) {
    $site = siteWithRole();
    $unit = Unit::factory()->for($site)->create(['floor' => '1']);
    // The route already found the unit when its permission is checked.
    Gate::after(function () use ($unit): void {
        $unit->delete();
    });

    json($method, unitsUrl($site, $unit), ['floor' => '2'])->assertNotFound();

    assertSoftDeleted('REG_units', ['id' => $unit->id, 'floor' => '1']);
})->with(['PUT', 'PATCH', 'DELETE']);

it('returns 404 when another request deletes the condominium while a unit is created', function () {
    TenantRole::factory()->for(unitsUser())->create();
    $site = Site::factory()->create();
    afterUnitValidation(fn () => $site->delete());

    postJson(unitsUrl($site), ['code' => 'A-101', 'type' => 'apartment'])->assertNotFound()->assertJsonPath('message', 'Not Found');

    assertDatabaseCount('REG_units', 0);
});

it('shows a unit', function () {
    $site = siteWithRole();
    $tower = Building::factory()->for($site)->create(['name' => 'Torre A']);
    $unit = Unit::factory()->for($tower)->create(['code' => 'A-101', 'floor' => '1']);

    getJson(unitsUrl($site, $unit))->assertOk()->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => [
            'id'             => $unit->id,
            'code'           => 'A-101',
            'type'           => 'apartment',
            'floor'          => '1',
            'status'         => 'active',
            'building'       => ['id' => $tower->id, 'name' => 'Torre A'],
            'parent_unit_id' => null,
        ],
        'errors' => null,
    ]);
});

it('updates only the fields of the request, and never the condominium of the unit', function () {
    $site = siteWithRole();
    $tower = Building::factory()->for($site)->create(['name' => 'Torre A']);
    $main = Unit::factory()->for($site)->create();
    $unit = Unit::factory()->for($tower)->for($main, 'parentUnit')->create(['code' => 'C-01', 'type' => Unit::TYPE_PARKING, 'floor' => '1']);
    $fields = [
        'id'             => $unit->id,
        'code'           => 'C-02',
        'type'           => 'parking',
        'floor'          => '1',
        'status'         => 'active',
        'building'       => ['id' => $tower->id, 'name' => 'Torre A'],
        'parent_unit_id' => $main->id,
    ];

    patchJson(unitsUrl($site, $unit), ['code' => 'C-02', 'site_id' => siteWithRole()->id])->assertOk()->assertJsonPath('data', $fields);
    // Its own code is not a repeated one.
    putJson(unitsUrl($site, $unit), ['code' => 'C-02', 'floor' => null, 'building_id' => null, 'parent_unit_id' => null])
        ->assertOk()
        ->assertJsonPath('data', [...$fields, 'floor' => null, 'building' => null, 'parent_unit_id' => null]);

    assertDatabaseHas('REG_units', ['id' => $unit->id, 'site_id' => $site->id, 'code' => 'C-02', 'building_id' => null]);
});

it('deletes a unit without history, and keeps its row', function () {
    $site = siteWithRole();
    $unit = Unit::factory()->for($site)->create();

    deleteJson(unitsUrl($site, $unit))->assertNoContent();

    assertSoftDeleted($unit);
    getJson(unitsUrl($site, $unit))->assertNotFound();
    getJson(unitsUrl($site))->assertOk()->assertJsonPath('data', []);
});

it('returns 409 and keeps the unit when it is in use, and lets it be made inactive', function (Closure $use) {
    $site = siteWithRole();
    $unit = Unit::factory()->for($site)->create();
    $use($unit);

    deleteJson(unitsUrl($site, $unit))->assertConflict()->assertExactJson([
        'success' => false,
        'message' => 'The unit is in use and cannot be deleted. Make it inactive instead.',
        'data'    => null,
        'errors'  => null,
    ]);
    assertNotSoftDeleted($unit);

    patchJson(unitsUrl($site, $unit), ['status' => 'inactive'])->assertOk()->assertJsonPath('data.status', 'inactive');
})->with([
    'holder'        => fn (Unit $unit) => UnitHolder::factory()->for($unit)->create(),
    'former holder' => fn (Unit $unit) => UnitHolder::factory()->for($unit)->create(['ends_on' => '2026-02-01']),
    'coefficient'   => fn (Unit $unit) => UnitCoefficient::factory()
        ->for(Sector::factory()->state(['site_id' => $unit->site_id]))->create(['site_id' => $unit->site_id, 'unit_id' => $unit->id]),
    'statement' => fn (Unit $unit) => Statement::factory()
        ->for(Period::factory()->state(['site_id' => $unit->site_id]))->create(['site_id' => $unit->site_id, 'unit_id' => $unit->id]),
    'document'       => fn (Unit $unit) => Document::factory()->create(['unit_id' => $unit->id]),
    'accessory unit' => fn (Unit $unit) => Unit::factory()->for($unit, 'parentUnit')->create(['site_id' => $unit->site_id]),
]);

it('deletes a main unit whose accessory ones are deleted, and keeps their link', function () {
    $site = siteWithRole();
    $main = Unit::factory()->for($site)->create();
    $parking = Unit::factory()->for($site)->for($main, 'parentUnit')->create();

    deleteJson(unitsUrl($site, $parking))->assertNoContent();
    deleteJson(unitsUrl($site, $main))->assertNoContent();

    assertSoftDeleted($main);
    assertSoftDeleted('REG_units', ['id' => $parking->id, 'parent_unit_id' => $main->id]);
});

it('returns 500 and keeps the unit when the database fails to delete it for another reason', function () {
    $site = siteWithRole();
    $unit = Unit::factory()->for($site)->create();
    // The transaction that asks the foreign keys starts with this update, and brings the table back.
    Event::listen(function (QueryExecuted $query): void {
        if (str_starts_with($query->sql, 'update "REG_units" set "parent_unit_id"')) {
            Schema::rename('REG_units', 'REG_lost_units');
        }
    });

    deleteJson(unitsUrl($site, $unit))->assertInternalServerError();

    assertNotSoftDeleted($unit);
});

it('returns 404 for a unit of another condominium, and leaves it as it is', function () {
    // The user administers both: only the path is wrong.
    $site = siteWithRole();
    $unit = Unit::factory()->for(siteWithRole())->create(['code' => 'A-101']);

    getJson(unitsUrl($site, $unit))->assertNotFound();
    putJson(unitsUrl($site, $unit), ['code' => 'A-102'])->assertNotFound();
    patchJson(unitsUrl($site, $unit), ['code' => 'A-102'])->assertNotFound();
    deleteJson(unitsUrl($site, $unit))->assertNotFound();

    assertNotSoftDeleted('REG_units', ['id' => $unit->id, 'code' => 'A-101']);
});

it('returns 404 for a unit or a condominium that does not exist', function (string $id) {
    $site = siteWithRole();

    getJson(unitsUrl($site) . '/' . $id)->assertNotFound()->assertJsonPath('success', false);
    getJson("/api/tenants/acme/registry/sites/{$id}/units")->assertNotFound();
    postJson("/api/tenants/acme/registry/sites/{$id}/units", ['code' => 'A-101', 'type' => 'apartment'])->assertNotFound();
})->with([
    'unknown'                 => '999',
    'text'                    => 'unidad',
    'too long for the column' => '99999999999999999999',
]);

it('lists and opens for each user the units that their link with the condominium allows', function (Closure $link, ?array $listed, bool $writes) {
    $site = Site::factory()->create();
    $units = Unit::factory()->count(2)->for($site)->sequence(['code' => 'A-101'], ['code' => 'A-102'])->create();
    // Each unit of the others has a holder too.
    $units->each(fn (Unit $unit) => UnitHolder::factory()->for($unit)->create());
    $spare = Unit::factory()->for($site)->create(['code' => 'Z-999']);
    $link($site, $units[0]);

    $list = getJson(unitsUrl($site));
    $listed === null
        ? $list->assertForbidden()
        : $list->assertOk()->assertJsonPath('data.*.code', $listed)->assertJsonPath('meta.total', count($listed));

    foreach ([...$units, $spare] as $unit) {
        getJson(unitsUrl($site, $unit))->assertStatus(in_array($unit->code, $listed ?? [], true) ? 200 : 403);
    }

    postJson(unitsUrl($site), ['code' => 'B-101', 'type' => 'apartment'])->assertStatus($writes ? 201 : 403);
    putJson(unitsUrl($site, $units[0]), ['floor' => '1'])->assertStatus($writes ? 200 : 403);
    patchJson(unitsUrl($site, $units[0]), ['floor' => '2'])->assertStatus($writes ? 200 : 403);
    deleteJson(unitsUrl($site, $spare))->assertStatus($writes ? 204 : 403);

    expect(Unit::query()->orderBy('code')->pluck('floor', 'code')->all())->toBe($writes
        ? ['A-101' => '2', 'A-102' => null, 'B-101' => null]
        : ['A-101' => null, 'A-102' => null, 'Z-999' => null]);
})->with([
    'manager of the tenant'              => [fn () => TenantRole::factory()->for(unitsUser())->create(), ['A-101', 'A-102', 'Z-999'], true],
    'administrator'                      => [fn (Site $site) => siteWithRole(SiteRole::ROLE_ADMINISTRATOR, $site), ['A-101', 'A-102', 'Z-999'], true],
    'administrator of one internal area' => [fn (Site $site) => siteWithRole(SiteRole::ROLE_ADMINISTRATOR, $site, [
        'department_id' => Department::factory()->for($site)->create()->id,
    ]), ['A-101', 'A-102', 'Z-999'], false],
    'accountant'                                     => [fn (Site $site) => siteWithRole(SiteRole::ROLE_ACCOUNTANT, $site), ['A-101', 'A-102', 'Z-999'], false],
    'treasurer'                                      => [fn (Site $site) => siteWithRole(SiteRole::ROLE_TREASURER, $site), ['A-101', 'A-102', 'Z-999'], false],
    'committee'                                      => [fn (Site $site) => siteWithRole(SiteRole::ROLE_COMMITTEE, $site), ['A-101', 'A-102', 'Z-999'], false],
    'caretaker'                                      => [fn (Site $site) => siteWithRole(SiteRole::ROLE_CARETAKER, $site), ['A-101', 'A-102', 'Z-999'], false],
    'staff'                                          => [fn (Site $site) => siteWithRole(SiteRole::ROLE_STAFF, $site), [], false],
    'owner'                                          => [fn (Site $site, Unit $unit) => holdUnitOfRequests($unit), ['A-101'], false],
    'renter'                                         => [fn (Site $site, Unit $unit) => holdUnitOfRequests($unit, ['role' => UnitHolder::ROLE_RENTER]), ['A-101'], false],
    'occupant'                                       => [fn (Site $site, Unit $unit) => holdUnitOfRequests($unit, ['role' => UnitHolder::ROLE_OCCUPANT]), ['A-101'], false],
    'former member of the committee who owns a unit' => [function (Site $site, Unit $unit): void {
        siteWithRole(SiteRole::ROLE_COMMITTEE, $site, ['ends_on' => '2026-06-14']);
        holdUnitOfRequests($unit);
    }, ['A-101'], false],
    'holder until yesterday who is staff' => [function (Site $site, Unit $unit): void {
        siteWithRole(SiteRole::ROLE_STAFF, $site);
        holdUnitOfRequests($unit, ['ends_on' => '2026-06-14']);
    }, [], false],
    'holder until yesterday'               => [fn (Site $site, Unit $unit) => holdUnitOfRequests($unit, ['ends_on' => '2026-06-14']), null, false],
    'holder from tomorrow'                 => [fn (Site $site, Unit $unit) => holdUnitOfRequests($unit, ['starts_on' => '2026-06-16']), null, false],
    'administrator until yesterday'        => [fn (Site $site) => siteWithRole(SiteRole::ROLE_ADMINISTRATOR, $site, ['ends_on' => '2026-06-14']), null, false],
    'administrator of another condominium' => [fn () => siteWithRole(), null, false],
    'user without a link'                  => [fn () => null, null, false],
]);

it('shows a resident with two units both of them, and no other', function () {
    $site = Site::factory()->create();
    [$first, $second, $third] = Unit::factory()->count(3)->for($site)
        ->sequence(['code' => 'A-101'], ['code' => 'A-102'], ['code' => 'A-103'])->create();
    UnitHolder::factory()->for($third)->create();
    holdUnitOfRequests($first);
    holdUnitOfRequests($second, ['role' => UnitHolder::ROLE_RENTER]);

    getJson(unitsUrl($site))->assertOk()->assertJsonPath('data.*.code', ['A-101', 'A-102'])->assertJsonPath('meta.total', 2);
    getJson(unitsUrl($site) . '?code=A-103')->assertOk()->assertJsonPath('data', []);
    getJson(unitsUrl($site, $first))->assertOk();
    getJson(unitsUrl($site, $second))->assertOk();
    getJson(unitsUrl($site, $third))->assertForbidden();
});

it('shows a manager of the tenant the units of a condominium that is created later', function () {
    TenantRole::factory()->for(unitsUser())->create();
    $unit = Unit::factory()->create();

    getJson(unitsUrl($unit->site()->firstOrFail()))->assertOk()->assertJsonPath('data.*.id', [$unit->id]);
});

it('answers 401 for the units without a token', function () {
    $unit = Unit::factory()->create();
    $site = $unit->site()->firstOrFail();
    auth()->forgetGuards();

    getJson(unitsUrl($site))->assertUnauthorized();
    getJson(unitsUrl($site, $unit))->assertUnauthorized();
});
