<?php

namespace App\Collections\Database\Factories;

use App\Collections\Models\PaymentAgreement;
use App\Collections\Models\PaymentAgreementInstallment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentAgreementInstallment>
 */
class PaymentAgreementInstallmentFactory extends Factory
{
    protected $model = PaymentAgreementInstallment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payment_agreement_id' => PaymentAgreement::factory(),
            'site_id'              => fn (array $attributes) => PaymentAgreement::query()->whereKey($attributes['payment_agreement_id'])->value('site_id'),
            'installment_no'       => fake()->unique()->numberBetween(1, 30000),
            'due_on'               => '2026-02-15',
            'amount'               => '100.00',
            'paid_amount'          => '0.00',
        ];
    }
}
