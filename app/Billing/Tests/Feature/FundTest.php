<?php

use App\Auth\Models\User;
use App\Billing\Models\Expense;
use App\Billing\Models\Fund;
use App\Billing\Models\FundMovement;
use App\Billing\Models\Period;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Person;
use App\Registry\Models\SiteRole;
use App\Registry\Models\TenantRole;
use App\Registry\Models\Unit;
use App\Registry\Models\UnitHolder;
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
    TenantUser::actingAs($tenant);
});

function fundsUrl(Site $site, ?Fund $fund = null): string
{
    return "/api/tenants/acme/billing/sites/{$site->id}/funds" . ($fund === null ? '' : "/{$fund->id}");
}

/**
 * The user that sends the requests of the test.
 */
function fundsUser(): User
{
    return User::query()->findOrFail(auth()->id());
}

/**
 * A condominium whose accountant is the user of the requests.
 */
function accountedSite(): Site
{
    $site = Site::factory()->create();
    SiteRole::factory()->for($site)->for(fundsUser())->create(['role' => SiteRole::ROLE_ACCOUNTANT]);

    return $site;
}

function reserveFund(Site $site, string $name = 'Reserva'): Fund
{
    return Fund::factory()->for($site)->create(['name' => $name, 'type' => Fund::TYPE_RESERVE]);
}

function operatingFund(Site $site): Fund
{
    return Fund::factory()->for($site)->create(['name' => 'Operativo', 'type' => Fund::TYPE_OPERATING]);
}

/**
 * An opening of 500, a collection of 300 and a payment of 200 to a supplier.
 */
function moveFund(Fund $fund): Period
{
    $period = Period::factory()->create(['site_id' => $fund->site_id]);

    foreach ([
        [2, FundMovement::TYPE_COLLECTION, '300.00', '2026-01-10', null],
        [1, FundMovement::TYPE_OPENING, '500.00', '2026-01-01', 'Saldo inicial'],
        [3, FundMovement::TYPE_EXPENSE_PAYMENT, '-200.00', '2026-01-15', null],
    ] as [$number, $type, $amount, $day, $description]) {
        FundMovement::factory()->for($fund)->for($period)->create([
            'movement_no' => $number, 'type' => $type, 'amount' => $amount, 'occurred_on' => $day, 'description' => $description,
        ]);
    }

    return $period;
}

/**
 * @return Closure(User, Site): SiteRole
 */
function fundRoleLink(string $role): Closure
{
    return fn (User $user, Site $site): SiteRole => SiteRole::factory()->for($site)->for($user)->create(['role' => $role]);
}

/**
 * @return Closure(User, Site): SiteRole
 */
function fundAreaRoleLink(string $role): Closure
{
    return fn (User $user, Site $site): SiteRole => SiteRole::factory()
        ->for(Department::factory()->for($site))
        ->for($user)
        ->create(['role' => $role]);
}

it('lists the funds of the condominium by name with the balance of each one, in pages', function () {
    $site = accountedSite();
    $reserve = Fund::factory()->for($site)->create([
        'name' => 'Reserva', 'type' => Fund::TYPE_RESERVE, 'monthly_contribution' => '1500.5', 'accounting_code' => '1.1.02', 'is_active' => false,
    ]);
    $operating = operatingFund($site);
    moveFund($operating);
    moveFund(Fund::factory()->create());

    getJson(fundsUrl($site))->assertOk()->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => [
            [
                'id'              => $operating->id, 'name' => 'Operativo', 'type' => 'operating', 'monthly_contribution' => null,
                'accounting_code' => null, 'is_active' => true, 'balance' => '600.00',
            ],
            [
                'id'              => $reserve->id, 'name' => 'Reserva', 'type' => 'reserve', 'monthly_contribution' => '1500.50',
                'accounting_code' => '1.1.02', 'is_active' => false, 'balance' => '0.00',
            ],
        ],
        'errors' => null,
        'meta'   => ['current_page' => 1, 'last_page' => 1, 'per_page' => 15, 'total' => 2],
    ]);

    getJson(fundsUrl($site) . '?per_page=1&page=2')
        ->assertOk()
        ->assertJsonPath('data.*.name', ['Reserva'])
        ->assertJsonPath('meta', ['current_page' => 2, 'last_page' => 2, 'per_page' => 1, 'total' => 2]);
});

