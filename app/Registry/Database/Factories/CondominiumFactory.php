<?php

namespace App\Registry\Database\Factories;

use App\OrgUnits\Models\Site;
use App\Registry\Models\Condominium;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Condominium>
 */
class CondominiumFactory extends Factory
{
    protected $model = Condominium::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'site_id'  => Site::factory(),
            'address'  => fake()->streetAddress(),
            'currency' => 'ARS',
            'timezone' => 'America/Argentina/Buenos_Aires',
            'status'   => Condominium::STATUS_ACTIVE,
        ];
    }
}
