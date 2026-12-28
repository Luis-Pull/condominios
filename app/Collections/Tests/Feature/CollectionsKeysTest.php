<?php

use App\Billing\Models\Period;
use App\Billing\Models\Statement;
use App\Collections\Models\BankAccount;
use App\Collections\Models\BankStatementImport;
use App\Collections\Models\BankTransaction;
use App\Collections\Models\Payment;
use App\Collections\Models\PaymentAgreement;
use App\Collections\Models\PaymentAgreementInstallment;
use App\Collections\Models\PaymentAllocation;
use App\Collections\Models\PaymentReminder;
use App\Collections\Models\Receipt;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Unit;
use App\Tenancy\Models\Tenant;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithTenants;
use Tests\Support\UserReference;

use function Pest\Laravel\assertModelExists;

uses(InteractsWithTenants::class);

beforeEach(function () {
    tenancy()->initialize(Tenant::factory()->create(['id' => 'acme']));
});

it('gives every row the id of its tenant', function () {
    BankTransaction::factory()->create();
    PaymentReminder::factory()->create();
    PaymentAgreementInstallment::factory()->create();
    PaymentAllocation::factory()->create();
    Receipt::factory()->create();

    foreach ([
        'COL_bank_accounts', 'COL_bank_statement_imports', 'COL_bank_transactions', 'COL_payment_reminders', 'COL_payment_agreements',
        'COL_payments', 'COL_payment_agreement_installments', 'COL_payment_allocations', 'COL_receipts',
    ] as $table) {
        expect(DB::table($table)->distinct()->pluck('tenant_id')->all())->toBe(['acme']);
    }
});

it('rejects a repeated bank account only in the same site', function () {
    $account = BankAccount::factory()->create();

    expect(fn () => $account->replicate()->save())->toThrow(UniqueConstraintViolationException::class);

    assertModelExists(BankAccount::factory()->create(['account_number' => $account->account_number]));
});

it('rejects a file or a row of a bank statement that an account already has', function () {
    $transaction = BankTransaction::factory()->create();
    $import = $transaction->bankStatementImport()->firstOrFail();
    $account = $transaction->bankAccount()->firstOrFail();
    $nextImport = BankStatementImport::factory()->for($account)->create();

    expect(fn () => BankStatementImport::factory()->for($account)->create(['file_hash' => $import->file_hash]))
        ->toThrow(UniqueConstraintViolationException::class)
        ->and(fn () => BankTransaction::factory()->for($nextImport)->create(['fingerprint' => $transaction->fingerprint]))
        ->toThrow(UniqueConstraintViolationException::class);

    // Another account can have the same ones.
    $otherImport = BankStatementImport::factory()->create(['file_hash' => $import->file_hash]);
    assertModelExists(BankTransaction::factory()->for($otherImport)->create(['fingerprint' => $transaction->fingerprint]));
});

it('credits one payment at most with a bank transaction, and accepts payments without one', function () {
    $transaction = BankTransaction::factory()->create();
    $unit = Unit::factory()->for($transaction->site()->firstOrFail())->create();
    Payment::factory()->for($unit)->for($transaction)->create();

    expect(fn () => Payment::factory()->for($unit)->for($transaction)->create())->toThrow(UniqueConstraintViolationException::class);

    Payment::factory()->count(2)->for($unit)->create();
    expect(Payment::query()->whereBelongsTo($unit)->count())->toBe(3);
});

it('rejects a repeated number inside a parent', function () {
    $repeat = fn (PaymentReminder|PaymentAgreementInstallment|PaymentAllocation $record): Closure => fn (): bool => $record->replicate()->save();

    expect($repeat(PaymentReminder::factory()->create()))->toThrow(UniqueConstraintViolationException::class)
        ->and($repeat(PaymentAgreementInstallment::factory()->create()))->toThrow(UniqueConstraintViolationException::class)
        ->and($repeat(PaymentAllocation::factory()->create()))->toThrow(UniqueConstraintViolationException::class);
});

it('rejects a repeated number of a receipt only in the same site', function () {
    $receipt = Receipt::factory()->create();
    $payment = Payment::factory()->for($receipt->unit()->firstOrFail())->create();

    expect(fn () => Receipt::factory()->for($payment)->create(['number' => $receipt->number]))->toThrow(UniqueConstraintViolationException::class);

    assertModelExists(Receipt::factory()->create(['number' => $receipt->number]));
});