it('answers the balance as the sum of the movements at that moment', function () {
    $site = accountedSite();
    $fund = operatingFund($site);
    moveFund($fund);

    getJson(fundsUrl($site, $fund))->assertOk()->assertJsonPath('data.balance', '600.00');
    patchJson(fundsUrl($site, $fund), ['name' => 'Caja'])->assertOk()->assertJsonPath('data.balance', '600.00');

    FundMovement::factory()->for($fund)->create([
        'movement_no' => 4,
        'period_id'   => Period::factory()->create(['site_id' => $site->id, 'month' => 2]),
        'type'        => FundMovement::TYPE_ADJUSTMENT,
        'amount'      => '-700.10',
    ]);
    getJson(fundsUrl($site, $fund))->assertOk()->assertJsonPath('data.balance', '-100.10');
});

it('lists the movements of a fund by number, in pages', function () {
    $site = accountedSite();
    $fund = operatingFund($site);
    $period = moveFund($fund);
    FundMovement::factory()->for(reserveFund($site))->for($period)->create();

    getJson(fundsUrl($site, $fund) . '/movements')->assertOk()->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => [
            [
                'movement_no' => 1, 'type' => 'opening', 'amount' => '500.00', 'occurred_on' => '2026-01-01',
                'period_id'   => $period->id, 'description' => 'Saldo inicial',
            ],
            [
                'movement_no' => 2, 'type' => 'collection', 'amount' => '300.00', 'occurred_on' => '2026-01-10',
                'period_id'   => $period->id, 'description' => null,
            ],
            [
                'movement_no' => 3, 'type' => 'expense_payment', 'amount' => '-200.00', 'occurred_on' => '2026-01-15',
                'period_id'   => $period->id, 'description' => null,
            ],
        ],
        'errors' => null,
        'meta'   => ['current_page' => 1, 'last_page' => 1, 'per_page' => 15, 'total' => 3],
    ]);

    getJson(fundsUrl($site, $fund) . '/movements?per_page=2&page=2')
        ->assertOk()
        ->assertJsonPath('data.*.movement_no', [3])
        ->assertJsonPath('meta', ['current_page' => 2, 'last_page' => 2, 'per_page' => 2, 'total' => 3]);
});

it('returns 422 for a page that is not valid', function (string $query, string $field) {
    $site = accountedSite();
    $fund = operatingFund($site);

    getJson(fundsUrl($site) . "?{$query}")->assertUnprocessable()->assertJsonValidationErrors($field);
    getJson(fundsUrl($site, $fund) . "/movements?{$query}")->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    ['per_page=101', 'per_page'],
    ['page=0', 'page'],
]);

it('gives a condominium its operating fund and its reserve funds', function () {
    $site = accountedSite();
    $otherSite = accountedSite();

    $response = postJson(fundsUrl($site), [
        'name' => 'Operativo', 'type' => 'operating', 'site_id' => $otherSite->id, 'tenant_id' => 'globex', 'balance' => '999.00',
    ])->assertCreated();
    $id = $response->json('data.id');

    $response->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => [
            'id'              => $id, 'name' => 'Operativo', 'type' => 'operating', 'monthly_contribution' => null,
            'accounting_code' => null, 'is_active' => true, 'balance' => '0.00',
        ],
        'errors' => null,
    ]);
    assertDatabaseHas('BIL_funds', ['id' => $id, 'tenant_id' => 'acme', 'site_id' => $site->id, 'type' => 'operating', 'is_active' => true]);

    postJson(fundsUrl($site), [
        'name' => 'Reserva', 'type' => 'reserve', 'monthly_contribution' => 1500.5, 'accounting_code' => '1.1.02', 'is_active' => false,
    ])->assertCreated()->assertJson(['data' => [
        'type' => 'reserve', 'monthly_contribution' => '1500.50', 'accounting_code' => '1.1.02', 'is_active' => false,
    ]]);
    postJson(fundsUrl($site), ['name' => 'Ascensor', 'type' => 'special'])->assertCreated();
    // The other condominium has its own.
    postJson(fundsUrl($otherSite), ['name' => 'Operativo', 'type' => 'operating'])->assertCreated();

    getJson(fundsUrl($site))->assertOk()->assertJsonPath('data.*.type', ['special', 'operating', 'reserve']);
});

it('accepts a monthly contribution up to the limits of the column', function (mixed $contribution, ?string $answer) {
    postJson(fundsUrl(accountedSite()), ['name' => 'Reserva', 'type' => 'reserve', 'monthly_contribution' => $contribution])
        ->assertCreated()
        ->assertJsonPath('data.monthly_contribution', $answer);
})->with([
    'nothing' => [null, null],
    'zero'    => [0, '0.00'],
    'text'    => ['0.01', '0.01'],
    'maximum' => ['999999999999.99', '999999999999.99'],
]);

