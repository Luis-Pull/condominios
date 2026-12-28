<?php

use App\Auth\Models\User;
use App\Billing\Models\BudgetLine;
use App\Billing\Models\Expense;
use App\Billing\Models\ExpenseCategory;
use App\Billing\Models\Period;
use App\Billing\Models\StatementLine;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Person;
use App\Registry\Models\SiteRole;
use App\Registry\Models\UnitHolder;
use App\Tenancy\Models\Tenant;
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

const EXPENSE_CATEGORIES = '/api/tenants/acme/billing/expense-categories';

beforeEach(function () {
    // The records of a test are created in this tenant, and a request to it leaves it as the current one.
    $tenant = Tenant::factory()->create(['id' => 'acme']);
    tenancy()->initialize($tenant);
    TenantUser::actingAsManager($tenant);
});

/**
 * Send the next requests as a new user of the tenant, who has no role in it yet.
 */
function actingWithoutRole(): User
{
    return TenantUser::actingAs(Tenant::query()->findOrFail('acme'));
}

it('lists the expense categories by name, in pages', function () {
    $lifts = ExpenseCategory::factory()->create(['name' => 'Lifts']);
    $cleaning = ExpenseCategory::factory()->create(['name' => 'Cleaning', 'accounting_code' => '5.1', 'is_active' => false]);

    getJson(EXPENSE_CATEGORIES . '?per_page=1')->assertOk()->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => [['id' => $cleaning->id, 'name' => 'Cleaning', 'accounting_code' => '5.1', 'is_active' => false]],
        'errors'  => null,
        'meta'    => ['current_page' => 1, 'last_page' => 2, 'per_page' => 1, 'total' => 2],
    ]);
    getJson(EXPENSE_CATEGORIES . '?per_page=1&page=2')->assertOk()->assertJsonPath('data.0.id', $lifts->id);
});

it('returns 422 for a page that is not valid', function (string $query, string $field) {
    getJson(EXPENSE_CATEGORIES . '?' . $query)->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    ['per_page=101', 'per_page'],
    ['page=0', 'page'],
]);

it('creates an expense category of the tenant, active by default', function () {
    $response = postJson(EXPENSE_CATEGORIES, ['name' => 'Lifts', 'tenant_id' => 'globex'])->assertCreated();
    $id = $response->json('data.id');

    $response->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => ['id' => $id, 'name' => 'Lifts', 'accounting_code' => null, 'is_active' => true],
        'errors'  => null,
    ]);
    assertDatabaseHas('BIL_expense_categories', ['id' => $id, 'tenant_id' => 'acme', 'is_active' => true]);
});

it('creates an expense category with every field of the request', function () {
    $fields = ['name' => 'Lifts', 'accounting_code' => '5.1.03', 'is_active' => false];

    postJson(EXPENSE_CATEGORIES, $fields)->assertCreated();
    $id = ExpenseCategory::query()->sole()->id;

    getJson(EXPENSE_CATEGORIES . '/' . $id)->assertOk()->assertJsonPath('data', ['id' => $id, ...$fields]);
});

it('returns 422 and writes nothing when a field is not valid', function (array $fields, string $field) {
    $category = ExpenseCategory::factory()->create(['name' => 'Cleaning', 'accounting_code' => '5.1']);

    postJson(EXPENSE_CATEGORIES, [...['name' => 'Lifts'], ...$fields])->assertUnprocessable()->assertJsonValidationErrors($field);
    patchJson(EXPENSE_CATEGORIES . '/' . $category->id, $fields)->assertUnprocessable()->assertJsonValidationErrors($field);

    expect(ExpenseCategory::query()->sole()->only(['name', 'accounting_code', 'is_active']))
        ->toBe(['name' => 'Cleaning', 'accounting_code' => '5.1', 'is_active' => true]);
})->with([
    'empty name'                       => [['name' => ' '], 'name'],
    'name that is not text'            => [['name' => ['Lifts']], 'name'],
    'long name'                        => [['name' => str_repeat('a', 256)], 'name'],
    'name with a null byte'            => [['name' => "a\0b"], 'name'],
    'accounting code that is a number' => [['accounting_code' => 51], 'accounting_code'],
    'long accounting code'             => [['accounting_code' => str_repeat('1', 256)], 'accounting_code'],
    'accounting code with a null byte' => [['accounting_code' => "a\0b"], 'accounting_code'],
    'state that is not one'            => [['is_active' => 'maybe'], 'is_active'],
    'state that is null'               => [['is_active' => null], 'is_active'],
]);

it('requires a name to create an expense category', function () {
    postJson(EXPENSE_CATEGORIES, ['accounting_code' => '5.1'])->assertUnprocessable()->assertJsonValidationErrors('name');
});

