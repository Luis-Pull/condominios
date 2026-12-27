<?php

namespace App\Registry\Database\Factories;

use App\OrgUnits\Models\Site;
use App\Registry\Models\Building;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Building>
 */
class BuildingFactory extends Factory
{
    protected $model = Building::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'site_id' => Site::factory(),
            'name'    => fake()->unique()->numerify('Tower ####'),
            'status'  => Building::STATUS_ACTIVE,
        ];
    }
}
