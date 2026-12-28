<?php

use App\Auth\Models\User;
use App\OrgUnits\Models\Site;
use App\Registry\Access\SiteAccess;
use App\Registry\Models\Condominium;
use App\Registry\Models\Person;
use App\Registry\Models\SiteRole;
use App\Registry\Models\TenantRole;
use App\Registry\Models\Unit;
use App\Registry\Models\UnitHolder;
use App\Tenancy\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithTenants;

use function Pest\Laravel\travelTo;

uses(InteractsWithTenants::class);

beforeEach(function () {
    travelTo('2026-06-15 12:00:00');
    tenancy()->initialize(Tenant::factory()->create(['id' => 'acme']));

    foreach (['olivos' => ['O-101', 'O-102'], 'aromos' => ['A-101', 'A-102']] as $slug => $codes) {
        $site = Site::factory()->create(['slug' => $slug]);

        foreach ($codes as $code) {
            Unit::factory()->for($site)->create(['code' => $code]);
        }
    }
});

function condominium(string $slug): Site
{
    return Site::query()->where('slug', $slug)->sole();
}

function unitOf(string $code): Unit
{
    return Unit::query()->where('code', $code)->sole();
}

/**
 * A user as a request has it: read from the database, which fills in the tenant.
 */
function savedUser(): User
{
    return User::factory()->create()->refresh();
}

/**
 * Make the user a holder of a unit, with their only person of the registry.
 *
 * @param  array<string, mixed>  $attributes
 */
function holdUnit(User $user, string $code, array $attributes = []): UnitHolder
{
    $person = Person::query()->where('user_id', $user->id)->first() ?? Person::factory()->for($user)->create();

    return UnitHolder::factory()
        ->for(unitOf($code))
        ->for($person)
        ->create($attributes);
}

/**
 * The codes of the units that the user reads in a condominium, after checking that the list and the answer for
 * each unit agree.
 *
 * @return list<string>
 */
function readableUnits(User $user, Site $site, ?Carbon $on = null): array
{
    $access = SiteAccess::for($user, $site, $on);
    $listed = $access->limit(Unit::query())->orderBy('code')->get();
    $seen = Unit::query()->orderBy('code')->get()->filter(fn (Unit $unit): bool => $access->seesUnit($unit));

    expect($listed->modelKeys())->toBe(array_values($seen->modelKeys()));

    return array_values($listed->map(fn (Unit $unit): string => $unit->code)->all());
}

it('shows a holder only their own units', function (string $role) {
    $user = savedUser();
    holdUnit($user, 'O-101', ['role' => $role]);
    // The other unit has a holder too.
    holdUnit(User::factory()->create(), 'O-102');

    $olivos = SiteAccess::for($user, condominium('olivos'));

    expect($olivos->entersSite())->toBeTrue()
        ->and($olivos->seesAllUnits())->toBeFalse()
        ->and(readableUnits($user, condominium('olivos')))->toBe(['O-101'])
        ->and(SiteAccess::for($user, condominium('aromos'))->entersSite())->toBeFalse()
        ->and(readableUnits($user, condominium('aromos')))->toBe([]);
})->with([UnitHolder::ROLE_OWNER, UnitHolder::ROLE_RENTER, UnitHolder::ROLE_OCCUPANT]);

it('shows every unit of their condominium, and none of another, to the roles that run it', function (string $role) {
    $user = savedUser();
    SiteRole::factory()->for(condominium('olivos'))->for($user)->create(['role' => $role]);

    expect(SiteAccess::for($user, condominium('olivos'))->entersSite())->toBeTrue()
        ->and(readableUnits($user, condominium('olivos')))->toBe(['O-101', 'O-102'])
        ->and(SiteAccess::for($user, condominium('aromos'))->entersSite())->toBeFalse()
        ->and(readableUnits($user, condominium('aromos')))->toBe([]);
})->with([
    SiteRole::ROLE_ADMINISTRATOR,
    SiteRole::ROLE_ACCOUNTANT,
    SiteRole::ROLE_TREASURER,
    SiteRole::ROLE_COMMITTEE,
    SiteRole::ROLE_CARETAKER,
]);

