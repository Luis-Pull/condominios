<?php

namespace App\Billing\Database\Factories;

use App\Auth\Models\User;
use App\Billing\Models\Expense;
use App\Billing\Models\ExpensePayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExpensePayment>
 */
class ExpensePaymentFactory extends Factory
{
    protected $model = ExpensePayment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'expense_id' => Expense::factory(),
            'site_id'    => fn (array $attributes) => Expense::query()->whereKey($attributes['expense_id'])->value('site_id'),
            'payment_no' => fake()->unique()->numberBetween(1, 30000),
            // The fund of the expense.
            'fund_id'    => fn (array $attributes) => Expense::query()->whereKey($attributes['expense_id'])->value('fund_id'),
            'paid_on'    => '2026-01-20',
            'amount'     => '1500.00',
            'method'     => ExpensePayment::METHOD_TRANSFER,
            'created_by' => User::factory(),
        ];
    }
}
