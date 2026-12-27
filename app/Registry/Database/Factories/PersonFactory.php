<?php

namespace App\Registry\Database\Factories;

use App\Registry\Models\Person;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Person>
 */
class PersonFactory extends Factory
{
    protected $model = Person::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name'            => fake()->name(),
            'document_number' => fake()->unique()->numerify('########'),
            'email'           => fake()->safeEmail(),
            'phone'           => fake()->phoneNumber(),
        ];
    }
}
