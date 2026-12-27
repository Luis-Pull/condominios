<?php

namespace App\OrgUnits\Database\Factories;

use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    protected $model = Department::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'site_id' => Site::factory(),
            'name'    => fake()->randomElement(['Finance', 'Accounting', 'Maintenance']),
            'slug'    => fake()->unique()->slug(2),
        ];
    }
}
