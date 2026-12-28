<?php

use App\Auth\Models\User;
use App\Billing\Models\Expense;
use App\Billing\Models\Supplier;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Person;
use App\Registry\Models\SiteRole;
use App\Registry\Models\TenantRole;
use App\Registry\Models\UnitHolder;
use App\Tenancy\Models\Tenant;
use Illuminate\Routing\Route as RegisteredRoute;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\InteractsWithTenants;
use Tests\Concerns\UsesPassportKeys;
use Tests\Support\TenantUser;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertNotSoftDeleted;
use function Pest\Laravel\assertSoftDeleted;
use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\patchJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

uses(InteractsWithTenants::class, UsesPassportKeys::class);

const SUPPLIERS = '/api/tenants/acme/billing/suppliers';

beforeEach(function () {
    // The records of a test are created in this tenant, and a request to it leaves it as the current one.
    tenancy()->initialize(Tenant::factory()->create(['id' => 'acme']));
    actingWithRole('manager');
});

/**
 * Send the next requests as a new user of the tenant: its manager, the holder of a unit, someone with a role in one
 * of its condominiums, or, without a role, someone with nothing to do with them.
 */
function actingWithRole(?string $role): User
{
    $user = TenantUser::actingAs(Tenant::query()->findOrFail('acme'));

    match ($role) {
        null      => null,
        'manager' => TenantRole::factory()->for($user)->create(),
        'holder'  => UnitHolder::factory()->for(Person::factory()->for($user))->create(),
        default   => SiteRole::factory()->for($user)->create(['role' => $role]),
    };

    return $user;
}

it('lists the suppliers by name, in pages', function () {
    $beta = Supplier::factory()->create(['name' => 'Beta']);
    $alfa = Supplier::factory()->create([
        'name' => 'Alfa', 'tax_id' => '30-1', 'email' => 'alfa@example.com', 'phone' => '555', 'is_active' => false,
    ]);
    Supplier::factory()->create(['name' => 'Deleted'])->delete();

    getJson(SUPPLIERS . '?per_page=1')->assertOk()->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => [[
            'id' => $alfa->id, 'name' => 'Alfa', 'tax_id' => '30-1', 'email' => 'alfa@example.com', 'phone' => '555', 'is_active' => false,
        ]],
        'errors' => null,
        'meta'   => ['current_page' => 1, 'last_page' => 2, 'per_page' => 1, 'total' => 2],
    ]);
    getJson(SUPPLIERS . '?per_page=1&page=2')->assertOk()->assertJsonPath('data.0.id', $beta->id);
});

it('filters the suppliers', function (string $query, array $names) {
    Supplier::factory()->create(['name' => 'Ascensores del Sur', 'tax_id' => '30-111-AB']);
    Supplier::factory()->create(['name' => 'Limpieza 100% Sur', 'tax_id' => null]);
    Supplier::factory()->create(['name' => 'Pinturas', 'tax_id' => '30-222_3', 'is_active' => false]);

    expect(getJson(SUPPLIERS . $query)->assertOk()->json('data.*.name'))->toBe($names);
})->with([
    'active'                    => ['?is_active=true', ['Ascensores del Sur', 'Limpieza 100% Sur']],
    'active, as a number'       => ['?is_active=1', ['Ascensores del Sur', 'Limpieza 100% Sur']],
    'not active'                => ['?is_active=false', ['Pinturas']],
    'not active, as a number'   => ['?is_active=0', ['Pinturas']],
    'part of the name'          => ['?q=SUR', ['Ascensores del Sur', 'Limpieza 100% Sur']],
    'part of the tax id'        => ['?q=111-ab', ['Ascensores del Sur']],
    'a percent sign'            => ['?q=%25', ['Limpieza 100% Sur']],
    'an underscore'             => ['?q=_', ['Pinturas']],
    'the character that quotes' => ['?q=!', []],
    'both filters'              => ['?q=30-&is_active=true', ['Ascensores del Sur']],
    'empty filters'             => ['?q=&is_active=', ['Ascensores del Sur', 'Limpieza 100% Sur', 'Pinturas']],
]);

