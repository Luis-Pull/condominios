<?php

use App\Auth\Models\User;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Building;
use App\Registry\Models\CommonArea;
use App\Registry\Models\Condominium;
use App\Registry\Models\ImportBatch;
use App\Registry\Models\ImportRow;
use App\Registry\Models\Person;
use App\Registry\Models\SiteRole;
use App\Registry\Models\TenantRole;
use App\Registry\Models\Unit;
use App\Registry\Models\UnitHolder;
use App\Tenancy\Models\Tenant;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithTenants;
use Tests\Support\UserReference;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertModelExists;

uses(InteractsWithTenants::class);

beforeEach(function () {
    tenancy()->initialize(Tenant::factory()->create(['id' => 'acme']));
});

it('gives every row the id of its tenant', function () {
    Condominium::factory()->create();
    CommonArea::factory()->for(Building::factory())->create();
    SiteRole::factory()->for(Department::factory())->create();
    TenantRole::factory()->create();
    ImportRow::factory()->create();
    UnitHolder::factory()->create();

    foreach ([
        'REG_condominiums', 'REG_buildings', 'REG_people', 'REG_site_roles', 'REG_tenant_roles',
        'REG_import_batches', 'REG_common_areas', 'REG_units', 'REG_import_rows', 'REG_unit_holders',
    ] as $table) {
        assertDatabaseCount($table, 1);
        assertDatabaseHas($table, ['tenant_id' => 'acme']);
    }
});

it('keeps one condominium for each site', function () {
    $site = Site::factory()->create();
    $condominium = Condominium::factory()->for($site)->create();

    expect($condominium->getKey())->toBe($site->id)
        ->and(fn () => Condominium::factory()->for($site)->create())->toThrow(UniqueConstraintViolationException::class);
});

it('rejects a repeated name of a building or code of a unit only in the same site', function () {
    $site = Site::factory()->create();
    Building::factory()->for($site)->create(['name' => 'Tower A']);
    Unit::factory()->for($site)->create(['code' => 'A-101']);

    expect(fn () => Building::factory()->for($site)->create(['name' => 'Tower A']))->toThrow(UniqueConstraintViolationException::class)
        ->and(fn () => Unit::factory()->for($site)->create(['code' => 'A-101']))->toThrow(UniqueConstraintViolationException::class);

    assertModelExists(Building::factory()->create(['name' => 'Tower A']));
    assertModelExists(Unit::factory()->create(['code' => 'A-101']));
});