it('returns 422 when another expense category has the name', function () {
    ExpenseCategory::factory()->create(['name' => 'Lifts']);
    $category = ExpenseCategory::factory()->create(['name' => 'Cleaning']);
    $error = ['name' => 'The name has already been taken.'];

    postJson(EXPENSE_CATEGORIES, ['name' => 'Lifts'])->assertUnprocessable()->assertJsonValidationErrors($error);
    patchJson(EXPENSE_CATEGORIES . '/' . $category->id, ['name' => 'Lifts'])->assertUnprocessable()->assertJsonValidationErrors($error);

    expect(ExpenseCategory::query()->orderBy('name')->pluck('name')->all())->toBe(['Cleaning', 'Lifts']);
});

it('returns 422 when another request takes the name after the validation', function () {
    $category = ExpenseCategory::factory()->create();
    ExpenseCategory::creating(function (): void {
        ExpenseCategory::factory()->createQuietly(['name' => 'Lifts']);
    });
    ExpenseCategory::updating(function (): void {
        ExpenseCategory::factory()->createQuietly(['name' => 'Cleaning']);
    });

    $error = ['name' => 'The name has already been taken.'];
    postJson(EXPENSE_CATEGORIES, ['name' => 'Lifts'])->assertUnprocessable()->assertJsonValidationErrors($error);
    putJson(EXPENSE_CATEGORIES . '/' . $category->id, ['name' => 'Cleaning'])->assertUnprocessable()->assertJsonValidationErrors($error);
});

it('updates only the fields of the request', function () {
    $category = ExpenseCategory::factory()->create(['name' => 'Lifts', 'accounting_code' => '5.1']);
    $url = EXPENSE_CATEGORIES . '/' . $category->id;

    patchJson($url, ['is_active' => false])->assertOk()->assertJsonPath('data', [
        'id' => $category->id, 'name' => 'Lifts', 'accounting_code' => '5.1', 'is_active' => false,
    ]);
    // Its own name is not taken.
    putJson($url, ['name' => 'Lifts', 'accounting_code' => null])->assertOk()->assertJsonPath('data', [
        'id' => $category->id, 'name' => 'Lifts', 'accounting_code' => null, 'is_active' => false,
    ]);

    assertDatabaseHas('BIL_expense_categories', [
        'id' => $category->id, 'name' => 'Lifts', 'accounting_code' => null, 'is_active' => false,
    ]);
});

it('deletes an expense category that is not in use, and its name is free again', function () {
    $category = ExpenseCategory::factory()->create(['name' => 'Lifts']);
    $url = EXPENSE_CATEGORIES . '/' . $category->id;

    deleteJson($url)->assertNoContent();

    assertModelMissing($category);
    getJson($url)->assertNotFound();
    deleteJson($url)->assertNotFound();
    postJson(EXPENSE_CATEGORIES, ['name' => 'Lifts'])->assertCreated();
});

it('returns 409 and keeps an expense category in use, which can be deactivated', function (Closure $use) {
    $category = ExpenseCategory::factory()->create();
    $use($category);
    $url = EXPENSE_CATEGORIES . '/' . $category->id;

    deleteJson($url)->assertConflict()->assertExactJson([
        'success' => false,
        'message' => 'The expense category is in use and cannot be deleted. Deactivate it instead.',
        'data'    => null,
        'errors'  => null,
    ]);
    assertModelExists($category);

    patchJson($url, ['is_active' => false])->assertOk()->assertJsonPath('data.is_active', false);
})->with([
    'by an expense'          => fn (ExpenseCategory $category) => Expense::factory()->for($category)->create(),
    'by a void expense'      => fn (ExpenseCategory $category) => Expense::factory()->for($category)->create(['status' => Expense::STATUS_VOID]),
    'by a budget'            => fn (ExpenseCategory $category) => BudgetLine::factory()->for($category)->create(),
    'by a line of statement' => fn (ExpenseCategory $category) => StatementLine::factory()->for($category)->create(),
]);

it('returns 404 for an expense category that does not exist', function (string $id) {
    getJson(EXPENSE_CATEGORIES . '/' . $id)->assertNotFound()->assertJsonPath('success', false);
    putJson(EXPENSE_CATEGORIES . '/' . $id, ['name' => 'Lifts'])->assertNotFound();
    patchJson(EXPENSE_CATEGORIES . '/' . $id, ['name' => 'Lifts'])->assertNotFound();
    deleteJson(EXPENSE_CATEGORIES . '/' . $id)->assertNotFound();
})->with([
    'unknown'                 => '999',
    'text'                    => 'lifts',
    'too long for the column' => '99999999999999999999',
]);

