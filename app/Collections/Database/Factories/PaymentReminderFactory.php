<?php

namespace App\Collections\Database\Factories;

use App\Auth\Models\User;
use App\Collections\Models\PaymentReminder;
use App\Registry\Models\Person;
use App\Registry\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentReminder>
 */
class PaymentReminderFactory extends Factory
{
    protected $model = PaymentReminder::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit_id'        => Unit::factory(),
            'site_id'        => fn (array $attributes) => Unit::query()->whereKey($attributes['unit_id'])->value('site_id'),
            'reminder_no'    => fake()->unique()->numberBetween(1, 30000),
            'person_id'      => Person::factory(),
            'overdue_amount' => '100.00',
            'oldest_due_on'  => '2026-01-10',
            'channel'        => PaymentReminder::CHANNEL_EMAIL,
            'status'         => PaymentReminder::STATUS_PENDING,
            'created_by'     => User::factory(),
        ];
    }
}
