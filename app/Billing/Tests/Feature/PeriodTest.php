<?php

use App\Auth\Models\User;
use App\Billing\Models\Expense;
use App\Billing\Models\Period;
use App\Billing\Models\Statement;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Person;
use App\Registry\Models\SiteRole;
use App\Registry\Models\TenantRole;
use App\Registry\Models\Unit;
use App\Registry\Models\UnitHolder;
use App\Tenancy\Models\Tenant;
use Illuminate\Support\Carbon;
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

function periodsUrl(Site $site, ?Period $period = null): string
{
    return "/api/tenants/acme/billing/sites/{$site->id}/periods" . ($period === null ? '' : "/{$period->id}");
}

/**
 * The user that sends the requests of the test.
 */
function periodsUser(): User
{
    return User::query()->findOrFail(auth()->id());
}

/**
 * A condominium whose accountant is the user of the requests.
 */
function periodsSite(): Site
{
    $site = Site::factory()->create();
    SiteRole::factory()->for($site)->for(periodsUser())->create(['role' => SiteRole::ROLE_ACCOUNTANT]);

    return $site;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function periodOf(Site $site, int $year, int $month, array $attributes = []): Period
{
    $startsOn = Carbon::parse(sprintf('%04d-%02d-01', $year, $month));

    return Period::factory()->for($site)->create([
        'year'      => $year,
        'month'     => $month,
        'starts_on' => $startsOn->toDateString(),
        'ends_on'   => $startsOn->copy()->addMonth()->subDay()->toDateString(),
        'due_on'    => $startsOn->copy()->addMonth()->addDays(9)->toDateString(),
        ...$attributes,
    ]);
}

/**
 * @return list<string>
 */
function monthsOf(Site $site): array
{
    return array_values(Period::query()->whereBelongsTo($site)->orderBy('starts_on')->get()
        ->map(fn (Period $period): string => "{$period->year}-{$period->month}")->all());
}

it('lists the periods of the condominium from the latest one, in pages', function () {
    $site = periodsSite();
    Period::factory()->create();
    $december = periodOf($site, 2025, 12, [
        'status'       => Period::STATUS_CLOSED,
        'issued_at'    => '2026-01-02 10:00:00',
        'closed_at'    => '2026-01-20 10:00:00',
        'approved_at'  => '2026-01-21 10:00:00',
        'published_at' => '2026-01-22 10:00:00',
    ]);
    $january = periodOf($site, 2026, 1);

    getJson(periodsUrl($site))->assertOk()->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => [
            [
                'id'        => $january->id, 'year' => 2026, 'month' => 1,
                'starts_on' => '2026-01-01', 'ends_on' => '2026-01-31', 'due_on' => '2026-02-10', 'status' => 'open',
                'issued_at' => null, 'closed_at' => null, 'approved_at' => null, 'published_at' => null,
            ],
            [
                'id'           => $december->id, 'year' => 2025, 'month' => 12,
                'starts_on'    => '2025-12-01', 'ends_on' => '2025-12-31', 'due_on' => '2026-01-10', 'status' => 'closed',
                'issued_at'    => '2026-01-02T10:00:00.000000Z',
                'closed_at'    => '2026-01-20T10:00:00.000000Z',
                'approved_at'  => '2026-01-21T10:00:00.000000Z',
                'published_at' => '2026-01-22T10:00:00.000000Z',
            ],
        ],
        'errors' => null,
        'meta'   => ['current_page' => 1, 'last_page' => 1, 'per_page' => 15, 'total' => 2],
    ]);
    getJson(periodsUrl($site) . '?per_page=1&page=2')->assertOk()->assertJsonPath('data.*.id', [$december->id]);
});

