<?php

use App\Billing\Models\Budget;
use App\Billing\Models\BudgetLine;
use App\Billing\Models\Expense;
use App\Billing\Models\ExpenseCategory;
use App\Billing\Models\ExpensePayment;
use App\Billing\Models\Fund;
use App\Billing\Models\FundMovement;
use App\Billing\Models\Period;
use App\Billing\Models\PeriodAdjustment;
use App\Billing\Models\Sector;
use App\Billing\Models\Statement;
use App\Billing\Models\StatementLine;
use App\Billing\Models\Supplier;
use App\Billing\Models\UnitCoefficient;
use App\Collections\Models\BankTransaction;
use App\Collections\Models\PaymentAllocation;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Building;
use App\Registry\Models\Unit;
use App\Tenancy\Models\Tenant;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithTenants;
use Tests\Support\UserReference;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertModelExists;

uses(InteractsWithTenants::class);

beforeEach(function () {
    tenancy()->initialize(Tenant::factory()->create(['id' => 'acme']));
});

it('gives every row the id of its tenant', function () {
    BudgetLine::factory()->create();
    UnitCoefficient::factory()->create();
    ExpensePayment::factory()->create();
    StatementLine::factory()->create();
    PeriodAdjustment::factory()->create();
    FundMovement::factory()->create();

    foreach ([
        'BIL_suppliers', 'BIL_expense_categories', 'BIL_funds', 'BIL_periods', 'BIL_budgets', 'BIL_sectors', 'BIL_budget_lines',
        'BIL_unit_coefficients', 'BIL_expenses', 'BIL_statements', 'BIL_expense_payments', 'BIL_statement_lines',
        'BIL_period_adjustments', 'BIL_fund_movements',
    ] as $table) {
        expect(DB::table($table)->distinct()->pluck('tenant_id')->all())->toBe(['acme']);
    }
});

it('rejects a repeated tax id of a supplier, also of a deleted one, and accepts suppliers without it', function () {
    Supplier::factory()->create(['tax_id' => '30-11122233-4'])->delete();

    expect(fn () => Supplier::factory()->create(['tax_id' => '30-11122233-4']))->toThrow(UniqueConstraintViolationException::class);

    Supplier::factory()->count(2)->create(['tax_id' => null]);
    assertDatabaseCount('BIL_suppliers', 3);
});

it('rejects a repeated expense category in the tenant', function () {
    ExpenseCategory::factory()->create(['name' => 'Cleaning']);

    expect(fn () => ExpenseCategory::factory()->create(['name' => 'Cleaning']))->toThrow(UniqueConstraintViolationException::class);
});

it('rejects a repeated fund, sector, period or budget only in the same site', function () {
    $site = Site::factory()->create();
    Fund::factory()->for($site)->create(['name' => 'Reserve']);
    Sector::factory()->for($site)->create(['name' => 'General']);
    Period::factory()->for($site)->create(['year' => 2026, 'month' => 1]);
    Budget::factory()->for($site)->create(['year' => 2026]);

    expect(fn () => Fund::factory()->for($site)->create(['name' => 'Reserve']))->toThrow(UniqueConstraintViolationException::class)
        ->and(fn () => Sector::factory()->for($site)->create(['name' => 'General']))->toThrow(UniqueConstraintViolationException::class)
        ->and(fn () => Period::factory()->for($site)->create(['year' => 2026, 'month' => 1]))->toThrow(UniqueConstraintViolationException::class)
        ->and(fn () => Budget::factory()->for($site)->create(['year' => 2026]))->toThrow(UniqueConstraintViolationException::class);

    assertModelExists(Fund::factory()->create(['name' => 'Reserve']));
    assertModelExists(Sector::factory()->create(['name' => 'General']));
    assertModelExists(Period::factory()->create(['year' => 2026, 'month' => 1]));
    assertModelExists(Budget::factory()->create(['year' => 2026]));
});

it('keeps one statement for each unit in a period', function () {
    $statement = Statement::factory()->create();

    expect(fn () => $statement->replicate()->save())->toThrow(UniqueConstraintViolationException::class);
});

it('rejects a repeated number or date inside a parent', function () {
    $repeat = fn (BudgetLine|UnitCoefficient|ExpensePayment|StatementLine|PeriodAdjustment|FundMovement $record): Closure => fn (): bool => $record->replicate()->save();

    expect($repeat(BudgetLine::factory()->create()))->toThrow(UniqueConstraintViolationException::class)
        ->and($repeat(UnitCoefficient::factory()->create()))->toThrow(UniqueConstraintViolationException::class)
        ->and($repeat(ExpensePayment::factory()->create()))->toThrow(UniqueConstraintViolationException::class)
        ->and($repeat(StatementLine::factory()->create()))->toThrow(UniqueConstraintViolationException::class)
        ->and($repeat(PeriodAdjustment::factory()->create()))->toThrow(UniqueConstraintViolationException::class)
        ->and($repeat(FundMovement::factory()->create()))->toThrow(UniqueConstraintViolationException::class);
});

it('accepts one line for each expense in a statement, and several lines without an expense', function () {
    $expense = Expense::factory()->create();
    $statement = Statement::factory()->for($expense->period()->firstOrFail())->create();
    StatementLine::factory()->for($statement)->for($expense)->create();

    expect(fn () => StatementLine::factory()->for($statement)->for($expense)->create())->toThrow(UniqueConstraintViolationException::class);

    StatementLine::factory()->count(2)->for($statement)->create();
    expect($statement->lines()->count())->toBe(3);
});

