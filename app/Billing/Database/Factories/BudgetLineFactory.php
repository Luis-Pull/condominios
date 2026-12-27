<?php

namespace App\Billing\Database\Factories;

use App\Billing\Models\Budget;
use App\Billing\Models\BudgetLine;
use App\Billing\Models\ExpenseCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BudgetLine>
 */
class BudgetLineFactory extends Factory
{
    protected $model = BudgetLine::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'budget_id'           => Budget::factory(),
            'site_id'             => fn (array $attributes) => Budget::query()->whereKey($attributes['budget_id'])->value('site_id'),
            'expense_category_id' => ExpenseCategory::factory(),
            'month'               => 1,
            'amount'              => '1500.00',
        ];
    }
}
