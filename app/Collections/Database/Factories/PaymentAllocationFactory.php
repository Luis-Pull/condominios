<?php

namespace App\Collections\Database\Factories;

use App\Auth\Models\User;
use App\Collections\Models\Payment;
use App\Collections\Models\PaymentAllocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentAllocation>
 */
class PaymentAllocationFactory extends Factory
{
    protected $model = PaymentAllocation::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payment_id'    => Payment::factory(),
            'site_id'       => fn (array $attributes) => Payment::query()->whereKey($attributes['payment_id'])->value('site_id'),
            'allocation_no' => fake()->unique()->numberBetween(1, 30000),
            // The unit of the payment, which must have one.
            'unit_id'      => fn (array $attributes) => Payment::query()->whereKey($attributes['payment_id'])->value('unit_id'),
            'amount'       => '100.00',
            'allocated_by' => User::factory(),
            'allocated_at' => '2026-01-21 10:00:00',
        ];
    }
}
