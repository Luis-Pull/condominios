<?php

use App\Auth\Models\User;
use App\OrgUnits\Database\Seeders\DemoTenantSeeder;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Registry\Models\TenantRole;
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
            ->and($role->user_id)->toBe(User::query()->sole()->id)
            ->and($role->starts_on->toDateString())->toBe('2026-12-27')
            ->and(Auth::validate(['email' => 'manager@example.com', 'password' => 'password']))->toBeTrue();
    });
});

it('changes nothing when it runs again', function () {
    $rows = fn (): array => [
        DB::table('tenants')->get()->all(),
        Tenant::query()->sole()->run(fn (): array => [
            DB::table('ORG_sites')->orderBy('id')->get()->all(),
            DB::table('ORG_departments')->orderBy('id')->get()->all(),
            DB::table('users')->get()->all(),
            DB::table('REG_tenant_roles')->get()->all(),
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
