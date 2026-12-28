<?php

namespace App\Billing\Database\Factories;

use App\Auth\Models\User;
use App\Billing\Models\Expense;
use App\Billing\Models\ExpenseCategory;
use App\Billing\Models\Fund;
use App\Billing\Models\Period;
use App\Billing\Models\Sector;
use App\Billing\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    protected $model = Expense::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'period_id'            => Period::factory(),
            'site_id'              => fn (array $attributes) => Period::query()->whereKey($attributes['period_id'])->value('site_id'),
            'supplier_id'          => Supplier::factory(),
            'expense_category_id'  => ExpenseCategory::factory(),
            'fund_id'              => fn (array $attributes) => Fund::factory()->state(['site_id' => $attributes['site_id']]),
            'sector_id'            => fn (array $attributes) => Sector::factory()->state(['site_id' => $attributes['site_id']]),
            'kind'                 => Expense::KIND_ORDINARY,
            'allocation_method'    => Expense::ALLOCATION_METHOD_COEFFICIENT,
            'description'          => fake()->sentence(3),
            'invoice_number'       => fake()->numerify('A-####-########'),
            'invoice_date'         => '2026-01-15',
            'amount'               => '1500.00',
            'distributable_amount' => '1500.00',
            'status'               => Expense::STATUS_DRAFT,
            'created_by'           => User::factory(),
        ];
    }
}
