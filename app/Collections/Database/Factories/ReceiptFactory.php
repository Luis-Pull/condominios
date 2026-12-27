<?php

namespace App\Collections\Database\Factories;

use App\Collections\Models\Payment;
use App\Collections\Models\Receipt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Receipt>
 */
class ReceiptFactory extends Factory
{
    protected $model = Receipt::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number'     => fake()->unique()->numerify('R-########'),
            'payment_id' => Payment::factory(),
            'site_id'    => fn (array $attributes) => Payment::query()->whereKey($attributes['payment_id'])->value('site_id'),
            // The unit of the payment, which must have one.
            'unit_id'       => fn (array $attributes) => Payment::query()->whereKey($attributes['payment_id'])->value('unit_id'),
            'amount'        => '100.00',
            'balance_after' => '0.00',
            'issued_at'     => '2026-01-21 10:00:00',
        ];
    }
}