it('lets the staff enter their condominium without seeing its units', function () {
    $user = savedUser();
    SiteRole::factory()->for(condominium('olivos'))->for($user)->create(['role' => SiteRole::ROLE_STAFF]);

    expect(SiteAccess::for($user, condominium('olivos'))->entersSite())->toBeTrue()
        ->and(readableUnits($user, condominium('olivos')))->toBe([])
        ->and(SiteAccess::for($user, condominium('aromos'))->entersSite())->toBeFalse();
});

it('shows every condominium to a manager of the tenant, also one that is created later', function () {
    $user = savedUser();
    TenantRole::factory()->for($user)->create();
    $later = Site::factory()->create();
    Unit::factory()->for($later)->create(['code' => 'L-101']);

    expect(readableUnits($user, condominium('olivos')))->toBe(['O-101', 'O-102'])
        ->and(readableUnits($user, condominium('aromos')))->toBe(['A-101', 'A-102'])
        ->and(readableUnits($user, $later))->toBe(['L-101'])
        ->and(SiteAccess::for($user, $later)->entersSite())->toBeTrue();
});

it('gives nothing to a user without roles or units', function () {
    $user = savedUser();
    // Others have them.
    TenantRole::factory()->create();
    SiteRole::factory()->for(condominium('olivos'))->create();
    holdUnit(User::factory()->create(), 'O-101');
    // And this unit has a holder without an account.
    UnitHolder::factory()->for(unitOf('O-102'))->create();

    expect(SiteAccess::for($user, condominium('olivos'))->entersSite())->toBeFalse()
        ->and(readableUnits($user, condominium('olivos')))->toBe([]);
});

it('counts a role or a unit only from its first day to its last one', function (string $link, string $startsOn, ?string $endsOn, bool $inForce) {
    $user = savedUser();
    $dates = ['starts_on' => $startsOn, 'ends_on' => $endsOn];

    match ($link) {
        'tenant role' => TenantRole::factory()->for($user)->create($dates),
        'site role'   => SiteRole::factory()->for(condominium('olivos'))->for($user)->create($dates),
        default       => holdUnit($user, 'O-101', $dates),
    };

    expect(SiteAccess::for($user, condominium('olivos'))->entersSite())->toBe($inForce)
        ->and(readableUnits($user, condominium('olivos')) !== [])->toBe($inForce);
})->with(['tenant role', 'site role', 'unit'])->with([
    'ended yesterday' => ['2026-01-01', '2026-06-14', false],
    'starts tomorrow' => ['2026-06-16', null, false],
    'ends today'      => ['2026-01-01', '2026-06-15', true],
    'starts today'    => ['2026-06-15', null, true],
]);

it('takes today from the timezone of the condominium', function (string $link, string $now, string $startsOn, ?string $endsOn, bool $inForce) {
    travelTo($now);
    $olivos = condominium('olivos');
    Condominium::factory()->for($olivos)->create(['timezone' => 'America/Argentina/Buenos_Aires']);
    $user = savedUser();
    $dates = ['starts_on' => $startsOn, 'ends_on' => $endsOn];

    match ($link) {
        'tenant role' => TenantRole::factory()->for($user)->create($dates),
        'site role'   => SiteRole::factory()->for($olivos)->for($user)->create($dates),
        default       => holdUnit($user, 'O-101', $dates),
    };

    expect($user->can('view', $olivos))->toBe($inForce)
        ->and($user->can('view', unitOf('O-101')))->toBe($inForce)
        ->and(readableUnits($user, $olivos) !== [])->toBe($inForce);
})->with(['tenant role', 'site role', 'unit'])->with([
    // Buenos Aires is three hours behind UTC, so both moments are on 16 June in UTC.
    'starts tomorrow, at 21:30 on 15 June' => ['2026-06-16 00:30:00', '2026-06-16', null, false],
    'ends today, at 21:30 on 15 June'      => ['2026-06-16 00:30:00', '2026-01-01', '2026-06-15', true],
    'starts today, at 00:30 on 16 June'    => ['2026-06-16 03:30:00', '2026-06-16', null, true],
    'ended yesterday, at 00:30 on 16 June' => ['2026-06-16 03:30:00', '2026-01-01', '2026-06-15', false],
]);

