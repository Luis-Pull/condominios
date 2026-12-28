<?php

use App\Billing\Models\Statement;
use App\Collections\Models\Payment;
use App\Documents\Models\Document;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Condominium;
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

const SITES = '/api/tenants/acme/org-units/sites';

beforeEach(function () {
    // The records of a test are created in this tenant, and a request to it leaves it as the current one.
    tenancy()->initialize($tenant = Tenant::factory()->create(['id' => 'acme']));
    TenantUser::actingAsManager($tenant);
});

it('lists the sites by name, in pages', function () {
    $beta = Site::factory()->create(['name' => 'Beta', 'slug' => 'beta']);
    $alfa = Site::factory()->create(['name' => 'Alfa', 'slug' => 'alfa']);

    getJson(SITES)->assertOk()->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => [
            ['id' => $alfa->id, 'name' => 'Alfa', 'slug' => 'alfa'],
            ['id' => $beta->id, 'name' => 'Beta', 'slug' => 'beta'],
        ],
        'errors' => null,
        'meta'   => ['current_page' => 1, 'last_page' => 1, 'per_page' => 15, 'total' => 2],
    ]);

    getJson(SITES . '?per_page=1&page=2')
        ->assertOk()
        ->assertJsonPath('data', [['id' => $beta->id, 'name' => 'Beta', 'slug' => 'beta']])
        ->assertJsonPath('meta', ['current_page' => 2, 'last_page' => 2, 'per_page' => 1, 'total' => 2]);
});

it('returns 422 for a page or a size of page out of range', function (string $field, string $value) {
    getJson(SITES . "?{$field}={$value}")->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    ['per_page', '0'],
    ['per_page', '101'],
    ['per_page', 'all'],
    ['page', '0'],
    ['page', '9223372036854775807'],
]);

it('creates a site of the tenant, with the slug of its name', function () {
    $response = postJson(SITES, ['name' => 'Los Ñandúes 2', 'tenant_id' => 'globex'])->assertCreated();

    $response->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => ['id' => $response->json('data.id'), 'name' => 'Los Ñandúes 2', 'slug' => 'los-nandues-2'],
        'errors'  => null,
    ]);
    assertDatabaseHas('ORG_sites', ['id' => $response->json('data.id'), 'tenant_id' => 'acme', 'slug' => 'los-nandues-2']);
});

it('creates a site with the slug of the request', function () {
    postJson(SITES, ['name' => 'Los Olivos', 'slug' => 'olivos'])->assertCreated()->assertJsonPath('data.slug', 'olivos');
});

it('returns 422 and creates nothing when a field is not valid', function (array $site, string $field) {
    postJson(SITES, $site)->assertUnprocessable()->assertJsonValidationErrors($field);

    expect(Site::query()->count())->toBe(0);
})->with([
    'no name'               => [[], 'name'],
    'name that is not text' => [['name' => ['Los Olivos']], 'name'],
    'long name'             => [['name' => str_repeat('a', 256)], 'name'],
    'name without a slug'   => [['name' => '¿?'], 'slug'],
    'uppercase in the slug' => [['name' => 'Los Olivos', 'slug' => 'Olivos'], 'slug'],
    'space in the slug'     => [['name' => 'Los Olivos', 'slug' => 'los olivos'], 'slug'],
    'long slug'             => [['name' => 'Los Olivos', 'slug' => str_repeat('a', 256)], 'slug'],
]);

it('returns 422 when another site of the tenant has the slug', function () {
    Site::factory()->create(['slug' => 'pinos']);
    $olivos = Site::factory()->create(['slug' => 'olivos']);

    postJson(SITES, ['name' => 'Pinos'])->assertUnprocessable()->assertJsonValidationErrors('slug');
    putJson(SITES . '/' . $olivos->id, ['slug' => 'pinos'])->assertUnprocessable()->assertJsonValidationErrors('slug');

    expect(Site::query()->pluck('slug')->sort()->values()->all())->toBe(['olivos', 'pinos']);
});

it('returns 422 when another request takes the slug after the validation', function () {
    $olivos = Site::factory()->create(['name' => 'Los Olivos', 'slug' => 'olivos']);
    $takeSlug = function (string $slug): void {
        Site::factory()->createQuietly(['slug' => $slug]);
    };
    Site::creating(fn () => $takeSlug('pinos'));
    Site::updating(fn () => $takeSlug('cedros'));

    $error = ['slug' => 'The slug has already been taken.'];
    postJson(SITES, ['name' => 'Pinos'])->assertUnprocessable()->assertJsonValidationErrors($error);
    putJson(SITES . '/' . $olivos->id, ['slug' => 'cedros'])->assertUnprocessable()->assertJsonValidationErrors($error);

    expect(Site::query()->pluck('slug')->sort()->values()->all())->toBe(['cedros', 'olivos', 'pinos']);
});

