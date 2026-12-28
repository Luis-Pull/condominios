<?php

use App\Auth\Models\User;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Condominium;
use App\Registry\Models\Person;
use App\Registry\Models\SiteRole;
use App\Registry\Models\TenantRole;
use App\Tenancy\Models\Tenant;
use Tests\Concerns\InteractsWithTenants;
use Tests\Concerns\UsesPassportKeys;
use Tests\Support\TenantUser;

use function Pest\Laravel\getJson;
use function Pest\Laravel\travelTo;

uses(InteractsWithTenants::class, UsesPassportKeys::class);

beforeEach(function () {
    travelTo('2026-06-15 12:00:00');
    Tenant::factory()->create(['id' => 'acme']);
});

/**
 * Log in as a new user of acme, and write in its database what the test needs about that user.
 *
 * @param  Closure(User): mixed  $prepare
 */
function actingInAcme(Closure $prepare): User
{
    $tenant = Tenant::query()->findOrFail('acme');
    $user = TenantUser::actingAs($tenant);
    $tenant->run(fn (): mixed => $prepare($user));

    return $user;
}

it('shows the user, their person and their roles, and nothing of another user', function () {
    $user = actingInAcme(function (User $user): void {
        $site = Site::factory()->create();
        $department = Department::factory()->for($site)->create();
        Person::factory()->for($user)->create([
            'name'            => 'Ana Pérez',
            'document_number' => '30111222',
            'email'           => 'ana@example.com',
            'phone'           => null,
        ]);
        TenantRole::factory()->for($user)->create();
        SiteRole::factory()->for($site)->for($user)->create(['role' => SiteRole::ROLE_COMMITTEE, 'ends_on' => '2026-12-31']);
        SiteRole::factory()->for($user)->create(['role' => SiteRole::ROLE_STAFF, 'department_id' => $department->id]);

        // Another user has them too.
        $other = User::factory()->create();
        Person::factory()->for($other)->create();
        TenantRole::factory()->for($other)->create();
        SiteRole::factory()->for($site)->for($other)->create();
    });

    getJson('/api/tenants/acme/auth/me')->assertOk()->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => [
            'id'     => $user->id,
            'name'   => $user->name,
            'email'  => $user->email,
            'person' => [
                'id'              => 1,
                'name'            => 'Ana Pérez',
                'document_number' => '30111222',
                'email'           => 'ana@example.com',
                'phone'           => null,
            ],
            'tenant_roles' => [
                ['role' => 'manager', 'starts_on' => '2026-01-01', 'ends_on' => null],
            ],
            'site_roles' => [
                ['role' => 'committee', 'site_id' => 1, 'department_id' => null, 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31'],
                ['role' => 'staff', 'site_id' => 1, 'department_id' => 1, 'starts_on' => '2026-01-01', 'ends_on' => null],
            ],
        ],
        'errors' => null,
    ]);
});

it('shows a user without a person or roles, whatever the other users have', function () {
    actingInAcme(function (): void {
        Person::factory()->for(User::factory())->create();
        TenantRole::factory()->create();
        SiteRole::factory()->create();
    });

    getJson('/api/tenants/acme/auth/me')
        ->assertOk()
        ->assertJsonPath('data.person', null)
        ->assertJsonPath('data.tenant_roles', [])
        ->assertJsonPath('data.site_roles', []);
});

it('does not show a person that was deleted from the registry', function () {
    actingInAcme(fn (User $user): ?bool => Person::factory()->for($user)->create()->delete());

    getJson('/api/tenants/acme/auth/me')->assertOk()->assertJsonPath('data.person', null);
});

it('shows a role only from its first day to its last one', function (string $startsOn, ?string $endsOn, int $shown) {
    actingInAcme(function (User $user) use ($startsOn, $endsOn): void {
        SiteRole::factory()->for($user)->create(['starts_on' => $startsOn, 'ends_on' => $endsOn]);
        TenantRole::factory()->for($user)->create(['starts_on' => $startsOn, 'ends_on' => $endsOn]);
    });

    getJson('/api/tenants/acme/auth/me')
        ->assertOk()
        ->assertJsonCount($shown, 'data.site_roles')
        ->assertJsonCount($shown, 'data.tenant_roles');
})->with([
    'ended yesterday' => ['2026-01-01', '2026-06-14', 0],
    'starts tomorrow' => ['2026-06-16', null, 0],
    'ends today'      => ['2026-01-01', '2026-06-15', 1],
    'starts today'    => ['2026-06-15', null, 1],
]);

it('takes today from the timezone of each condominium', function () {
    // It is 21:30 on 15 June in Buenos Aires.
    travelTo('2026-06-16 00:30:00');

    actingInAcme(function (User $user): void {
        $dates = ['starts_on' => '2026-01-01', 'ends_on' => '2026-06-15'];

        foreach (['America/Argentina/Buenos_Aires', 'Europe/Madrid'] as $timezone) {
            $site = Site::factory()->create();
            Condominium::factory()->for($site)->create(['timezone' => $timezone]);
            SiteRole::factory()->for($site)->for($user)->create($dates);
        }

        // In force while it is in one condominium.
        TenantRole::factory()->for($user)->create($dates);
    });

    getJson('/api/tenants/acme/auth/me')
        ->assertOk()
        ->assertJsonCount(1, 'data.site_roles')
        ->assertJsonPath('data.site_roles.0.site_id', 1)
        ->assertJsonCount(1, 'data.tenant_roles');
});

it('shows the manager of a tenant that has no condominiums yet', function () {
    actingInAcme(fn (User $user): TenantRole => TenantRole::factory()->for($user)->create());

    getJson('/api/tenants/acme/auth/me')->assertOk()->assertJsonPath('data.tenant_roles.0.role', 'manager');
});

it('shows a manager from the day on which they may create a site', function () {
    // It is 16 June in the timezone of the application, and still 15 June in the only condominium.
    travelTo('2026-06-16 00:30:00');

    $user = actingInAcme(function (User $user): void {
        $site = Site::factory()->create();
        Condominium::factory()->for($site)->create(['timezone' => 'America/Argentina/Buenos_Aires']);
        TenantRole::factory()->for($user)->create(['starts_on' => '2026-06-16']);
    });

    expect(Tenant::query()->findOrFail('acme')->run(fn (): bool => $user->can('create', Site::class)))->toBeTrue();
    getJson('/api/tenants/acme/auth/me')->assertOk()->assertJsonPath('data.tenant_roles.0.role', 'manager');
});