it('filters the periods', function (string $query, array $months) {
    $site = periodsSite();
    periodOf($site, 2025, 11, ['status' => Period::STATUS_CLOSED]);
    periodOf($site, 2025, 12, ['status' => Period::STATUS_ISSUED]);
    periodOf($site, 2026, 1);
    // Another condominium has one that matches.
    Period::factory()->create();

    expect(getJson(periodsUrl($site) . $query)->assertOk()->json('data.*.month'))->toBe($months);
})->with([
    'year'          => ['?year=2025', [12, 11]],
    'status'        => ['?status=open', [1]],
    'both'          => ['?year=2025&status=closed', [11]],
    'no match'      => ['?year=2024', []],
    'empty filters' => ['?year=&status=', [1, 12, 11]],
]);

it('returns 422 for a filter or a page that is not valid', function (string $query, string $field) {
    getJson(periodsUrl(periodsSite()) . '?' . $query)->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    'year that is not a number'          => ['year=now', 'year'],
    'year that does not fit in a column' => ['year=99999', 'year'],
    'list of years'                      => ['year[]=2026', 'year'],
    'unknown status'                     => ['status=draft', 'status'],
    'list of statuses'                   => ['status[]=open', 'status'],
    'size of page'                       => ['per_page=101', 'per_page'],
]);

it('opens the first period in any month, with its first and last day', function (int $year, int $month, string $startsOn, string $endsOn) {
    $site = periodsSite();
    $otherSite = Site::factory()->create();

    $response = postJson(periodsUrl($site), [
        'year'      => $year,
        'month'     => $month,
        'due_on'    => $endsOn,
        'site_id'   => $otherSite->id,
        'starts_on' => '2020-01-01',
        'status'    => 'closed',
    ])->assertCreated();

    $response->assertExactJson([
        'success' => true,
        'message' => null,
        'data'    => [
            'id'        => $response->json('data.id'), 'year' => $year, 'month' => $month,
            'starts_on' => $startsOn, 'ends_on' => $endsOn, 'due_on' => $endsOn, 'status' => 'open',
            'issued_at' => null, 'closed_at' => null, 'approved_at' => null, 'published_at' => null,
        ],
        'errors' => null,
    ]);
    assertDatabaseHas('BIL_periods', [
        'id'   => $response->json('data.id'), 'tenant_id' => 'acme', 'site_id' => $site->id,
        'year' => $year, 'month' => $month, 'status' => 'open',
    ]);
    getJson(periodsUrl($site, Period::query()->sole()))->assertOk()->assertJsonPath('data', $response->json('data'));
})->with([
    '30 days'                 => [2026, 4, '2026-04-01', '2026-04-30'],
    'February'                => [2026, 2, '2026-02-01', '2026-02-28'],
    'February in a leap year' => [2028, 2, '2028-02-01', '2028-02-29'],
    'December'                => [2026, 12, '2026-12-01', '2026-12-31'],
]);

it('opens each next period in the month after the last one, also in the next year', function () {
    $site = periodsSite();
    periodOf($site, 2026, 11, ['status' => Period::STATUS_CLOSED]);
    // The months of another condominium do not count.
    Period::factory()->create();

    postJson(periodsUrl($site), ['year' => 2026, 'month' => 12, 'due_on' => '2027-01-10'])->assertCreated();
    postJson(periodsUrl($site), ['year' => 2027, 'month' => 1, 'due_on' => '2027-02-10'])->assertCreated();

    expect(monthsOf($site))->toBe(['2026-11', '2026-12', '2027-1']);
});

