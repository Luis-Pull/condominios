<?php

namespace App\Billing\Database\Factories;

use App\Auth\Models\User;
use App\Billing\Models\Fund;
use App\Billing\Models\FundMovement;
use App\Billing\Models\Period;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FundMovement>
 */
class FundMovementFactory extends Factory
{
    protected $model = FundMovement::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'fund_id'     => Fund::factory(),
            'site_id'     => fn (array $attributes) => Fund::query()->whereKey($attributes['fund_id'])->value('site_id'),
            'movement_no' => fake()->unique()->numberBetween(1, 30000),
            'period_id'   => fn (array $attributes) => Period::factory()->state(['site_id' => $attributes['site_id']]),
            'type'        => FundMovement::TYPE_OPENING,
            'amount'      => '1000.00',
            'occurred_on' => '2026-01-01',
            'created_by'  => User::factory(),
        ];
    }
}
