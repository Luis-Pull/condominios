<?php

namespace App\Billing\Models;

use App\Billing\Database\Factories\ExpensePaymentFactory;
use App\Collections\Models\BankTransaction;
use App\OrgUnits\Models\Site;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A payment of an expense to its supplier, from a fund. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property int $expense_id
 * @property int $payment_no
 * @property int $fund_id
 * @property int|null $bank_transaction_id
 * @property Carbon $paid_on
 * @property string $amount
 * @property string $method
 * @property string|null $reference
 * @property int $created_by The user who created it
 */
class ExpensePayment extends Model
{
    public const string METHOD_TRANSFER = 'transfer';

    public const string METHOD_CHECK = 'check';

    public const string METHOD_CASH = 'cash';

    public const string METHOD_OTHER = 'other';

    /** @use HasFactory<ExpensePaymentFactory> */
    use HasFactory;

    protected $table = 'BIL_expense_payments';

    protected $fillable = ['payment_no', 'paid_on', 'amount', 'method', 'reference'];

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return BelongsTo<Expense, $this>
     */
    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    /**
     * @return BelongsTo<Fund, $this>
     */
    public function fund(): BelongsTo
    {
        return $this->belongsTo(Fund::class);
    }

    /**
     * @return BelongsTo<BankTransaction, $this>
     */
    public function bankTransaction(): BelongsTo
    {
        return $this->belongsTo(BankTransaction::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'paid_on' => 'date',
            'amount'  => 'decimal:2',
        ];
    }

    protected static function newFactory(): ExpensePaymentFactory
    {
        return ExpensePaymentFactory::new();
    }
}
