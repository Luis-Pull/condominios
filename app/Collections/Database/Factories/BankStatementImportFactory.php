<?php

namespace App\Collections\Database\Factories;

use App\Auth\Models\User;
use App\Collections\Models\BankAccount;
use App\Collections\Models\BankStatementImport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BankStatementImport>
 */
class BankStatementImportFactory extends Factory
{
    protected $model = BankStatementImport::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bank_account_id' => BankAccount::factory(),
            'site_id'         => fn (array $attributes) => BankAccount::query()->whereKey($attributes['bank_account_id'])->value('site_id'),
            'file_hash'       => fake()->unique()->sha256(),
            'file_name'       => 'statement.csv',
            'rows_total'      => 0,
            'rows_imported'   => 0,
            'rows_duplicated' => 0,
            'imported_by'     => User::factory(),
        ];
    }
}
