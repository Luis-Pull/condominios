<?php

namespace App\Billing\Database\Factories;

use App\Billing\Models\Fund;
use App\OrgUnits\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fund>
 */
class FundFactory extends Factory
{
    protected $model = Fund::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'site_id'   => Site::factory(),
            'name'      => fake()->unique()->numerify('Fund ####'),
            'type'      => Fund::TYPE_OPERATING,
            'is_active' => true,
        ];
    }
}
