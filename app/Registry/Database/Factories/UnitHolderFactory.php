<?php

namespace App\Registry\Database\Factories;

use App\Registry\Models\Person;
use App\Registry\Models\Unit;
use App\Registry\Models\UnitHolder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UnitHolder>
 */
class UnitHolderFactory extends Factory
{
    protected $model = UnitHolder::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit_id'            => Unit::factory(),
            'site_id'            => fn (array $attributes) => Unit::query()->whereKey($attributes['unit_id'])->value('site_id'),
            'person_id'          => Person::factory(),
            'role'               => UnitHolder::ROLE_OWNER,
            'starts_on'          => '2026-01-01',
            'is_billing_contact' => true,
        ];
    }
}
