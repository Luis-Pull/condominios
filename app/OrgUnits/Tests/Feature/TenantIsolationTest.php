<?php

use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Tenancy\Models\Tenant;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\InteractsWithTenants;
use Tests\Concerns\UsesPassportKeys;
use Tests\Support\TenantUser;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

uses(InteractsWithTenants::class, UsesPassportKeys::class);

it('creates the tables in the database of the tenant, not in the central one', function () {
    $tenant = Tenant::factory()->create();

    expect($tenant->run(fn (): bool => Schema::hasTable('ORG_sites') && Schema::hasTable('ORG_departments')))->toBeTrue()
        ->and(Schema::hasTable('ORG_sites'))->toBeFalse()
        ->and(Schema::hasTable('ORG_departments'))->toBeFalse();
});

it('keeps the sites and departments of each tenant apart', function () {
    $globex = Tenant::factory()->create(['id' => 'globex']);
    tenancy()->initialize($acme = Tenant::factory()->create(['id' => 'acme']));

    Site::factory()->create(['slug' => 'olivos']);
    $department = Department::factory()->create(['name' => 'Finance']);
    $site = "/api/tenants/globex/org-units/sites/{$department->site_id}";

    TenantUser::actingAsManager($globex);
    getJson('/api/tenants/globex/org-units/sites')->assertOk()->assertJsonPath('data', []);
    getJson($site)->assertNotFound();
    putJson($site, ['name' => 'Taken'])->assertNotFound();
    deleteJson($site)->assertNotFound();
    getJson($site . '/departments')->assertNotFound();
    postJson($site . '/departments', ['name' => 'Taken'])->assertNotFound();
    getJson($site . '/departments/' . $department->id)->assertNotFound();
    putJson($site . '/departments/' . $department->id, ['name' => 'Taken'])->assertNotFound();
    deleteJson($site . '/departments/' . $department->id)->assertNotFound();

    // The slug of a site of one tenant is free in the other.
    postJson('/api/tenants/globex/org-units/sites', ['name' => 'Olivos'])->assertCreated();

    TenantUser::actingAsManager($acme);
    getJson('/api/tenants/acme/org-units/sites')->assertOk()->assertJsonPath('meta.total', 2);
    getJson("/api/tenants/acme/org-units/sites/{$department->site_id}/departments")
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Finance');
});

it('gives every row the id of its tenant', function () {
    foreach (['acme', 'globex'] as $id) {
        $tenants = Tenant::factory()->create(['id' => $id])->run(function (): array {
            Department::factory()->create();

            return [DB::table('ORG_sites')->value('tenant_id'), DB::table('ORG_departments')->value('tenant_id')];
        });

        expect($tenants)->toBe([$id, $id]);
    }
});

it('rejects in the database a slug that is repeated in the tenant or in the site', function () {
    Tenant::factory()->create()->run(function (): void {
        $site = Site::factory()->create(['slug' => 'olivos']);
        Department::factory()->for($site)->create(['slug' => 'finance']);

        expect(fn () => Site::factory()->create(['slug' => 'olivos']))->toThrow(UniqueConstraintViolationException::class)
            ->and(fn () => Department::factory()->for($site)->create(['slug' => 'finance']))->toThrow(UniqueConstraintViolationException::class);

        Department::factory()->create(['slug' => 'finance']);
        expect(Department::query()->where('slug', 'finance')->count())->toBe(2);
    });
});

it('rejects in the database a department whose site is not of its tenant', function () {
    Tenant::factory()->create(['id' => 'acme'])->run(function (): void {
        $site = Site::factory()->create();
        $row = ['site_id' => $site->id, 'name' => 'Finance', 'slug' => 'finance'];

        expect(fn () => DB::table('ORG_departments')->insert(['tenant_id' => 'globex', ...$row]))->toThrow(QueryException::class)
            ->and(fn () => DB::table('ORG_departments')->insert(['site_id' => $site->id + 1] + $row))->toThrow(QueryException::class);

        // The same row is valid with the site and the tenant that it has by default.
        DB::table('ORG_departments')->insert($row);

        expect(fn () => DB::table('ORG_sites')->delete())->toThrow(QueryException::class)
            ->and(DB::table('ORG_sites')->count())->toBe(1);
    });
});