it('takes today from the timezone of the application for a site without a condominium', function () {
    travelTo('2026-06-16 00:30:00');
    $user = savedUser();
    holdUnit($user, 'O-101', ['starts_on' => '2026-01-01', 'ends_on' => '2026-06-15']);
    holdUnit($user, 'O-102', ['starts_on' => '2026-06-16']);

    expect(readableUnits($user, condominium('olivos')))->toBe(['O-102']);
});

it('keeps the day that is asked, whatever the timezone of the condominium is', function () {
    Condominium::factory()->for(condominium('olivos'))->create(['timezone' => 'America/Argentina/Buenos_Aires']);
    $user = savedUser();
    holdUnit($user, 'O-101', ['starts_on' => '2026-01-01', 'ends_on' => '2026-03-31']);
    holdUnit($user, 'O-102', ['starts_on' => '2026-04-01']);

    expect(readableUnits($user, condominium('olivos'), Carbon::parse('2026-04-01 00:30:00')))->toBe(['O-102']);
});

it('resolves the access of the day that is asked', function () {
    $user = savedUser();
    holdUnit($user, 'O-101', ['starts_on' => '2026-01-01', 'ends_on' => '2026-03-31']);
    holdUnit($user, 'O-102', ['starts_on' => '2026-04-01']);

    expect(readableUnits($user, condominium('olivos'), Carbon::parse('2025-12-31')))->toBe([])
        ->and(readableUnits($user, condominium('olivos'), Carbon::parse('2026-03-31 23:59:59')))->toBe(['O-101'])
        ->and(readableUnits($user, condominium('olivos'), Carbon::parse('2026-04-01')))->toBe(['O-102'])
        ->and(readableUnits($user, condominium('olivos')))->toBe(['O-102']);
});

it('keeps apart the links of a user in two condominiums', function () {
    $user = savedUser();
    SiteRole::factory()->for(condominium('olivos'))->for($user)->create(['role' => SiteRole::ROLE_COMMITTEE]);
    holdUnit($user, 'A-102');

    expect(readableUnits($user, condominium('olivos')))->toBe(['O-101', 'O-102'])
        ->and(readableUnits($user, condominium('aromos')))->toBe(['A-102']);
});

it('leaves a former member of the committee with the unit that they own', function () {
    $user = savedUser();
    SiteRole::factory()->for(condominium('olivos'))->for($user)
        ->create(['role' => SiteRole::ROLE_COMMITTEE, 'ends_on' => '2026-06-14']);
    holdUnit($user, 'O-102');

    expect(readableUnits($user, condominium('olivos')))->toBe(['O-102']);
});

it('gives nothing through a deleted person or a deleted unit', function (string $deleted) {
    $user = savedUser();
    $holder = holdUnit($user, 'O-101');
    ($deleted === 'person' ? $holder->person() : $holder->unit())->firstOrFail()->delete();

    expect(SiteAccess::for($user, condominium('olivos'))->entersSite())->toBeFalse()
        ->and(readableUnits($user, condominium('olivos')))->toBe([]);
})->with(['person', 'unit']);

it('gives nothing to a user of another tenant with the same id', function () {
    $user = savedUser();
    TenantRole::factory()->for($user)->create();
    SiteRole::factory()->for(condominium('olivos'))->for($user)->create();
    holdUnit($user, 'O-101');

    Tenant::factory()->create(['id' => 'globex']);
    tenancy()->initialize('globex');
    $foreigner = savedUser();
    tenancy()->initialize('acme');

    expect($foreigner->id)->toBe($user->id)
        ->and(SiteAccess::for($foreigner, condominium('olivos'))->entersSite())->toBeFalse()
        ->and(readableUnits($foreigner, condominium('olivos')))->toBe([]);
});

it('limits a query whatever its other conditions are', function () {
    $user = savedUser();
    holdUnit($user, 'O-101');
    $access = SiteAccess::for($user, condominium('olivos'));

    $before = $access->limit(Unit::query()->where('code', 'O-101')->orWhere('code', 'A-101'));
    $after = $access->limit(Unit::query())->where('code', 'O-101')->orWhere('code', 'A-101');
    UnitHolder::factory()->for(unitOf('A-101'))->create();
    $related = UnitHolder::query()->whereHas('unit', fn (Builder $units) => $access->limit($units));

    expect($before->pluck('code')->all())->toBe(['O-101'])
        ->and($after->pluck('code')->all())->toBe(['O-101'])
        ->and($after->count())->toBe(1)
        ->and($related->sole()->unit?->code)->toBe('O-101');
});