it('keeps one receipt for each payment and unit', function () {
    $receipt = Receipt::factory()->create();
    $payment = $receipt->payment()->firstOrFail();

    expect(fn () => Receipt::factory()->for($payment)->create())->toThrow(UniqueConstraintViolationException::class);

    assertModelExists(Receipt::factory()->for($payment)->for(Unit::factory()->for($receipt->site()->firstOrFail()))->create());
});

it('rejects a reference to a record of another site', function () {
    $site = ['site_id' => Site::factory()->create()->id];
    $isForeignKeyError = function (QueryException $exception): void {
        expect(strtolower($exception->getMessage()))->toContain('foreign key constraint');
    };

    expect(fn () => BankStatementImport::factory()->for(BankAccount::factory())->create($site))->toThrow($isForeignKeyError)
        ->and(fn () => BankTransaction::factory()->for(BankAccount::factory())->create())->toThrow($isForeignKeyError)
        ->and(fn () => PaymentReminder::factory()->for(Unit::factory())->create($site))->toThrow($isForeignKeyError)
        ->and(fn () => PaymentAgreement::factory()->for(Unit::factory())->create($site))->toThrow($isForeignKeyError)
        ->and(fn () => PaymentAgreementInstallment::factory()->for(PaymentAgreement::factory())->create($site))->toThrow($isForeignKeyError)
        ->and(fn () => Payment::factory()->for(BankTransaction::factory())->create())->toThrow($isForeignKeyError)
        ->and(fn () => PaymentAllocation::factory()->for(Unit::factory())->create())->toThrow($isForeignKeyError)
        ->and(fn () => PaymentAllocation::factory()->for(Statement::factory())->create())->toThrow($isForeignKeyError)
        ->and(fn () => Receipt::factory()->for(Unit::factory())->create())->toThrow($isForeignKeyError);
});

it('names only users of its tenant, which cannot be deleted', function () {
    UserReference::assertEnforced(BankStatementImport::factory(), 'imported_by');
    UserReference::assertEnforced(PaymentReminder::factory(), 'created_by');
    UserReference::assertEnforced(PaymentAgreement::factory(), 'approved_by');
    UserReference::assertEnforced(Payment::factory(), 'reported_by');
    UserReference::assertEnforced(Payment::factory(), 'confirmed_by');
    UserReference::assertEnforced(PaymentAllocation::factory(), 'allocated_by');
    UserReference::assertEnforced(PaymentAllocation::factory(), 'reversed_by');
});

it('does not delete a payment that has allocations', function () {
    $payment = PaymentAllocation::factory()->create()->payment()->firstOrFail();

    expect(fn () => $payment->delete())->toThrow(QueryException::class);
    assertModelExists($payment);
});

it('relates a bank transaction with its payment, the statement that it pays and the receipt', function () {
    $transaction = BankTransaction::factory()->create(['raw' => ['reference' => 'A-101']])->refresh();
    $unit = Unit::factory()->for($transaction->site()->firstOrFail())->create();
    $statement = Statement::factory()->for(Period::factory()->for($transaction->site()->firstOrFail()))->for($unit)->create();
    $payment = Payment::factory()->for($unit)->for($transaction)->create(['amount' => '150.50'])->refresh();
    $allocation = PaymentAllocation::factory()->for($payment)->for($statement)->create();
    $receipt = Receipt::factory()->for($payment)->create()->refresh();
    $installment = PaymentAgreementInstallment::factory()->create();

    expect($transaction->bankStatementImport?->transactions()->sole()->is($transaction))->toBeTrue()
        ->and($transaction->bankAccount?->transactions()->sole()->is($transaction))->toBeTrue()
        ->and($transaction->bankAccount?->statementImports()->sole()->is($transaction->bankStatementImport))->toBeTrue()
        ->and($transaction->raw)->toBe(['reference' => 'A-101'])
        ->and($payment->bankTransaction?->is($transaction))->toBeTrue()
        ->and($payment->amount)->toBe('150.50')
        ->and($payment->allocations()->sole()->is($allocation))->toBeTrue()
        ->and($allocation->statement?->is($statement))->toBeTrue()
        ->and($payment->receipts()->sole()->is($receipt))->toBeTrue()
        ->and($receipt->unit?->is($unit))->toBeTrue()
        ->and($receipt->issued_at->toDateTimeString())->toBe('2026-01-21 10:00:00')
        ->and($installment->paymentAgreement?->installments()->sole()->is($installment))->toBeTrue();
});