it('returns 422 for a filter or a page that is not valid', function (string $query, string $field) {
    getJson(SUPPLIERS . '?' . $query)->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    ['is_active=yes', 'is_active'],
    ['is_active[]=1', 'is_active'],
    ['q[]=sur', 'q'],
    ['q=' . str_repeat('a', 256), 'q'],
    ['q=a%00b', 'q'],
    ['q=%FF', 'q'],
    ['per_page=101', 'per_page'],
    ['page=0', 'page'],
]);

it('creates a supplier of the tenant, active by default', function () {
    $response = postJson(SUPPLIERS, ['name' => 'Ascensores del Sur', 'tenant_id' => 'globex'])->assertCreated();

    $response->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => [
            'id'    => $response->json('data.id'), 'name' => 'Ascensores del Sur', 'tax_id' => null,
            'email' => null, 'phone' => null, 'is_active' => true,
        ],
        'errors' => null,
    ]);
    assertDatabaseHas('BIL_suppliers', ['id' => $response->json('data.id'), 'tenant_id' => 'acme', 'is_active' => true]);
});

it('creates a supplier with every field of the request', function () {
    $supplier = ['name' => 'Sur', 'tax_id' => '30-1', 'email' => 'sur@example.com', 'phone' => '555', 'is_active' => false];

    postJson(SUPPLIERS, $supplier)->assertCreated();
    $id = Supplier::query()->sole()->id;

    getJson(SUPPLIERS . '/' . $id)->assertOk()->assertJsonPath('data', ['id' => $id, ...$supplier]);
});

it('returns 422 and creates nothing when a field is not valid', function (array $fields, string $field) {
    postJson(SUPPLIERS, [...['name' => 'Sur'], ...$fields])->assertUnprocessable()->assertJsonValidationErrors($field);

    expect(Supplier::query()->count())->toBe(0);
})->with([
    'empty name'              => [['name' => ' '], 'name'],
    'name that is not text'   => [['name' => ['Sur']], 'name'],
    'long name'               => [['name' => str_repeat('a', 256)], 'name'],
    'name with a null byte'   => [['name' => "a\0b"], 'name'],
    'tax id that is a number' => [['tax_id' => 30], 'tax_id'],
    'long tax id'             => [['tax_id' => str_repeat('1', 256)], 'tax_id'],
    'tax id with a null byte' => [['tax_id' => "a\0b"], 'tax_id'],
    'email that is not one'   => [['email' => 'sur'], 'email'],
    'long phone'              => [['phone' => str_repeat('1', 256)], 'phone'],
    'state that is not one'   => [['is_active' => 'maybe'], 'is_active'],
    'state that is null'      => [['is_active' => null], 'is_active'],
]);

it('returns 422 when another supplier has the tax id, also a deleted one', function (bool $deleted) {
    $taken = Supplier::factory()->create(['tax_id' => '30-1']);
    $supplier = Supplier::factory()->create(['tax_id' => '30-2']);

    if ($deleted) {
        $taken->delete();
    }

    postJson(SUPPLIERS, ['name' => 'Sur', 'tax_id' => '30-1'])->assertUnprocessable()->assertJsonValidationErrors('tax_id');
    patchJson(SUPPLIERS . '/' . $supplier->id, ['tax_id' => '30-1'])->assertUnprocessable()->assertJsonValidationErrors('tax_id');

    expect(Supplier::query()->where('tax_id', '30-1')->count())->toBe($deleted ? 0 : 1)
        ->and($supplier->refresh()->tax_id)->toBe('30-2');
})->with(['in the catalog' => false, 'deleted' => true]);

it('returns 422 when another request takes the tax id after the validation', function () {
    $supplier = Supplier::factory()->create();
    Supplier::creating(function (): void {
        Supplier::factory()->createQuietly(['tax_id' => '30-1']);
    });
    Supplier::updating(function (): void {
        Supplier::factory()->createQuietly(['tax_id' => '30-2']);
    });

    $error = ['tax_id' => 'The tax id has already been taken.'];
    postJson(SUPPLIERS, ['name' => 'Sur', 'tax_id' => '30-1'])->assertUnprocessable()->assertJsonValidationErrors($error);
    putJson(SUPPLIERS . '/' . $supplier->id, ['tax_id' => '30-2'])->assertUnprocessable()->assertJsonValidationErrors($error);
});

