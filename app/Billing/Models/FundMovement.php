<?php

namespace App\Billing\Models;

use App\Billing\Database\Factories\FundMovementFactory;
use App\Collections\Models\PaymentAllocation;
use App\OrgUnits\Models\Site;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Money that enters a fund or leaves it. A movement does not change: another one corrects it. The database fills
 * in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property int $fund_id
 * @property int $movement_no
 * @property int $period_id
 * @property string $type
 * @property string $amount
 * @property Carbon $occurred_on
 * @property int|null $payment_allocation_id
 * @property int|null $expense_payment_id
 * @property int|null $related_movement_id
 * @property string|null $description
 * @property int $created_by The user who created it
 */
class FundMovement extends Model
{
    public const string TYPE_OPENING = 'opening';

    public const string TYPE_COLLECTION = 'collection';

    public const string TYPE_EXPENSE_PAYMENT = 'expense_payment';

    public const string TYPE_TRANSFER = 'transfer';

    public const string TYPE_ADJUSTMENT = 'adjustment';

    public const array TYPES = [
        self::TYPE_OPENING,
        self::TYPE_COLLECTION,
        self::TYPE_EXPENSE_PAYMENT,
        self::TYPE_TRANSFER,
        self::TYPE_ADJUSTMENT,
    ];

    /** @use HasFactory<FundMovementFactory> */
    use HasFactory;

    protected $table = 'BIL_fund_movements';

    protected $fillable = ['movement_no', 'type', 'amount', 'occurred_on', 'description'];

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return BelongsTo<Fund, $this>
     */
    public function fund(): BelongsTo
    {
        return $this->belongsTo(Fund::class);
    }

    /**
     * @return BelongsTo<Period, $this>
     */
    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    /**
     * @return BelongsTo<PaymentAllocation, $this>
     */
    public function paymentAllocation(): BelongsTo
    {
        return $this->belongsTo(PaymentAllocation::class);
    }

    /**
     * @return BelongsTo<ExpensePayment, $this>
     */
    public function expensePayment(): BelongsTo
    {
        return $this->belongsTo(ExpensePayment::class);
    }

    /**
     * @return BelongsTo<FundMovement, $this>
     */
    public function relatedMovement(): BelongsTo
    {
        return $this->belongsTo(FundMovement::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount'      => 'decimal:2',
            'occurred_on' => 'date',
        ];
    }

    protected static function newFactory(): FundMovementFactory
    {
        return FundMovementFactory::new();
    }
}
