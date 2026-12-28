<?php

namespace App\Registry\Database\Factories;

use App\Auth\Models\User;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Registry\Models\SiteRole;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SiteRole>
 */
class SiteRoleFactory extends Factory
{
    protected $model = SiteRole::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'department_id' => null,
            // The site of the department, when it has one.
            'site_id' => fn (array $attributes) => $attributes['department_id'] === null
                ? Site::factory()
                : Department::query()->whereKey($attributes['department_id'])->value('site_id'),
            'user_id'   => User::factory(),
            'role'      => SiteRole::ROLE_ADMINISTRATOR,
            'starts_on' => '2026-01-01',
        ];
    }
}