it('accepts several suppliers without a tax id', function () {
    postJson(SUPPLIERS, ['name' => 'Sur'])->assertCreated();
    postJson(SUPPLIERS, ['name' => 'Norte', 'tax_id' => ''])->assertCreated()->assertJsonPath('data.tax_id', null);
});

it('updates only the fields of the request', function () {
    $supplier = Supplier::factory()->create(['name' => 'Sur', 'tax_id' => '30-1', 'email' => 'sur@example.com', 'phone' => '555']);
    $url = SUPPLIERS . '/' . $supplier->id;

    patchJson($url, ['is_active' => false])->assertOk()->assertJsonPath('data', [
        'id' => $supplier->id, 'name' => 'Sur', 'tax_id' => '30-1', 'email' => 'sur@example.com', 'phone' => '555', 'is_active' => false,
    ]);
    putJson($url, ['name' => 'Sur SA', 'tax_id' => '30-1', 'phone' => null])->assertOk();
    putJson($url, ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors('name');

    assertDatabaseHas('BIL_suppliers', [
        'id'    => $supplier->id, 'name' => 'Sur SA', 'tax_id' => '30-1',
        'email' => 'sur@example.com', 'phone' => null, 'is_active' => false,
    ]);
});

it('deletes a supplier without expenses, and keeps its row', function () {
    $supplier = Supplier::factory()->create();

    deleteJson(SUPPLIERS . '/' . $supplier->id)->assertNoContent();

    assertSoftDeleted($supplier);
    getJson(SUPPLIERS . '/' . $supplier->id)->assertNotFound();
    deleteJson(SUPPLIERS . '/' . $supplier->id)->assertNotFound();
});

it('returns 409 and keeps a supplier with expenses, which can be deactivated', function (string $status) {
    $supplier = Supplier::factory()->create();
    Expense::factory()->for($supplier)->create(['status' => $status]);

    deleteJson(SUPPLIERS . '/' . $supplier->id)->assertConflict()->assertExactJson([
        'success' => false,
        'message' => 'The supplier has expenses and cannot be deleted. Deactivate it instead.',
        'data'    => null,
        'errors'  => null,
    ]);
    assertNotSoftDeleted($supplier);

    patchJson(SUPPLIERS . '/' . $supplier->id, ['is_active' => false])->assertOk()->assertJsonPath('data.is_active', false);
})->with([Expense::STATUS_DRAFT, Expense::STATUS_APPROVED, Expense::STATUS_VOID]);

it('returns 404 for a supplier that does not exist', function (string $id) {
    getJson(SUPPLIERS . '/' . $id)->assertNotFound()->assertJsonPath('success', false);
    putJson(SUPPLIERS . '/' . $id, ['name' => 'Sur'])->assertNotFound();
    deleteJson(SUPPLIERS . '/' . $id)->assertNotFound();
})->with([
    'unknown'                 => '999',
    'text'                    => 'sur',
    'too long for the column' => '99999999999999999999',
]);

it('allows each role what it may do with the catalog', function (?string $role, bool $reads, bool $creates, bool $manages) {
    $supplier = Supplier::factory()->create(['name' => 'Sur']);
    $url = SUPPLIERS . '/' . $supplier->id;
    actingWithRole($role);

    getJson(SUPPLIERS)->assertStatus($reads ? 200 : 403);
    getJson($url)->assertStatus($reads ? 200 : 403);
    postJson(SUPPLIERS, ['name' => 'Norte'])->assertStatus($creates ? 201 : 403);
    putJson($url, ['name' => 'Este'])->assertStatus($manages ? 200 : 403);
    patchJson($url, ['is_active' => false])->assertStatus($manages ? 200 : 403);

    expect($supplier->refresh()->only(['name', 'is_active']))
        ->toBe($manages ? ['name' => 'Este', 'is_active' => false] : ['name' => 'Sur', 'is_active' => true]);

    deleteJson($url)->assertStatus($manages ? 204 : 403);

    expect($supplier->refresh()->trashed())->toBe($manages)
        ->and(Supplier::query()->where('name', 'Norte')->exists())->toBe($creates);
})->with([
    'manager'       => ['manager', true, true, true],
    'administrator' => [SiteRole::ROLE_ADMINISTRATOR, true, true, false],
    'accountant'    => [SiteRole::ROLE_ACCOUNTANT, true, true, false],
    'treasurer'     => [SiteRole::ROLE_TREASURER, true, false, false],
    'committee'     => [SiteRole::ROLE_COMMITTEE, true, false, false],
    'caretaker'     => [SiteRole::ROLE_CARETAKER, true, false, false],
    'staff'         => [SiteRole::ROLE_STAFF, false, false, false],
    'holder'        => ['holder', false, false, false],
    'nobody'        => [null, false, false, false],
]);

it('lets a role limited to one internal area read the catalog, and create nothing', function (string $role) {
    $supplier = Supplier::factory()->create();
    SiteRole::factory()->for(actingWithRole(null))->for(Department::factory())->create(['role' => $role]);

    getJson(SUPPLIERS)->assertOk()->assertJsonPath('data.*.id', [$supplier->id]);
    getJson(SUPPLIERS . '/' . $supplier->id)->assertOk();
    postJson(SUPPLIERS, ['name' => 'Norte'])->assertForbidden();

    expect(Supplier::query()->count())->toBe(1);
})->with([SiteRole::ROLE_ADMINISTRATOR, SiteRole::ROLE_ACCOUNTANT]);

it('shares one catalog between the condominiums of the tenant', function () {
    [$olivos, $aromos] = Site::factory()->count(2)->create();
    SiteRole::factory()->for($olivos)->for(actingWithRole(null))->create(['role' => SiteRole::ROLE_ACCOUNTANT]);
    $id = postJson(SUPPLIERS, ['name' => 'Ascensores del Sur'])->assertCreated()->json('data.id');

    SiteRole::factory()->for($aromos)->for(actingWithRole(null))->create(['role' => SiteRole::ROLE_TREASURER]);
    getJson(SUPPLIERS)->assertOk()->assertJsonPath('data.*.id', [$id]);
});

it('keeps the suppliers of each tenant apart', function () {
    $supplier = Supplier::factory()->create(['tax_id' => '30-1']);
    $globex = Tenant::factory()->create(['id' => 'globex']);
    $manager = TenantUser::actingAs($globex);
    $globex->run(fn () => TenantRole::factory()->create(['user_id' => $manager->id]));
    $suppliers = '/api/tenants/globex/billing/suppliers';

    getJson($suppliers)->assertOk()->assertJsonPath('data', []);
    getJson($suppliers . '/' . $supplier->id)->assertNotFound();
    // The tax id of a supplier of one tenant is free in the other.
    postJson($suppliers, ['name' => 'Sur', 'tax_id' => '30-1'])->assertCreated();
});

it('asks for a permission in every route of the module', function () {
    $routes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RegisteredRoute $route): bool => str_starts_with($route->uri(), 'api/tenants/{tenant}/billing/'));

    $open = $routes
        ->reject(fn (RegisteredRoute $route): bool => collect($route->gatherMiddleware())
            ->contains(fn (mixed $middleware): bool => is_string($middleware) && str_starts_with($middleware, 'can:')))
        ->map(fn (RegisteredRoute $route): string => implode('|', $route->methods()) . ' ' . $route->uri())
        ->values()
        ->all();

    expect($routes)->not->toBeEmpty()
        ->and($open)->toBe([]);
});

it('documents the 403 of the routes, which require a role', function () {
    config([
        'l5-swagger.defaults.generate_always' => true,
        'l5-swagger.defaults.paths.docs'      => storage_path('framework/testing/api-docs'),
    ]);

    $documentation = getJson('/api/docs')->assertOk();

    $responses = collect($documentation->collect('paths'))
        ->filter(fn (mixed $operations, string $path): bool => str_contains($path, '/billing/suppliers'))
        ->flatMap(fn (mixed $operations, string $path): array => array_map(fn (string $method): string => "{$path}.{$method}", array_keys((array) $operations)))
        ->map(fn (string $endpoint): mixed => $documentation->json("paths.{$endpoint}.responses.403.\$ref"))
        ->values()
        ->all();

    expect($responses)->toBe(array_fill(0, 6, '#/components/responses/Forbidden'));
});
