<?php

namespace App\Billing\Database\Factories;

use App\Billing\Models\Period;
use App\OrgUnits\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Period>
 */
class PeriodFactory extends Factory
{
    protected $model = Period::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'site_id'   => Site::factory(),
            'year'      => 2026,
            'month'     => 1,
            'starts_on' => '2026-01-01',
            'ends_on'   => '2026-01-31',
            'due_on'    => '2026-02-10',
            'status'    => Period::STATUS_OPEN,
        ];
    }
}