it('shows a site', function () {
    $site = Site::factory()->create(['name' => 'Los Olivos', 'slug' => 'olivos']);

    getJson(SITES . '/' . $site->id)->assertOk()->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => ['id' => $site->id, 'name' => 'Los Olivos', 'slug' => 'olivos'],
        'errors'  => null,
    ]);
});

it('updates only the fields of the request', function () {
    $site = Site::factory()->create(['name' => 'Los Olivos', 'slug' => 'olivos']);

    patchJson(SITES . '/' . $site->id, ['name' => 'Los Pinos'])
        ->assertOk()
        ->assertJsonPath('data', ['id' => $site->id, 'name' => 'Los Pinos', 'slug' => 'olivos']);
    assertDatabaseHas('ORG_sites', ['id' => $site->id, 'name' => 'Los Pinos', 'slug' => 'olivos']);

    putJson(SITES . '/' . $site->id, ['name' => 'Los Pinos', 'slug' => 'olivos'])->assertOk();
    putJson(SITES . '/' . $site->id, ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors('name');
});

it('deletes a site that is not in use', function () {
    $site = Site::factory()->create();

    deleteJson(SITES . '/' . $site->id)->assertNoContent();

    assertModelMissing($site);
});

it('returns 409 and keeps the site when it has departments', function () {
    $department = Department::factory()->create();

    deleteJson(SITES . '/' . $department->site_id)->assertConflict()->assertExactJson([
        'success' => false,
        'message' => 'The site is in use and cannot be deleted.',
        'data'    => null,
        'errors'  => null,
    ]);

    assertModelExists($department);
    expect(Site::query()->whereKey($department->site_id)->exists())->toBeTrue();
});

it('returns 409 and keeps the site when it has a condominium in the registry', function () {
    $condominium = Condominium::factory()->create();

    deleteJson(SITES . '/' . $condominium->site_id)
        ->assertConflict()
        ->assertJsonPath('message', 'The site is in use and cannot be deleted.');

    assertModelExists($condominium);
    expect(Site::query()->whereKey($condominium->site_id)->exists())->toBeTrue();
});

it('returns 409 and keeps the site when it has records of the finances or documents', function (Statement|Payment|Document $record) {
    deleteJson(SITES . '/' . $record->site_id)
        ->assertConflict()
        ->assertJsonPath('message', 'The site is in use and cannot be deleted.');

    assertModelExists($record);
    expect(Site::query()->whereKey($record->site_id)->exists())->toBeTrue();
})->with([
    'billing'     => fn (): Statement => Statement::factory()->create(),
    'collections' => fn (): Payment => Payment::factory()->create(),
    'documents'   => fn (): Document => Document::factory()->create(),
]);

it('returns 409 when another request adds a department while the site is deleted', function () {
    $site = Site::factory()->create();
    Site::deleting(function (Site $site): void {
        Department::factory()->for($site)->create();
    });

    deleteJson(SITES . '/' . $site->id)
        ->assertConflict()
        ->assertJsonPath('message', 'The site is in use and cannot be deleted.');

    assertModelExists($site);
});

it('returns 500 when the database fails to delete a site for another reason', function () {
    $site = Site::factory()->create();
    Site::deleting(function (): void {
        Schema::drop('ORG_departments');
        Schema::drop('ORG_sites');
    });

    deleteJson(SITES . '/' . $site->id)->assertInternalServerError();
});

it('returns 404 for a site that does not exist', function (string $id) {
    getJson(SITES . '/' . $id)->assertNotFound()->assertJsonPath('success', false);
    putJson(SITES . '/' . $id, ['name' => 'Los Olivos'])->assertNotFound();
    deleteJson(SITES . '/' . $id)->assertNotFound();
})->with([
    'unknown'                 => '999',
    'text'                    => 'olivos',
    'too long for the column' => '99999999999999999999',
]);

it('returns 404 for the sites of a tenant that does not exist', function () {
    getJson('/api/tenants/nobody/org-units/sites')->assertNotFound()->assertJsonPath('message', 'Tenant not found.');
});