it('allows each role what it may do with the expense categories', function (?string $role, bool $reads, bool $creates) {
    $category = ExpenseCategory::factory()->create(['name' => 'Lifts']);
    $url = EXPENSE_CATEGORIES . '/' . $category->id;
    $user = actingWithoutRole();

    match ($role) {
        null     => null,
        'holder' => UnitHolder::factory()->for(Person::factory()->for($user))->create(),
        default  => SiteRole::factory()->for($user)->create(['role' => $role]),
    };

    getJson(EXPENSE_CATEGORIES)->assertStatus($reads ? 200 : 403);
    getJson($url)->assertStatus($reads ? 200 : 403);
    postJson(EXPENSE_CATEGORIES, ['name' => 'Cleaning'])->assertStatus($creates ? 201 : 403);
    // Only the manager of the tenant, who sends the requests of the other tests, changes the ones that exist.
    putJson($url, ['name' => 'Gardens'])->assertForbidden();
    patchJson($url, ['is_active' => false])->assertForbidden();
    deleteJson($url)->assertForbidden();

    expect($category->refresh()->only(['name', 'is_active']))->toBe(['name' => 'Lifts', 'is_active' => true])
        ->and(ExpenseCategory::query()->where('name', 'Cleaning')->exists())->toBe($creates);
})->with([
    'administrator' => [SiteRole::ROLE_ADMINISTRATOR, true, true],
    'accountant'    => [SiteRole::ROLE_ACCOUNTANT, true, true],
    'treasurer'     => [SiteRole::ROLE_TREASURER, true, false],
    'committee'     => [SiteRole::ROLE_COMMITTEE, true, false],
    'caretaker'     => [SiteRole::ROLE_CARETAKER, true, false],
    'staff'         => [SiteRole::ROLE_STAFF, false, false],
    'holder'        => ['holder', false, false],
    'nobody'        => [null, false, false],
]);

it('lets a role limited to one internal area only read the expense categories', function (string $role) {
    $category = ExpenseCategory::factory()->create();
    $url = EXPENSE_CATEGORIES . '/' . $category->id;
    SiteRole::factory()->for(actingWithoutRole())->for(Department::factory())->create(['role' => $role]);

    getJson(EXPENSE_CATEGORIES)->assertOk()->assertJsonPath('data.*.id', [$category->id]);
    getJson($url)->assertOk();
    postJson(EXPENSE_CATEGORIES, ['name' => 'Cleaning'])->assertForbidden();
    patchJson($url, ['name' => 'Cleaning'])->assertForbidden();
    deleteJson($url)->assertForbidden();

    expect(ExpenseCategory::query()->count())->toBe(1);
})->with([SiteRole::ROLE_ADMINISTRATOR, SiteRole::ROLE_ACCOUNTANT]);

it('shares the expense categories between the condominiums of the tenant, whose expenses can be compared', function () {
    [$olivos, $aromos] = Site::factory()->count(2)->create();
    SiteRole::factory()->for($olivos)->for(actingWithoutRole())->create(['role' => SiteRole::ROLE_ACCOUNTANT]);
    postJson(EXPENSE_CATEGORIES, ['name' => 'Lifts'])->assertCreated();
    $category = ExpenseCategory::query()->sole();

    SiteRole::factory()->for($aromos)->for(actingWithoutRole())->create(['role' => SiteRole::ROLE_ACCOUNTANT]);
    getJson(EXPENSE_CATEGORIES)->assertOk()->assertJsonPath('data.*.id', [$category->id]);

    foreach ([[$olivos, '100.00'], [$aromos, '250.00']] as [$site, $amount]) {
        Expense::factory()->for($category)->for(Period::factory()->for($site))->create(['amount' => $amount]);
    }

    expect($category->expenses()->orderBy('id')->pluck('amount', 'site_id')->all())
        ->toBe([$olivos->id => '100.00', $aromos->id => '250.00']);
});

it('keeps the expense categories of each tenant apart', function () {
    $category = ExpenseCategory::factory()->create(['name' => 'Lifts']);
    TenantUser::actingAsManager(Tenant::factory()->create(['id' => 'globex']));
    $categories = '/api/tenants/globex/billing/expense-categories';

    getJson($categories)->assertOk()->assertJsonPath('data', []);
    getJson($categories . '/' . $category->id)->assertNotFound();
    patchJson($categories . '/' . $category->id, ['name' => 'Cleaning'])->assertNotFound();
    deleteJson($categories . '/' . $category->id)->assertNotFound();
    // The name of a category of one tenant is free in the other.
    postJson($categories, ['name' => 'Lifts'])->assertCreated();
});

it('documents every route, with the 403 of the ones that require a role', function () {
    config([
        'l5-swagger.defaults.generate_always' => true,
        'l5-swagger.defaults.paths.docs'      => storage_path('framework/testing/api-docs'),
    ]);

    $documentation = getJson('/api/docs')->assertOk();
    $categories = 'paths./api/tenants/{tenant}/billing/expense-categories';

    foreach (["{$categories}.get", "{$categories}.post"] as $operation) {
        $documentation->assertJsonPath("{$operation}.responses.403.\$ref", '#/components/responses/Forbidden');
    }

    foreach (['get', 'put', 'patch', 'delete'] as $method) {
        $documentation->assertJsonPath(
            "{$categories}/{expense_category}.{$method}.responses.403.\$ref",
            '#/components/responses/Forbidden',
        );
    }
});
