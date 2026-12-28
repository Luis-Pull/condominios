<?php

use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Registry\Models\SiteRole;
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
    TenantUser::actingAsManager($tenant);
});

function departmentsUrl(Site $site): string
{
    return "/api/tenants/acme/org-units/sites/{$site->id}/departments";
}

it('lists the departments of the site by name, in pages', function () {
    $site = Site::factory()->create();
    Department::factory()->create();
    $finance = Department::factory()->for($site)->create(['name' => 'Finance', 'slug' => 'finance']);
    $accounting = Department::factory()->for($site)->create(['name' => 'Accounting', 'slug' => 'accounting']);

    getJson(departmentsUrl($site))->assertOk()->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => [
            ['id' => $accounting->id, 'site_id' => $site->id, 'name' => 'Accounting', 'slug' => 'accounting'],
            ['id' => $finance->id, 'site_id' => $site->id, 'name' => 'Finance', 'slug' => 'finance'],
        ],
        'errors' => null,
        'meta'   => ['current_page' => 1, 'last_page' => 1, 'per_page' => 15, 'total' => 2],
    ]);

    getJson(departmentsUrl($site) . '?per_page=1')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 2);
});

it('creates a department in the site of the path, with the slug of its name', function () {
    $site = Site::factory()->create();
    $otherSite = Site::factory()->create();
    $response = postJson(departmentsUrl($site), ['name' => 'Human Resources', 'site_id' => $otherSite->id])->assertCreated();
    $id = $response->json('data.id');

    $response->assertJsonPath('data', [
        'id'      => $id,
        'site_id' => $site->id,
        'name'    => 'Human Resources',
        'slug'    => 'human-resources',
    ]);
    assertDatabaseHas('ORG_departments', ['id' => $id, 'tenant_id' => 'acme', 'site_id' => $site->id, 'slug' => 'human-resources']);
});

it('returns 422 and creates nothing without a name', function () {
    $site = Site::factory()->create();

    postJson(departmentsUrl($site), [])->assertUnprocessable()->assertJsonValidationErrors(['name', 'slug']);

    expect(Department::query()->count())->toBe(0);
});

it('returns 422 only when another department of the same site has the slug', function () {
    $site = Site::factory()->create();
    Department::factory()->for($site)->create(['slug' => 'accounting']);
    Department::factory()->create(['slug' => 'maintenance']);
    $finance = Department::factory()->for($site)->create(['slug' => 'finance']);

    postJson(departmentsUrl($site), ['name' => 'Accounting'])->assertUnprocessable()->assertJsonValidationErrors('slug');
    putJson(departmentsUrl($site) . '/' . $finance->id, ['slug' => 'accounting'])->assertUnprocessable()->assertJsonValidationErrors('slug');
    postJson(departmentsUrl($site), ['name' => 'Maintenance'])->assertCreated()->assertJsonPath('data.slug', 'maintenance');
});

it('returns 422 when another request takes the slug after the validation', function () {
    $site = Site::factory()->create();
    $finance = Department::factory()->for($site)->create(['slug' => 'finance']);
    $takeSlug = function (string $slug) use ($site): void {
        Department::factory()->for($site)->createQuietly(['slug' => $slug]);
    };
    Department::creating(fn () => $takeSlug('accounting'));
    Department::updating(fn () => $takeSlug('maintenance'));

    $error = ['slug' => 'The slug has already been taken.'];
    postJson(departmentsUrl($site), ['name' => 'Accounting'])->assertUnprocessable()->assertJsonValidationErrors($error);
    putJson(departmentsUrl($site) . '/' . $finance->id, ['slug' => 'maintenance'])->assertUnprocessable()->assertJsonValidationErrors($error);

    expect($site->departments()->pluck('slug')->sort()->values()->all())->toBe(['accounting', 'finance', 'maintenance']);
});