it('keeps the code of a deleted unit taken', function () {
    $unit = Unit::factory()->create(['code' => 'A-101']);
    $unit->delete();

    expect(fn () => Unit::factory()->for($unit->site()->firstOrFail())->create(['code' => 'A-101']))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('rejects a repeated name of a common area only in the same building', function () {
    $building = Building::factory()->create();
    CommonArea::factory()->for($building)->create(['name' => 'Lobby']);

    expect(fn () => CommonArea::factory()->for($building)->create(['name' => 'Lobby']))->toThrow(UniqueConstraintViolationException::class);

    $site = $building->site()->firstOrFail();
    assertModelExists(CommonArea::factory()->for(Building::factory()->for($site))->create(['name' => 'Lobby']));
    assertModelExists(CommonArea::factory()->for($site)->create(['name' => 'Lobby']));
});

it('rejects a repeated name among the common areas of the whole condominium', function () {
    $site = Site::factory()->create();
    CommonArea::factory()->for($site)->create(['name' => 'Park']);

    expect(fn () => CommonArea::factory()->for($site)->create(['name' => 'Park']))->toThrow(UniqueConstraintViolationException::class);
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'SQLite has no NULLS NOT DISTINCT.');

it('rejects a repeated document or account of a person, and accepts people without them', function () {
    $user = User::factory()->create();
    Person::factory()->for($user)->create(['document_number' => '30111222']);

    expect(fn () => Person::factory()->create(['document_number' => '30111222']))->toThrow(UniqueConstraintViolationException::class)
        ->and(fn () => Person::factory()->for($user)->create())->toThrow(UniqueConstraintViolationException::class);

    Person::factory()->count(2)->create(['document_number' => null, 'user_id' => null]);
    assertDatabaseCount('REG_people', 3);
});

it('accepts the same role in two departments, but not twice in one', function () {
    $site = Site::factory()->create();
    $user = User::factory()->create();
    $finance = Department::factory()->for($site)->create();
    SiteRole::factory()->for($finance)->for($user)->create();

    expect(fn () => SiteRole::factory()->for($finance)->for($user)->create())->toThrow(UniqueConstraintViolationException::class);

    assertModelExists(SiteRole::factory()->for(Department::factory()->for($site))->for($user)->create());
});

it('rejects a repeated role without a department', function () {
    $site = Site::factory()->create();
    $user = User::factory()->create();
    SiteRole::factory()->for($site)->for($user)->create();

    expect(fn () => SiteRole::factory()->for($site)->for($user)->create())->toThrow(UniqueConstraintViolationException::class);
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'SQLite has no NULLS NOT DISTINCT.');

it('rejects a repeated role in the tenant, unless it starts on another date', function () {
    $user = User::factory()->create();
    TenantRole::factory()->for($user)->create(['starts_on' => '2026-01-01']);

    expect(fn () => TenantRole::factory()->for($user)->create(['starts_on' => '2026-01-01']))->toThrow(UniqueConstraintViolationException::class);

    assertModelExists(TenantRole::factory()->for($user)->create(['starts_on' => '2026-06-01']));
});

it('rejects a repeated row of a spreadsheet and a repeated holder of a unit', function () {
    $row = ImportRow::factory()->create();
    $holder = UnitHolder::factory()->create();

    expect(fn () => $row->replicate()->save())->toThrow(UniqueConstraintViolationException::class)
        ->and(fn () => $holder->replicate()->save())->toThrow(UniqueConstraintViolationException::class);
});

it('rejects a reference to a record of another site', function () {
    $site = ['site_id' => Site::factory()->create()->id];
    $building = Building::factory()->create();
    $isForeignKeyError = function (QueryException $exception): void {
        expect(strtolower($exception->getMessage()))->toContain('foreign key constraint');
    };

    expect(fn () => Unit::factory()->for($building)->create($site))->toThrow($isForeignKeyError)
        ->and(fn () => Unit::factory()->for(Unit::factory(), 'parentUnit')->create($site))->toThrow($isForeignKeyError)
        ->and(fn () => CommonArea::factory()->for($building)->create($site))->toThrow($isForeignKeyError)
        ->and(fn () => SiteRole::factory()->for(Department::factory())->create($site))->toThrow($isForeignKeyError)
        ->and(fn () => ImportRow::factory()->for(ImportBatch::factory())->create($site))->toThrow($isForeignKeyError)
        ->and(fn () => UnitHolder::factory()->for(Unit::factory())->create($site))->toThrow($isForeignKeyError);
});

it('names only users of its tenant, which cannot be deleted', function () {
    UserReference::assertEnforced(Person::factory(), 'user_id');
    UserReference::assertEnforced(SiteRole::factory(), 'user_id');
    UserReference::assertEnforced(TenantRole::factory(), 'user_id');
    UserReference::assertEnforced(ImportBatch::factory(), 'imported_by');
});

it('rejects a row that names another tenant', function () {
    $site = Site::factory()->create();
    $building = ['site_id' => $site->id, 'name' => 'Tower A', 'status' => Building::STATUS_ACTIVE];

    expect(fn () => DB::table('REG_buildings')->insert(['tenant_id' => 'globex', ...$building]))->toThrow(QueryException::class);

    // The same row is valid with the tenant that it has by default.
    DB::table('REG_buildings')->insert($building);
    assertDatabaseCount('REG_buildings', 1);
});

it('does not delete a building that has units', function () {
    $building = Building::factory()->has(Unit::factory())->create();

    expect(fn () => $building->delete())->toThrow(QueryException::class);
    assertModelExists($building);
});

it('relates the records of a condominium', function () {
    $site = Site::factory()->create();
    $building = Building::factory()->for($site)->create();
    $apartment = Unit::factory()->for($building)->create();
    $parking = Unit::factory()->for($site)->for($apartment, 'parentUnit')->create(['type' => Unit::TYPE_PARKING]);
    $lobby = CommonArea::factory()->for($building)->create();
    $park = CommonArea::factory()->for($site)->create();
    $holder = UnitHolder::factory()->for($apartment)->create(['starts_on' => '2026-03-01'])->refresh();
    $row = ImportRow::factory()->create(['payload' => ['unit' => 'A-101']])->refresh();

    expect($building->units()->sole()->is($apartment))->toBeTrue()
        ->and($building->commonAreas()->sole()->is($lobby))->toBeTrue()
        ->and($park->building)->toBeNull()
        ->and($apartment->accessoryUnits()->sole()->is($parking))->toBeTrue()
        ->and($parking->parentUnit?->is($apartment))->toBeTrue()
        ->and($apartment->holders()->sole()->is($holder))->toBeTrue()
        ->and($holder->person?->unitHolders()->sole()->is($holder))->toBeTrue()
        ->and($holder->starts_on->toDateString())->toBe('2026-03-01')
        ->and($holder->is_billing_contact)->toBeTrue()
        ->and($row->importBatch?->rows()->sole()->is($row))->toBeTrue()
        ->and($row->payload)->toBe(['unit' => 'A-101']);
});

it('relates a user with its person and its roles', function () {
    $user = User::factory()->create();
    $person = Person::factory()->for($user)->create();
    $siteRole = SiteRole::factory()->for($user)->create();
    $tenantRole = TenantRole::factory()->for($user)->create();
    Person::factory()->create();
    SiteRole::factory()->create();
    TenantRole::factory()->create();

    expect($user->person?->is($person))->toBeTrue()
        ->and($user->siteRoles()->sole()->is($siteRole))->toBeTrue()
        ->and($user->tenantRoles()->sole()->is($tenantRole))->toBeTrue()
        ->and($person->user?->is($user))->toBeTrue()
        ->and($siteRole->user?->is($user))->toBeTrue()
        ->and($tenantRole->user?->is($user))->toBeTrue();
});