it('returns 422 and creates nothing when a field is not valid', function (array $fields, string $field) {
    postJson(fundsUrl(accountedSite()), [...['name' => 'Reserva', 'type' => 'reserve'], ...$fields])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    expect(Fund::query()->count())->toBe(0);
})->with([
    'empty name'                          => [['name' => ' '], 'name'],
    'name that is not text'               => [['name' => ['Reserva']], 'name'],
    'long name'                           => [['name' => str_repeat('a', 256)], 'name'],
    'name with a null byte'               => [['name' => "a\0b"], 'name'],
    'no type'                             => [['type' => null], 'type'],
    'unknown type'                        => [['type' => 'savings'], 'type'],
    'type that is not text'               => [['type' => ['reserve']], 'type'],
    'negative contribution'               => [['monthly_contribution' => '-0.01'], 'monthly_contribution'],
    'contribution with three decimals'    => [['monthly_contribution' => '1.001'], 'monthly_contribution'],
    'contribution too big for the column' => [['monthly_contribution' => '1000000000000'], 'monthly_contribution'],
    'contribution that is not a number'   => [['monthly_contribution' => 'mil'], 'monthly_contribution'],
    'contribution with an exponent'       => [['monthly_contribution' => '1e3'], 'monthly_contribution'],
    'code that is not text'               => [['accounting_code' => 11], 'accounting_code'],
    'long code'                           => [['accounting_code' => str_repeat('1', 256)], 'accounting_code'],
    'code with a null byte'               => [['accounting_code' => "a\0b"], 'accounting_code'],
    'state that is not one'               => [['is_active' => 'maybe'], 'is_active'],
    'state that is null'                  => [['is_active' => null], 'is_active'],
]);

it('returns 422 for a fund without a name or a type', function () {
    postJson(fundsUrl(accountedSite()), [])->assertUnprocessable()->assertJsonValidationErrors(['name', 'type']);
});

it('returns 422 only when another fund of the same condominium has the name', function () {
    $site = accountedSite();
    reserveFund($site, 'Reserva');
    $second = reserveFund($site, 'Ascensor');
    reserveFund(Site::factory()->create(), 'Pintura');

    $error = ['name' => 'The name has already been taken.'];
    postJson(fundsUrl($site), ['name' => 'Reserva', 'type' => 'reserve'])->assertUnprocessable()->assertJsonValidationErrors($error);
    putJson(fundsUrl($site, $second), ['name' => 'Reserva'])->assertUnprocessable()->assertJsonValidationErrors($error);
    postJson(fundsUrl($site), ['name' => 'Pintura', 'type' => 'reserve'])->assertCreated();

    expect($second->refresh()->name)->toBe('Ascensor');
});

it('returns 422 when another request takes the name after the validation', function () {
    $site = accountedSite();
    $fund = reserveFund($site);
    $takeName = function (string $name) use ($site): void {
        Fund::factory()->for($site)->createQuietly(['name' => $name, 'type' => Fund::TYPE_SPECIAL]);
    };
    Fund::creating(fn () => $takeName('Ascensor'));
    Fund::updating(fn () => $takeName('Pintura'));

    $error = ['name' => 'The name has already been taken.'];
    postJson(fundsUrl($site), ['name' => 'Ascensor', 'type' => 'reserve'])->assertUnprocessable()->assertJsonValidationErrors($error);
    putJson(fundsUrl($site, $fund), ['name' => 'Pintura'])->assertUnprocessable()->assertJsonValidationErrors($error);

    expect($fund->refresh()->name)->toBe('Reserva');
});

it('returns 422 for a second operating fund, new or changed into one', function () {
    $site = accountedSite();
    $operating = operatingFund($site);
    $reserve = reserveFund($site);

    $error = ['type' => 'The condominium already has an operating fund.'];
    postJson(fundsUrl($site), ['name' => 'Otro', 'type' => 'operating'])->assertUnprocessable()->assertJsonValidationErrors($error);
    patchJson(fundsUrl($site, $reserve), ['type' => 'operating'])->assertUnprocessable()->assertJsonValidationErrors($error);

    expect(Fund::query()->where('type', Fund::TYPE_OPERATING)->pluck('id')->all())->toBe([$operating->id])
        ->and(Fund::query()->count())->toBe(2);
});

