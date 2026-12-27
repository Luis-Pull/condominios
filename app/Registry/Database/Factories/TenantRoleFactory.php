<?php

namespace App\Registry\Database\Factories;

use App\Registry\Models\TenantRole;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantRole>
 */
class TenantRoleFactory extends Factory
{
    protected $model = TenantRole::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id'   => fake()->unique()->randomNumber(6),
            'role'      => TenantRole::ROLE_MANAGER,
            'starts_on' => '2026-01-01',
        ];
    }
}
