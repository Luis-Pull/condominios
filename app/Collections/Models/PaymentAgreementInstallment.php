<?php

namespace App\Collections\Models;

use App\Collections\Database\Factories\PaymentAgreementInstallmentFactory;
use App\OrgUnits\Models\Site;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A part of a payment agreement, with its due date. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property int $payment_agreement_id
 * @property int $installment_no
 * @property Carbon $due_on
 * @property string $amount
 * @property string $paid_amount
 */
class PaymentAgreementInstallment extends Model
{
    /** @use HasFactory<PaymentAgreementInstallmentFactory> */
    use HasFactory;

    protected $table = 'COL_payment_agreement_installments';

    protected $fillable = ['installment_no', 'due_on', 'amount', 'paid_amount'];

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return BelongsTo<PaymentAgreement, $this>
     */
    public function paymentAgreement(): BelongsTo
    {
        return $this->belongsTo(PaymentAgreement::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_on'      => 'date',
            'amount'      => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    protected static function newFactory(): PaymentAgreementInstallmentFactory
    {
        return PaymentAgreementInstallmentFactory::new();
    }
}
