<?php

namespace App\Collections\Database\Factories;

use App\Collections\Models\BankStatementImport;
use App\Collections\Models\BankTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BankTransaction>
 */
class BankTransactionFactory extends Factory
{
    protected $model = BankTransaction::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bank_statement_import_id' => BankStatementImport::factory(),
            // The site and the account of the import.
            'site_id'         => fn (array $attributes) => BankStatementImport::query()->whereKey($attributes['bank_statement_import_id'])->value('site_id'),
            'bank_account_id' => fn (array $attributes) => BankStatementImport::query()->whereKey($attributes['bank_statement_import_id'])->value('bank_account_id'),
            'fingerprint'     => fake()->unique()->sha256(),
            'posted_on'       => '2026-01-20',
            'amount'          => '100.00',
            'status'          => BankTransaction::STATUS_UNMATCHED,
            'raw'             => ['date' => '2026-01-20', 'amount' => '100.00'],
        ];
    }
}