it('makes a fund the operating one of a condominium that has none', function () {
    $site = accountedSite();
    $fund = Fund::factory()->for($site)->create(['type' => Fund::TYPE_RESERVE, 'is_active' => false]);

    patchJson(fundsUrl($site, $fund), ['type' => 'operating'])->assertUnprocessable()->assertJsonValidationErrors('is_active');
    patchJson(fundsUrl($site, $fund), ['type' => 'operating', 'is_active' => true])
        ->assertOk()
        ->assertJsonPath('data.type', 'operating');
});

it('returns 422 when the operating fund is created inactive, deactivated or given another type', function () {
    $site = accountedSite();

    $inactive = ['is_active' => 'The operating fund cannot be inactive.'];
    postJson(fundsUrl($site), ['name' => 'Operativo', 'type' => 'operating', 'is_active' => false])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($inactive);
    expect(Fund::query()->count())->toBe(0);

    $fund = operatingFund($site);
    patchJson(fundsUrl($site, $fund), ['is_active' => false])->assertUnprocessable()->assertJsonValidationErrors($inactive);
    putJson(fundsUrl($site, $fund), ['type' => 'reserve'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['type' => 'The type of the operating fund cannot be changed.']);

    expect($fund->refresh()->only(['type', 'is_active']))->toBe(['type' => 'operating', 'is_active' => true]);
});

it('updates only the fields of the request, and never the condominium', function () {
    $site = accountedSite();
    $otherSite = accountedSite();
    $fund = Fund::factory()->for($site)->create([
        'name' => 'Reserva', 'type' => Fund::TYPE_RESERVE, 'monthly_contribution' => '10.00', 'accounting_code' => '1.1.02',
    ]);

    patchJson(fundsUrl($site, $fund), ['is_active' => false, 'site_id' => $otherSite->id])->assertOk()->assertJsonPath('data', [
        'id'              => $fund->id, 'name' => 'Reserva', 'type' => 'reserve', 'monthly_contribution' => '10.00',
        'accounting_code' => '1.1.02', 'is_active' => false, 'balance' => '0.00',
    ]);
    // Its own name is not a repeated one.
    putJson(fundsUrl($site, $fund), ['name' => 'Reserva', 'type' => 'special', 'monthly_contribution' => null])->assertOk();
    putJson(fundsUrl($site, $fund), ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors('name');

    assertDatabaseHas('BIL_funds', [
        'id'                   => $fund->id, 'site_id' => $site->id, 'name' => 'Reserva', 'type' => 'special',
        'monthly_contribution' => null, 'accounting_code' => '1.1.02', 'is_active' => false,
    ]);
});

it('deletes a fund that is not in use', function () {
    $site = accountedSite();
    $fund = reserveFund($site);

    deleteJson(fundsUrl($site, $fund))->assertNoContent();

    assertModelMissing($fund);
});

it('returns 409 and keeps the operating fund', function () {
    $site = accountedSite();
    $fund = operatingFund($site);

    deleteJson(fundsUrl($site, $fund))->assertConflict()->assertExactJson([
        'success' => false,
        'message' => 'The operating fund of the condominium cannot be deleted.',
        'data'    => null,
        'errors'  => null,
    ]);

    assertModelExists($fund);
});

it('returns 409 and keeps a fund in use, which can be deactivated', function (Closure $use) {
    $site = accountedSite();
    $fund = reserveFund($site);
    $use($fund);

    deleteJson(fundsUrl($site, $fund))->assertConflict()->assertExactJson([
        'success' => false,
        'message' => 'The fund has movements or is in use, and cannot be deleted. Deactivate it instead.',
        'data'    => null,
        'errors'  => null,
    ]);
    assertModelExists($fund);

    patchJson(fundsUrl($site, $fund), ['is_active' => false])->assertOk()->assertJsonPath('data.is_active', false);
})->with([
    'movements' => fn (Fund $fund) => moveFund($fund),
    'expenses'  => fn (Fund $fund) => Expense::factory()->create([
        'period_id' => Period::factory()->create(['site_id' => $fund->site_id]), 'fund_id' => $fund->id,
    ]),
]);

it('returns 500 when the database fails to delete a fund for another reason', function () {
    $site = accountedSite();
    $fund = reserveFund($site);
    Fund::deleting(fn () => Schema::rename('BIL_funds', 'BIL_lost_funds'));

    deleteJson(fundsUrl($site, $fund))->assertInternalServerError();
});

it('returns 404 for a fund of another condominium, and leaves it as it is', function () {
    // The user is the accountant of both: only the path is wrong.
    $site = accountedSite();
    $fund = reserveFund(accountedSite());

    getJson(fundsUrl($site, $fund))->assertNotFound();
    getJson(fundsUrl($site, $fund) . '/movements')->assertNotFound();
    putJson(fundsUrl($site, $fund), ['name' => 'Otro'])->assertNotFound();
    patchJson(fundsUrl($site, $fund), ['name' => 'Otro'])->assertNotFound();
    deleteJson(fundsUrl($site, $fund))->assertNotFound();

    assertDatabaseHas('BIL_funds', ['id' => $fund->id, 'name' => 'Reserva']);
});

it('returns 404 for a fund or a condominium of another tenant', function () {
    $site = Site::factory()->create();
    $fund = reserveFund($site);
    $globex = Tenant::factory()->create(['id' => 'globex']);
    $manager = TenantUser::actingAs($globex);
    tenancy()->initialize($globex);
    TenantRole::factory()->create(['user_id' => $manager->id]);
    $ownSite = Site::factory()->create();
    $sites = '/api/tenants/globex/billing/sites';

    getJson("{$sites}/{$ownSite->id}/funds")->assertOk()->assertJsonPath('data', []);
    getJson("{$sites}/{$ownSite->id}/funds/{$fund->id}")->assertNotFound();
    getJson("{$sites}/{$ownSite->id}/funds/{$fund->id}/movements")->assertNotFound();
    // A user of globex opens nothing in acme.
    getJson(fundsUrl($site, $fund))->assertForbidden();
});

it('returns 404 for a fund or a condominium that does not exist', function (string $id) {
    $site = accountedSite();

    getJson(fundsUrl($site) . '/' . $id)->assertNotFound()->assertJsonPath('success', false);
    getJson(fundsUrl($site) . "/{$id}/movements")->assertNotFound();
    getJson("/api/tenants/acme/billing/sites/{$id}/funds")->assertNotFound();
    postJson("/api/tenants/acme/billing/sites/{$id}/funds", ['name' => 'Reserva', 'type' => 'reserve'])->assertNotFound();
})->with([
    'unknown'                 => '999',
    'text'                    => 'reserva',
    'too long for the column' => '99999999999999999999',
]);

it('answers each user as their link with the condominium allows', function (Closure $link, bool $reads, bool $writes) {
    $site = Site::factory()->create();
    $fund = reserveFund($site);
    $link(fundsUser(), $site);

    getJson(fundsUrl($site))->assertStatus($reads ? 200 : 403);
    getJson(fundsUrl($site, $fund))->assertStatus($reads ? 200 : 403);
    getJson(fundsUrl($site, $fund) . '/movements')->assertStatus($reads ? 200 : 403);
    postJson(fundsUrl($site), ['name' => 'Ascensor', 'type' => 'special'])->assertStatus($writes ? 201 : 403);
    putJson(fundsUrl($site, $fund), ['name' => 'Pintura'])->assertStatus($writes ? 200 : 403);
    patchJson(fundsUrl($site, $fund), ['name' => 'Techo'])->assertStatus($writes ? 200 : 403);
    deleteJson(fundsUrl($site, $fund))->assertStatus($writes ? 204 : 403);

    expect(Fund::query()->pluck('name')->all())->toBe($writes ? ['Ascensor'] : ['Reserva']);
})->with([
    'manager of the tenant' => [fn (User $user) => TenantRole::factory()->for($user)->create(), true, true],
    'administrator'         => [fundRoleLink(SiteRole::ROLE_ADMINISTRATOR), true, true],
    'accountant'            => [fundRoleLink(SiteRole::ROLE_ACCOUNTANT), true, true],
    'treasurer'             => [fundRoleLink(SiteRole::ROLE_TREASURER), true, false],
    'committee'             => [fundRoleLink(SiteRole::ROLE_COMMITTEE), true, false],
    'caretaker'             => [fundRoleLink(SiteRole::ROLE_CARETAKER), true, false],
    'staff'                 => [fundRoleLink(SiteRole::ROLE_STAFF), false, false],
    'holder of a unit'      => [fn (User $user, Site $site) => UnitHolder::factory()
        ->for(Unit::factory()->for($site))
        ->for(Person::factory()->for($user))
        ->create(), false, false],
    'administrator of one internal area' => [fundAreaRoleLink(SiteRole::ROLE_ADMINISTRATOR), true, false],
    'accountant of one internal area'    => [fundAreaRoleLink(SiteRole::ROLE_ACCOUNTANT), true, false],
    'accountant of another condominium'  => [fn () => accountedSite(), false, false],
    'user without a link'                => [fn () => null, false, false],
]);

it('answers 401 without a token', function () {
    $site = Site::factory()->create();
    auth()->forgetGuards();

    getJson(fundsUrl($site))->assertUnauthorized();
});
