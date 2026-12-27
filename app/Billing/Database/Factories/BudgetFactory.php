<?php

namespace App\Billing\Database\Factories;

use App\Billing\Models\Budget;
use App\OrgUnits\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Budget>
 */
class BudgetFactory extends Factory
{
    protected $model = Budget::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'site_id' => Site::factory(),
            'year'    => 2026,
            'status'  => Budget::STATUS_DRAFT,
        ];
    }
}
