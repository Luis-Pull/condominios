<?php

namespace App\Billing\Database\Factories;

use App\Billing\Models\Sector;
use App\Billing\Models\UnitCoefficient;
use App\Registry\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UnitCoefficient>
 */
class UnitCoefficientFactory extends Factory
{
    protected $model = UnitCoefficient::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sector_id'      => Sector::factory(),
            'site_id'        => fn (array $attributes) => Sector::query()->whereKey($attributes['sector_id'])->value('site_id'),
            'unit_id'        => fn (array $attributes) => Unit::factory()->state(['site_id' => $attributes['site_id']]),
            'coefficient'    => '2.500000',
            'effective_from' => '2026-01-01',
        ];
    }
}
