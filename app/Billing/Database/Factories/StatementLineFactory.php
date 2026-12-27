<?php

namespace App\Billing\Database\Factories;

use App\Billing\Models\Fund;
use App\Billing\Models\Statement;
use App\Billing\Models\StatementLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StatementLine>
 */
class StatementLineFactory extends Factory
{
    protected $model = StatementLine::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'statement_id'        => Statement::factory(),
            'site_id'             => fn (array $attributes) => Statement::query()->whereKey($attributes['statement_id'])->value('site_id'),
            'line_no'             => fake()->unique()->numberBetween(1, 30000),
            'fund_id'             => fn (array $attributes) => Fund::factory()->state(['site_id' => $attributes['site_id']]),
            'type'                => StatementLine::TYPE_FUND_CONTRIBUTION,
            'description'         => 'Contribution to the fund',
            'amount'              => '100.00',
            'rounding_adjustment' => '0.00',
        ];
    }
}
