<?php

use App\Auth\Models\User;
use App\OrgUnits\Database\Seeders\DemoTenantSeeder;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Registry\Access\SiteAccess;
use App\Registry\Models\Person;
use App\Registry\Models\SiteRole;
use App\Registry\Models\TenantRole;
use App\Registry\Models\Unit;
use App\Registry\Models\UnitHolder;
use App\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithTenants;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\travel;
use function Pest\Laravel\travelTo;

uses(InteractsWithTenants::class);

function seedDemoTenant(): void
{
    Artisan::call('db:seed', ['--class' => DemoTenantSeeder::class, '--force' => true]);
}

it('creates a tenant with two sites and their departments', function () {
    seedDemoTenant();

    $tenant = Tenant::query()->sole();
    $departments = $tenant->run(fn (): array => Site::query()->with('departments')->get()
        ->mapWithKeys(fn (Site $site): array => [$site->slug => $site->departments->pluck('slug')->sort()->values()->all()])
        ->all());

    expect($tenant->id)->toBe('demo')
        ->and($departments)->toEqual([
            'los-olivos' => ['accounting', 'finance', 'maintenance'],
            'los-aromos' => ['accounting', 'finance', 'maintenance'],
        ]);
});

it('creates a manager that can log in, with a role in force in every time zone', function () {
    travelTo(new DateTimeImmutable('2026-12-28T01:00:00Z'));
    seedDemoTenant();

    Tenant::query()->sole()->run(function (): void {
        $role = TenantRole::query()->sole();

        expect($role->role)->toBe(TenantRole::ROLE_MANAGER)
            ->and($role->user_id)->toBe(User::query()->where('email', 'manager@example.com')->sole()->id)
            ->and($role->starts_on->toDateString())->toBe('2026-12-27')
            ->and(Auth::validate(['email' => 'manager@example.com', 'password' => 'password']))->toBeTrue();
    });
});

it('creates a member of the committee and an owner that can log in and enter only their site', function (string $email, bool $seesAllUnits) {
    // In the demo sites today is the one of UTC, and the start date is the earliest one in the world.
    travelTo(new DateTimeImmutable('2026-12-28T01:00:00Z'));
    seedDemoTenant();

    Tenant::query()->sole()->run(function () use ($email, $seesAllUnits): void {
        $user = User::query()->where('email', $email)->sole();
        $access = SiteAccess::for($user, Site::query()->where('slug', 'los-olivos')->sole());

        expect(Auth::validate(['email' => $email, 'password' => 'password']))->toBeTrue()
            ->and($access->entersSite())->toBeTrue()
            ->and($access->seesAllUnits())->toBe($seesAllUnits)
            ->and($access->seesUnit(Unit::query()->where('code', 'A-101')->sole()))->toBeTrue()
            ->and(SiteAccess::for($user, Site::query()->where('slug', 'los-aromos')->sole())->entersSite())->toBeFalse()
            ->and(SiteRole::query()->sole()->starts_on->toDateString())->toBe('2026-12-27')
            ->and(UnitHolder::query()->sole()->starts_on->toDateString())->toBe('2026-12-27');
    });
})->with([
    'committee' => ['committee@example.com', true],
    'owner'     => ['owner@example.com', false],
]);

it('keeps deleted the person and the unit of the owner that were deleted', function () {
    seedDemoTenant();

    $tenant = Tenant::query()->sole();
    $tenant->run(function (): void {
        Person::query()->sole()->delete();
        Unit::query()->sole()->delete();
    });

    seedDemoTenant();

    $tenant->run(function (): void {
        expect(Person::query()->withTrashed()->sole()->trashed())->toBeTrue()
            ->and(Unit::query()->withTrashed()->sole()->trashed())->toBeTrue()
            ->and(UnitHolder::query()->count())->toBe(1);
    });
});

it('changes nothing when it runs again', function () {
    $rows = fn (): array => [
        DB::table('tenants')->get()->all(),
        Tenant::query()->sole()->run(fn (): array => [
            DB::table('ORG_sites')->orderBy('id')->get()->all(),
            DB::table('ORG_departments')->orderBy('id')->get()->all(),
            DB::table('users')->orderBy('id')->get()->all(),
            DB::table('REG_tenant_roles')->get()->all(),
            DB::table('REG_site_roles')->get()->all(),
            DB::table('REG_people')->get()->all(),
            DB::table('REG_units')->get()->all(),
            DB::table('REG_unit_holders')->get()->all(),
        ]),
    ];

    seedDemoTenant();
    $before = $rows();

    travel(1)->days();
    seedDemoTenant();

    expect($rows())->toEqual($before);
});

it('creates what is missing in the demo tenant, and keeps what was changed', function () {
    seedDemoTenant();

    $tenant = Tenant::query()->sole();
    $tenant->update(['name' => 'Renamed tenant']);
    $tenant->run(function (): void {
        Site::query()->where('slug', 'los-olivos')->update(['name' => 'Renamed site']);
        Department::query()->where('slug', 'finance')->delete();
    });

    seedDemoTenant();

    expect(Tenant::query()->sole()->name)->toBe('Renamed tenant');

    $tenant->run(function (): void {
        expect(Site::query()->orderBy('id')->pluck('name')->all())->toBe(['Renamed site', 'Los Aromos'])
            ->and(Department::query()->where('slug', 'finance')->count())->toBe(2)
            ->and(Department::query()->count())->toBe(6);
    });
});

it('refuses to run in production, and creates nothing', function () {
    app()->detectEnvironment(fn (): string => 'production');

    try {
        expect(seedDemoTenant(...))->toThrow(RuntimeException::class, 'The demo tenant cannot be created in production.');
    } finally {
        // The clean-up of the test asks for a confirmation in production.
        app()->detectEnvironment(fn (): string => 'testing');
    }

    assertDatabaseCount('tenants', 0);
});