it('rejects a general sector of one building', function () {
    $building = Building::factory()->create();

    expect(fn () => Sector::factory()->for($building)->create(['is_general' => true]))
        ->toThrow(QueryException::class, 'BIL_sectors_general_check');

    assertModelExists(Sector::factory()->for($building)->create());
    assertModelExists(Sector::factory()->create(['is_general' => true]));
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Only PostgreSQL has the check.');

it('rejects a reference to a record of another site', function () {
    $site = ['site_id' => Site::factory()->create()->id];
    $isForeignKeyError = function (QueryException $exception): void {
        expect(strtolower($exception->getMessage()))->toContain('foreign key constraint');
    };

    expect(fn () => Sector::factory()->for(Building::factory())->create($site))->toThrow($isForeignKeyError)
        ->and(fn () => BudgetLine::factory()->for(Budget::factory())->create($site))->toThrow($isForeignKeyError)
        ->and(fn () => UnitCoefficient::factory()->for(Unit::factory())->create())->toThrow($isForeignKeyError)
        ->and(fn () => Expense::factory()->for(Fund::factory())->create())->toThrow($isForeignKeyError)
        ->and(fn () => Expense::factory()->for(Sector::factory())->create())->toThrow($isForeignKeyError)
        ->and(fn () => Statement::factory()->for(Unit::factory())->create())->toThrow($isForeignKeyError)
        ->and(fn () => ExpensePayment::factory()->for(BankTransaction::factory())->create())->toThrow($isForeignKeyError)
        ->and(fn () => StatementLine::factory()->for(Expense::factory())->create())->toThrow($isForeignKeyError)
        ->and(fn () => PeriodAdjustment::factory()->for(Period::factory(), 'appliedPeriod')->create())->toThrow($isForeignKeyError)
        ->and(fn () => FundMovement::factory()->for(PaymentAllocation::factory())->create())->toThrow($isForeignKeyError)
        ->and(fn () => FundMovement::factory()->for(FundMovement::factory(), 'relatedMovement')->create())->toThrow($isForeignKeyError);
});

it('names only users of its tenant, which cannot be deleted', function () {
    UserReference::assertEnforced(Period::factory(), 'issued_by');
    UserReference::assertEnforced(Period::factory(), 'approved_by');
    UserReference::assertEnforced(Period::factory(), 'closed_by');
    UserReference::assertEnforced(Budget::factory(), 'approved_by');
    UserReference::assertEnforced(Expense::factory(), 'created_by');
    UserReference::assertEnforced(ExpensePayment::factory(), 'created_by');
    UserReference::assertEnforced(PeriodAdjustment::factory(), 'created_by');
    UserReference::assertEnforced(FundMovement::factory(), 'created_by');
});

it('rejects a row that names another tenant', function () {
    $fund = ['site_id' => Site::factory()->create()->id, 'name' => 'Reserve', 'type' => Fund::TYPE_RESERVE, 'is_active' => true];

    expect(fn () => DB::table('BIL_funds')->insert(['tenant_id' => 'globex', ...$fund]))->toThrow(QueryException::class);

    // The same row is valid with the tenant that it has by default.
    DB::table('BIL_funds')->insert($fund);
    assertDatabaseCount('BIL_funds', 1);
});

it('does not delete a period that has expenses', function () {
    $period = Expense::factory()->create()->period()->firstOrFail();

    expect(fn () => $period->delete())->toThrow(QueryException::class);
    assertModelExists($period);
});

it('relates the records of a period and keeps the exact amounts', function () {
    $expense = Expense::factory()->create(['amount' => '1234567890.10'])->refresh();
    $period = $expense->period()->firstOrFail();
    $payment = ExpensePayment::factory()->for($expense)->create();
    $coefficient = UnitCoefficient::factory()->for($expense->sector()->firstOrFail())->create(['coefficient' => '0.333333'])->refresh();
    $statement = Statement::factory()->for($period)->for($coefficient->unit()->firstOrFail())->create();
    $line = StatementLine::factory()->for($statement)->for($expense)->create();
    $adjustment = PeriodAdjustment::factory()->for($period)->for($line)->create();
    $out = FundMovement::factory()->for($expense->fund()->firstOrFail())->for($period)->for($payment)->create(['amount' => '-1234567890.10'])->refresh();
    $period->update(['closing_snapshot' => ['collected' => '100.00'], 'closed_at' => '2026-02-01 09:30:00']);
    $period->refresh();

    expect($period->expenses()->sole()->is($expense))->toBeTrue()
        ->and($period->statements()->sole()->is($statement))->toBeTrue()
        ->and($period->adjustments()->sole()->is($adjustment))->toBeTrue()
        ->and($adjustment->appliedPeriod?->is($period))->toBeFalse()
        ->and($adjustment->statementLine?->is($line))->toBeTrue()
        ->and($expense->payments()->sole()->is($payment))->toBeTrue()
        ->and($payment->fund?->is($expense->fund))->toBeTrue()
        ->and($expense->sector?->unitCoefficients()->sole()->is($coefficient))->toBeTrue()
        ->and($expense->fund?->movements()->sole()->is($out))->toBeTrue()
        ->and($out->expensePayment?->is($payment))->toBeTrue()
        ->and($expense->amount)->toBe('1234567890.10')
        ->and($out->amount)->toBe('-1234567890.10')
        ->and($coefficient->coefficient)->toBe('0.333333')
        ->and($period->closing_snapshot)->toBe(['collected' => '100.00'])
        ->and($period->closed_at?->toDateTimeString())->toBe('2026-02-01 09:30:00');
});