it('lists the sites that the user enters, each with the day of its timezone', function (string $link, string $startsOn, ?string $endsOn, array $slugs) {
    // It is 15 June in Buenos Aires, 16 June in UTC, the day of a site without a condominium, and in Tokyo.
    travelTo('2026-06-16 00:30:00');
    Condominium::factory()->for(condominium('olivos'))->create(['timezone' => 'America/Argentina/Buenos_Aires']);
    Condominium::factory()->for(condominium('aromos'))->create(['timezone' => 'Asia/Tokyo']);
    Unit::factory()->for(Site::factory()->create(['slug' => 'cedros']))->create(['code' => 'C-101']);
    $user = savedUser();
    $dates = ['starts_on' => $startsOn, 'ends_on' => $endsOn];

    if ($link === 'tenant role') {
        TenantRole::factory()->for($user)->create($dates);
    }

    foreach (['olivos' => 'O-101', 'aromos' => 'A-101', 'cedros' => 'C-101'] as $slug => $code) {
        match ($link) {
            'site role' => SiteRole::factory()->for(condominium($slug))->for($user)->create($dates),
            'unit'      => holdUnit($user, $code, $dates),
            default     => null,
        };
    }

    $entered = Site::query()->orderBy('slug')->get()->filter(fn (Site $site): bool => $user->can('view', $site));

    expect(SiteAccess::limitSites($user, Site::query())->orderBy('slug')->pluck('slug')->all())->toBe($slugs)
        ->and(array_values($entered->pluck('slug')->all()))->toBe($slugs);
})->with(['tenant role', 'site role', 'unit'])->with([
    'started on 15 June' => ['2026-06-15', null, ['aromos', 'cedros', 'olivos']],
    'starts on 16 June'  => ['2026-06-16', null, ['aromos', 'cedros']],
    'ends on 15 June'    => ['2026-01-01', '2026-06-15', ['olivos']],
]);

it('lists no site through a deleted person, a deleted unit or a user of another tenant', function () {
    $user = savedUser();
    holdUnit($user, 'O-101')->unit()->firstOrFail()->delete();
    $withoutPerson = savedUser();
    holdUnit($withoutPerson, 'A-101')->person()->firstOrFail()->delete();
    TenantRole::factory()->for($foreigner = savedUser())->create();
    $foreigner->tenant_id = 'globex';

    foreach ([$user, $withoutPerson, $foreigner] as $stranger) {
        expect(SiteAccess::limitSites($stranger, Site::query())->count())->toBe(0);
    }
});

it('limits a query of sites whatever its other conditions are', function () {
    $user = savedUser();
    holdUnit($user, 'O-101');

    $before = SiteAccess::limitSites($user, Site::query()->where('slug', 'olivos')->orWhere('slug', 'aromos'));
    $after = SiteAccess::limitSites($user, Site::query())->where('slug', 'olivos')->orWhere('slug', 'aromos');

    expect($before->pluck('slug')->all())->toBe(['olivos'])
        ->and($after->pluck('slug')->all())->toBe(['olivos']);
});

it('resolves the access with four queries, and answers without more', function () {
    $user = savedUser();
    SiteRole::factory()->for(condominium('olivos'))->for($user)->create();
    holdUnit($user, 'O-101');
    $olivos = condominium('olivos');
    $unit = unitOf('O-102');

    DB::enableQueryLog();
    $access = SiteAccess::for($user, $olivos);

    expect($access->entersSite())->toBeTrue()
        ->and($access->seesUnit($unit))->toBeTrue()
        ->and(DB::getQueryLog())->toHaveCount(4);
});

it('answers the policies of a condominium and of a unit', function () {
    $user = savedUser();
    holdUnit($user, 'O-101');

    expect($user->can('view', condominium('olivos')))->toBeTrue()
        ->and($user->can('view', condominium('aromos')))->toBeFalse()
        ->and($user->can('view', unitOf('O-101')))->toBeTrue()
        ->and($user->can('view', unitOf('O-102')))->toBeFalse()
        ->and($user->can('view', unitOf('A-101')))->toBeFalse();
});