it('returns 422 for a month that is repeated or is not the one after the last', function (int $year, int $month, string $message) {
    $site = periodsSite();
    periodOf($site, 2026, 2, ['status' => Period::STATUS_CLOSED]);
    periodOf($site, 2026, 3);

    postJson(periodsUrl($site), ['year' => $year, 'month' => $month, 'due_on' => '2030-01-10'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['month' => $message]);

    expect(monthsOf($site))->toBe(['2026-2', '2026-3']);
})->with([
    'the last one'         => [2026, 3, 'The condominium already has a period for this month.'],
    'an earlier one'       => [2026, 2, 'The condominium already has a period for this month.'],
    'a skipped month'      => [2026, 5, 'The next period of the condominium is 2026-04.'],
    'the next, a year off' => [2027, 4, 'The next period of the condominium is 2026-04.'],
    'before the first one' => [2026, 1, 'The next period of the condominium is 2026-04.'],
]);

it('returns 422 and opens nothing when a field is not valid', function (array $fields, string $field) {
    postJson(periodsUrl(periodsSite()), ['year' => 2026, 'month' => 3, 'due_on' => '2026-04-10', ...$fields])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    expect(Period::query()->count())->toBe(0);
})->with([
    'no year'                      => [['year' => null], 'year'],
    'year that is not a number'    => [['year' => 'this one'], 'year'],
    'year that is too early'       => [['year' => 1999], 'year'],
    'year that is too late'        => [['year' => 2101], 'year'],
    'no month'                     => [['month' => null], 'month'],
    'month that is not a number'   => [['month' => 'March'], 'month'],
    'month zero'                   => [['month' => 0], 'month'],
    'month 13'                     => [['month' => 13], 'month'],
    'no due date'                  => [['due_on' => null], 'due_on'],
    'due date that does not exist' => [['due_on' => '2026-04-31'], 'due_on'],
    'due date in another format'   => [['due_on' => '10/04/2026'], 'due_on'],
    'due date before the month'    => [['due_on' => '2026-02-28'], 'due_on'],
]);

it('accepts a due date on the first day of the month, and not the day before', function () {
    $site = periodsSite();
    $period = periodOf($site, 2026, 3);

    patchJson(periodsUrl($site, $period), ['due_on' => '2026-02-28'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['due_on' => 'The due on field must be a date after or equal to 2026-03-01.']);
    patchJson(periodsUrl($site, $period), ['due_on' => '2026-03-01'])->assertOk()->assertJsonPath('data.due_on', '2026-03-01');

    postJson(periodsUrl($site), ['year' => 2026, 'month' => 4, 'due_on' => '2026-04-01'])->assertCreated();
});

it('changes only the due date of an open period', function () {
    $site = periodsSite();
    $period = periodOf($site, 2026, 3);

    patchJson(periodsUrl($site, $period), ['due_on' => '2026-04-20', 'year' => 2027, 'month' => 5, 'status' => 'closed'])
        ->assertOk()
        ->assertJsonPath('data', [
            'id'        => $period->id, 'year' => 2026, 'month' => 3,
            'starts_on' => '2026-03-01', 'ends_on' => '2026-03-31', 'due_on' => '2026-04-20', 'status' => 'open',
            'issued_at' => null, 'closed_at' => null, 'approved_at' => null, 'published_at' => null,
        ]);
    expect($period->refresh()->due_on->toDateString())->toBe('2026-04-20')
        ->and($period->status)->toBe('open');

    patchJson(periodsUrl($site, $period), ['month' => 5])->assertUnprocessable()->assertJsonValidationErrors('due_on');
    putJson(periodsUrl($site, $period), ['due_on' => '2026-04-25'])->assertMethodNotAllowed();
});

it('deletes an open period without expenses, which can be opened again', function () {
    $site = periodsSite();
    periodOf($site, 2026, 2);
    $march = periodOf($site, 2026, 3);

    deleteJson(periodsUrl($site, $march))->assertNoContent();

    assertModelMissing($march);
    postJson(periodsUrl($site), ['year' => 2026, 'month' => 3, 'due_on' => '2026-04-10'])->assertCreated();
});

it('returns 409 and keeps a period that has expenses, also a deleted one', function (bool $deleted) {
    $site = periodsSite();
    $period = periodOf($site, 2026, 3);
    $expense = Expense::factory()->for($period)->create();

    if ($deleted) {
        $expense->delete();
    }

    deleteJson(periodsUrl($site, $period))->assertConflict()->assertExactJson([
        'success' => false,
        'message' => 'The period has expenses or is in use, and cannot be deleted.',
        'data'    => null,
        'errors'  => null,
    ]);
    assertModelExists($period);
})->with(['with an expense' => false, 'with a deleted expense' => true]);

it('returns 409 and keeps a period that has statements', function () {
    $site = periodsSite();
    $period = periodOf($site, 2026, 3);
    Statement::factory()->for($period)->create();

    deleteJson(periodsUrl($site, $period))->assertConflict();

    assertModelExists($period);
});

it('returns 409 for a period that is not open, and leaves it as it is', function (string $status) {
    $site = periodsSite();
    $period = periodOf($site, 2026, 3, ['status' => $status]);

    patchJson(periodsUrl($site, $period), ['due_on' => '2026-04-20'])
        ->assertConflict()
        ->assertJsonPath('message', 'The period is not open and cannot be changed.');
    deleteJson(periodsUrl($site, $period))
        ->assertConflict()
        ->assertJsonPath('message', 'The period is not open and cannot be deleted.');

    expect($period->refresh()->due_on->toDateString())->toBe('2026-04-10');
})->with([Period::STATUS_ISSUED, Period::STATUS_CLOSED]);

it('returns 409 when another request issues the period after the path finds it', function () {
    $site = periodsSite();
    $period = periodOf($site, 2026, 3);
    Period::retrieved(fn () => Period::query()->toBase()->update(['status' => Period::STATUS_ISSUED]));

    patchJson(periodsUrl($site, $period), ['due_on' => '2026-04-20'])->assertConflict();
    Period::query()->toBase()->update(['status' => Period::STATUS_OPEN]);
    deleteJson(periodsUrl($site, $period))->assertConflict();

    expect($period->refresh()->due_on->toDateString())->toBe('2026-04-10');
});

it('deletes only the latest period, and so from the last one backwards', function () {
    $site = periodsSite();
    $january = periodOf($site, 2026, 1);
    $february = periodOf($site, 2026, 2);
    $march = periodOf($site, 2026, 3);
    // The later months of another condominium do not count.
    periodOf(Site::factory()->create(), 2026, 4);

    foreach ([$january, $february] as $earlier) {
        deleteJson(periodsUrl($site, $earlier))
            ->assertConflict()
            ->assertJsonPath('message', 'Only the latest period of a condominium can be deleted.');
    }
    expect(monthsOf($site))->toBe(['2026-1', '2026-2', '2026-3']);

    foreach ([$march, $february, $january] as $latest) {
        deleteJson(periodsUrl($site, $latest))->assertNoContent();
    }
    expect(monthsOf($site))->toBe([]);
});

it('returns 404 for a period of another condominium, and leaves it as it is', function () {
    // The user is the accountant of both: only the path is wrong.
    $site = periodsSite();
    $period = periodOf(periodsSite(), 2026, 3);

    getJson(periodsUrl($site, $period))->assertNotFound();
    patchJson(periodsUrl($site, $period), ['due_on' => '2026-04-20'])->assertNotFound();
    deleteJson(periodsUrl($site, $period))->assertNotFound();

    expect($period->refresh()->due_on->toDateString())->toBe('2026-04-10');
});

it('returns 404 for a period or a condominium that does not exist', function (string $id) {
    $site = periodsSite();
    $sites = '/api/tenants/acme/billing/sites/';

    getJson(periodsUrl($site) . '/' . $id)->assertNotFound()->assertJsonPath('success', false);
    patchJson(periodsUrl($site) . '/' . $id, ['due_on' => '2026-04-20'])->assertNotFound();
    deleteJson(periodsUrl($site) . '/' . $id)->assertNotFound();
    getJson("{$sites}{$id}/periods")->assertNotFound();
    postJson("{$sites}{$id}/periods", ['year' => 2026, 'month' => 3, 'due_on' => '2026-04-10'])->assertNotFound();
})->with([
    'unknown'                 => '999',
    'text'                    => 'march',
    'too long for the column' => '99999999999999999999',
]);

it('answers each user as their link with the condominium allows', function (Closure $link, bool $reads, bool $writes) {
    $site = Site::factory()->create();
    $period = periodOf($site, 2026, 3);
    $link(periodsUser(), $site);

    getJson(periodsUrl($site))->assertStatus($reads ? 200 : 403);
    getJson(periodsUrl($site, $period))->assertStatus($reads ? 200 : 403);
    patchJson(periodsUrl($site, $period), ['due_on' => '2026-04-20'])->assertStatus($writes ? 200 : 403);
    expect($period->refresh()->due_on->toDateString())->toBe($writes ? '2026-04-20' : '2026-04-10');

    deleteJson(periodsUrl($site, $period))->assertStatus($writes ? 204 : 403);
    postJson(periodsUrl($site), ['year' => 2026, 'month' => 4, 'due_on' => '2026-05-10'])->assertStatus($writes ? 201 : 403);
    expect(monthsOf($site))->toBe($writes ? ['2026-4'] : ['2026-3']);
})->with(function (): array {
    $role = fn (string $role): Closure => fn (User $user, Site $site): SiteRole => SiteRole::factory()
        ->for($site)
        ->for($user)
        ->create(['role' => $role]);
    $areaRole = fn (string $role): Closure => fn (User $user, Site $site): SiteRole => SiteRole::factory()
        ->for(Department::factory()->for($site))
        ->for($user)
        ->create(['role' => $role]);

    return [
        'manager of the tenant' => [fn (User $user) => TenantRole::factory()->for($user)->create(), true, true],
        'administrator'         => [$role(SiteRole::ROLE_ADMINISTRATOR), true, true],
        'accountant'            => [$role(SiteRole::ROLE_ACCOUNTANT), true, true],
        'treasurer'             => [$role(SiteRole::ROLE_TREASURER), true, false],
        'committee'             => [$role(SiteRole::ROLE_COMMITTEE), true, false],
        'caretaker'             => [$role(SiteRole::ROLE_CARETAKER), true, false],
        'staff'                 => [$role(SiteRole::ROLE_STAFF), false, false],
        'holder of a unit'      => [fn (User $user, Site $site) => UnitHolder::factory()
            ->for(Unit::factory()->for($site))
            ->for(Person::factory()->for($user))
            ->create(), false, false],
        'administrator of one internal area' => [$areaRole(SiteRole::ROLE_ADMINISTRATOR), true, false],
        'accountant of one internal area'    => [$areaRole(SiteRole::ROLE_ACCOUNTANT), true, false],
        'accountant of another condominium'  => [fn () => periodsSite(), false, false],
        'user without a link'                => [fn () => null, false, false],
    ];
});

it('answers 401 without a token', function () {
    $site = Site::factory()->create();
    auth()->forgetGuards();

    getJson(periodsUrl($site))->assertUnauthorized();
});

it('documents each route of the periods, with its 401 and its 403', function () {
    config([
        'l5-swagger.defaults.generate_always' => true,
        'l5-swagger.defaults.paths.docs'      => storage_path('framework/testing/api-docs'),
    ]);

    $paths = getJson('/api/docs')->assertOk()->collect('paths');
    $periods = '/api/tenants/{tenant}/billing/sites/{site}/periods';

    foreach ([$periods => ['get', 'post'], "{$periods}/{period}" => ['get', 'patch', 'delete']] as $path => $methods) {
        $operations = $paths->get($path);

        expect($operations)->toBeArray()->toHaveKeys($methods)->toHaveCount(count($methods));

        foreach ($methods as $method) {
            expect(data_get($operations, "{$method}.security"))->toBe([['oauth2' => []]])
                ->and(data_get($operations, "{$method}.responses.401.\$ref"))->toBe('#/components/responses/Unauthenticated')
                ->and(data_get($operations, "{$method}.responses.403.\$ref"))->toBe('#/components/responses/Forbidden');
        }
    }
});
