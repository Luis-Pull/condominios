<?php

namespace App\Collections\Database\Factories;

use App\Collections\Models\BankAccount;
use App\OrgUnits\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BankAccount>
 */
class BankAccountFactory extends Factory
{
    protected $model = BankAccount::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'site_id'          => Site::factory(),
            'bank_name'        => 'Banco Nación',
            'account_number'   => fake()->unique()->numerify('####-######-#'),
            'currency'         => 'ARS',
            'statement_format' => 'csv',
            'is_active'        => true,
        ];
    }
}
