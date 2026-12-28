<?php

namespace App\Collections\Database\Factories;

use App\Auth\Models\User;
use App\Collections\Models\PaymentAgreement;
use App\Registry\Models\Person;
use App\Registry\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentAgreement>
 */
class PaymentAgreementFactory extends Factory
{
    protected $model = PaymentAgreement::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit_id'      => Unit::factory(),
            'site_id'      => fn (array $attributes) => Unit::query()->whereKey($attributes['unit_id'])->value('site_id'),
            'person_id'    => Person::factory(),
            'agreed_on'    => '2026-01-15',
            'total_amount' => '300.00',
            'status'       => PaymentAgreement::STATUS_ACTIVE,
            'approved_by'  => User::factory(),
        ];
    }
}
