<?php

namespace App\Collections\Database\Factories;

use App\Collections\Models\Payment;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Person;
use App\Registry\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit_id' => Unit::factory(),
            // The site of the unit, when it has one.
            'site_id' => fn (array $attributes) => $attributes['unit_id'] === null
                ? Site::factory()
                : Unit::query()->whereKey($attributes['unit_id'])->value('site_id'),
            'person_id' => Person::factory(),
            'amount'    => '100.00',
            'paid_on'   => '2026-01-20',
            'method'    => Payment::METHOD_TRANSFER,
            'status'    => Payment::STATUS_REPORTED,
        ];
    }
}
