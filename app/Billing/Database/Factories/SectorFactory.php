<?php

namespace App\Billing\Database\Factories;

use App\Billing\Models\Sector;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Building;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sector>
 */
class SectorFactory extends Factory
{
    protected $model = Sector::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'building_id' => null,
            // The site of the building, when it has one.
            'site_id' => fn (array $attributes) => $attributes['building_id'] === null
                ? Site::factory()
                : Building::query()->whereKey($attributes['building_id'])->value('site_id'),
            'name'       => fake()->unique()->numerify('Sector ####'),
            'is_general' => false,
        ];
    }
}
