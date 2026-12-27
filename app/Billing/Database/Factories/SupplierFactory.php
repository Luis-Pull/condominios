<?php

namespace App\Billing\Database\Factories;

use App\Billing\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    protected $model = Supplier::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name'      => fake()->company(),
            'tax_id'    => fake()->unique()->numerify('30-########-#'),
            'email'     => fake()->safeEmail(),
            'phone'     => fake()->phoneNumber(),
            'is_active' => true,
        ];
    }
}