it('returns 404 when another request deletes the site while a department is created', function () {
    $site = Site::factory()->create();
    Department::creating(function () use ($site): void {
        $site->delete();
    });

    postJson(departmentsUrl($site), ['name' => 'Finance'])->assertNotFound()->assertJsonPath('message', 'Not Found');

    expect(Department::query()->count())->toBe(0);
});

it('returns 500 when the database fails to create a department for another reason', function () {
    $site = Site::factory()->create();
    Department::creating(function (): void {
        Schema::drop('ORG_departments');
    });

    postJson(departmentsUrl($site), ['name' => 'Finance'])->assertInternalServerError();
});

it('shows a department', function () {
    $site = Site::factory()->create();
    $department = Department::factory()->for($site)->create(['name' => 'Finance', 'slug' => 'finance']);

    getJson(departmentsUrl($site) . '/' . $department->id)->assertOk()->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => ['id' => $department->id, 'site_id' => $site->id, 'name' => 'Finance', 'slug' => 'finance'],
        'errors'  => null,
    ]);
});

it('updates only the fields of the request, and never the site', function () {
    $site = Site::factory()->create();
    $otherSite = Site::factory()->create();
    $department = Department::factory()->for($site)->create(['slug' => 'finance']);

    patchJson(departmentsUrl($site) . '/' . $department->id, ['name' => 'Treasury', 'site_id' => $otherSite->id])
        ->assertOk()
        ->assertJsonPath('data', ['id' => $department->id, 'site_id' => $site->id, 'name' => 'Treasury', 'slug' => 'finance']);

    assertDatabaseHas('ORG_departments', ['id' => $department->id, 'site_id' => $site->id, 'name' => 'Treasury', 'slug' => 'finance']);
    putJson(departmentsUrl($site) . '/' . $department->id, ['name' => 'Treasury', 'slug' => 'finance'])->assertOk();
});

it('deletes a department', function () {
    $site = Site::factory()->create();
    $department = Department::factory()->for($site)->create();

    deleteJson(departmentsUrl($site) . '/' . $department->id)->assertNoContent();

    assertModelMissing($department);
});

it('returns 409 and keeps the department when a role of the site names it', function () {
    $site = Site::factory()->create();
    $department = Department::factory()->for($site)->create();
    $role = SiteRole::factory()->for($department)->create();

    deleteJson(departmentsUrl($site) . '/' . $department->id)->assertConflict()->assertExactJson([
        'success' => false,
        'message' => 'The department is in use and cannot be deleted.',
        'data'    => null,
        'errors'  => null,
    ]);

    assertModelExists($department);
    assertModelExists($role);
});

it('returns 500 when the database fails to delete a department for another reason', function () {
    $site = Site::factory()->create();
    $department = Department::factory()->for($site)->create();
    Department::deleting(function (): void {
        Schema::drop('REG_site_roles');
        Schema::drop('ORG_departments');
    });

    deleteJson(departmentsUrl($site) . '/' . $department->id)->assertInternalServerError();
});

it('returns 404 for a department of another site, and leaves it as it is', function () {
    $site = Site::factory()->create();
    $otherSite = Site::factory()->create();
    $department = Department::factory()->for($otherSite)->create(['name' => 'Finance']);
    $url = departmentsUrl($site) . '/' . $department->id;

    getJson($url)->assertNotFound();
    putJson($url, ['name' => 'Treasury'])->assertNotFound();
    deleteJson($url)->assertNotFound();

    assertDatabaseHas('ORG_departments', ['id' => $department->id, 'name' => 'Finance']);
});

it('returns 404 for a department that does not exist', function (string $id) {
    $site = Site::factory()->create();

    getJson(departmentsUrl($site) . '/' . $id)->assertNotFound()->assertJsonPath('success', false);
})->with([
    'unknown'                 => '999',
    'text'                    => 'finance',
    'too long for the column' => '99999999999999999999',
]);

it('returns 404 for the departments of a site that does not exist', function () {
    getJson('/api/tenants/acme/org-units/sites/999/departments')->assertNotFound();
    postJson('/api/tenants/acme/org-units/sites/999/departments', ['name' => 'Finance'])->assertNotFound();
});
