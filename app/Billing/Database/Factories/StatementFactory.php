<?php

namespace App\Billing\Database\Factories;

use App\Billing\Models\Period;
use App\Billing\Models\Statement;
use App\Registry\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Statement>
 */
class StatementFactory extends Factory
{
    protected $model = Statement::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'period_id'        => Period::factory(),
            'site_id'          => fn (array $attributes) => Period::query()->whereKey($attributes['period_id'])->value('site_id'),
            'unit_id'          => fn (array $attributes) => Unit::factory()->state(['site_id' => $attributes['site_id']]),
            'status'           => Statement::STATUS_DRAFT,
            'period_amount'    => '100.00',
            'previous_balance' => '0.00',
            'total_due'        => '100.00',
            'paid_amount'      => '0.00',
            'due_on'           => '2026-02-10',
        ];
    }
}
