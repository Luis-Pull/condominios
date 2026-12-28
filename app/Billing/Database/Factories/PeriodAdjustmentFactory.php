<?php

namespace App\Billing\Database\Factories;

use App\Auth\Models\User;
use App\Billing\Models\Period;
use App\Billing\Models\PeriodAdjustment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PeriodAdjustment>
 */
class PeriodAdjustmentFactory extends Factory
{
    protected $model = PeriodAdjustment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'period_id'     => Period::factory(),
            'site_id'       => fn (array $attributes) => Period::query()->whereKey($attributes['period_id'])->value('site_id'),
            'adjustment_no' => fake()->unique()->numberBetween(1, 30000),
            // The next month of the default one.
            'applied_period_id' => fn (array $attributes) => Period::factory()->state([
                'site_id'   => $attributes['site_id'],
                'month'     => 2,
                'starts_on' => '2026-02-01',
                'ends_on'   => '2026-02-28',
                'due_on'    => '2026-03-10',
            ]),
            'reason'     => fake()->sentence(),
            'amount'     => '-50.00',
            'created_by' => User::factory(),
        ];
    }
}
