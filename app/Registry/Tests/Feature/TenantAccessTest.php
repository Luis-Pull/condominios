<?php

use App\Auth\Models\User;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Registry\Access\TenantAccess;
use App\Registry\Models\Condominium;
use App\Registry\Models\SiteRole;
use App\Registry\Models\TenantRole;
use App\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithTenants;

use function Pest\Laravel\travelTo;

uses(InteractsWithTenants::class);

beforeEach(function () {
    travelTo('2026-06-15 12:00:00');
    tenancy()->initialize(Tenant::factory()->create(['id' => 'acme']));
});

it('joins the roles of a user in every condominium', function () {
    $user = User::factory()->create()->refresh();
    SiteRole::factory()->for($user)->create(['role' => SiteRole::ROLE_STAFF]);
    SiteRole::factory()->for($user)->create(['role' => SiteRole::ROLE_TREASURER]);
    // The role of someone else.
    SiteRole::factory()->create(['role' => SiteRole::ROLE_ACCOUNTANT]);

    $access = TenantAccess::for($user);

    expect($access->isTenantManager)->toBeFalse()
        ->and($access->holds(SiteRole::ROLE_TREASURER))->toBeTrue()
        ->and($access->holds(SiteRole::ROLE_ACCOUNTANT, SiteRole::ROLE_ADMINISTRATOR))->toBeFalse()
        ->and($access->seesWholeSite())->toBeTrue();
});

it('tells the roles of a whole condominium from the ones of one area', function () {
    $user = User::factory()->create()->refresh();
    SiteRole::factory()->for($user)->for(Department::factory())->create(['role' => SiteRole::ROLE_ADMINISTRATOR]);
    SiteRole::factory()->for($user)->create(['role' => SiteRole::ROLE_TREASURER]);

    $access = TenantAccess::for($user);

    expect($access->holds(SiteRole::ROLE_ADMINISTRATOR))->toBeTrue()
        ->and($access->holdsInWholeSite(SiteRole::ROLE_ADMINISTRATOR))->toBeFalse()
        ->and($access->holdsInWholeSite(SiteRole::ROLE_TREASURER))->toBeTrue();
});

it('gives a manager every role, also in a tenant without condominiums', function () {
    $user = User::factory()->create()->refresh();
    TenantRole::factory()->for($user)->create();

    $access = TenantAccess::for($user);

    expect(Site::query()->count())->toBe(0)
        ->and($access->isTenantManager)->toBeTrue()
        ->and($access->holds(SiteRole::ROLE_ACCOUNTANT))->toBeTrue()
        ->and($access->holdsInWholeSite(SiteRole::ROLE_ACCOUNTANT))->toBeTrue()
        ->and($access->seesWholeSite())->toBeTrue();
});

it('counts a role only from its first day to its last one', function (string $startsOn, ?string $endsOn, bool $inForce) {
    $dates = ['starts_on' => $startsOn, 'ends_on' => $endsOn];
    $manager = User::factory()->create()->refresh();
    TenantRole::factory()->for($manager)->create($dates);
    $accountant = User::factory()->create()->refresh();
    SiteRole::factory()->for($accountant)->create(['role' => SiteRole::ROLE_ACCOUNTANT, ...$dates]);

    expect(TenantAccess::for($manager)->isTenantManager)->toBe($inForce)
        ->and(TenantAccess::for($accountant)->seesWholeSite())->toBe($inForce);
})->with([
    'ended yesterday' => ['2026-01-01', '2026-06-14', false],
    'starts tomorrow' => ['2026-06-16', null, false],
    'ends today'      => ['2026-01-01', '2026-06-15', true],
    'starts today'    => ['2026-06-15', null, true],
]);

it('takes today from the timezone of the condominium of each role', function () {
    // It is still 15 June in Buenos Aires, and already 16 June in Madrid.
    travelTo('2026-06-16 00:30:00');
    $buenosAires = Condominium::factory()->create(['timezone' => 'America/Argentina/Buenos_Aires'])->site_id;
    $madrid = Condominium::factory()->create(['timezone' => 'Europe/Madrid'])->site_id;
    $user = User::factory()->create()->refresh();
    SiteRole::factory()->for($user)->create(['site_id' => $buenosAires, 'role' => SiteRole::ROLE_ACCOUNTANT, 'ends_on' => '2026-06-15']);
    SiteRole::factory()->for($user)->create(['site_id' => $madrid, 'role' => SiteRole::ROLE_TREASURER, 'ends_on' => '2026-06-15']);

    expect(TenantAccess::for($user)->siteRoles)->toBe([SiteRole::ROLE_ACCOUNTANT]);
});

it('keeps a manager while the role is in force in any condominium', function (string $now, string $startsOn, ?string $endsOn, bool $inForce) {
    travelTo($now);
    Condominium::factory()->create(['timezone' => 'America/Argentina/Buenos_Aires']);
    Condominium::factory()->create(['timezone' => 'Europe/Madrid']);
    $user = User::factory()->create()->refresh();
    TenantRole::factory()->for($user)->create(['starts_on' => $startsOn, 'ends_on' => $endsOn]);

    expect(TenantAccess::for($user)->isTenantManager)->toBe($inForce);
})->with([
    'last day, only in Buenos Aires' => ['2026-06-16 00:30:00', '2026-01-01', '2026-06-15', true],
    'first day, only in Madrid'      => ['2026-06-15 22:30:00', '2026-06-16', null, true],
    'ended in both'                  => ['2026-06-16 03:30:00', '2026-01-01', '2026-06-15', false],
    'starts later in both'           => ['2026-06-15 21:30:00', '2026-06-16', null, false],
]);

it('gives nothing to a user of another tenant with the same id', function () {
    $user = User::factory()->create()->refresh();
    TenantRole::factory()->for($user)->create();
    SiteRole::factory()->for($user)->create();

    Tenant::factory()->create(['id' => 'globex']);
    tenancy()->initialize('globex');
    $foreigner = User::factory()->create()->refresh();
    tenancy()->initialize('acme');

    $access = TenantAccess::for($foreigner);

    expect($foreigner->id)->toBe($user->id)
        ->and($access->isTenantManager)->toBeFalse()
        ->and($access->siteRoles)->toBe([]);
});

it('resolves the access with four queries, whatever the number of condominiums is', function () {
    $user = User::factory()->create()->refresh();
    SiteRole::factory()->count(3)->for($user)->create();

    DB::enableQueryLog();

    expect(TenantAccess::for($user)->seesWholeSite())->toBeTrue()
        ->and(DB::getQueryLog())->toHaveCount(4);
});
