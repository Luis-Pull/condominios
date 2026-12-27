<?php

namespace App\Collections\Models;

use App\Collections\Database\Factories\PaymentFactory;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Person;
use App\Registry\Models\Unit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Money that is received for a unit. It is reported first and confirmed later, and it is never deleted: it is
 * rejected or reversed. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property int|null $unit_id
 * @property int|null $person_id
 * @property int|null $bank_transaction_id
 * @property string $amount
 * @property Carbon $paid_on
 * @property string $method
 * @property string|null $reference
 * @property string $status
 * @property int|null $reported_by The user who reported it
 * @property Carbon|null $reported_at
 * @property int|null $confirmed_by The user who confirmed it
 * @property Carbon|null $confirmed_at
 * @property string|null $rejection_reason
 */
class Payment extends Model
{
    public const string METHOD_TRANSFER = 'transfer';

    public const string METHOD_DEPOSIT = 'deposit';

    public const string METHOD_CASH = 'cash';

    public const string METHOD_OTHER = 'other';

    public const string STATUS_REPORTED = 'reported';

    public const string STATUS_IN_REVIEW = 'in_review';

    public const string STATUS_CONFIRMED = 'confirmed';

    public const string STATUS_REJECTED = 'rejected';

    public const string STATUS_REVERSED = 'reversed';

    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    protected $table = 'COL_payments';

    protected $fillable = [
        'amount',
        'paid_on',
        'method',
        'reference',
        'status',
        'reported_at',
        'confirmed_at',
        'rejection_reason',
    ];

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return BelongsTo<Person, $this>
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /**
     * @return BelongsTo<BankTransaction, $this>
     */
    public function bankTransaction(): BelongsTo
    {
        return $this->belongsTo(BankTransaction::class);
    }

    /**
     * @return HasMany<PaymentAllocation, $this>
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    /**
     * @return HasMany<Receipt, $this>
     */
    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount'       => 'decimal:2',
            'paid_on'      => 'date',
            'reported_at'  => 'datetime',
            'confirmed_at' => 'datetime',
        ];
    }

    protected static function newFactory(): PaymentFactory
    {
        return PaymentFactory::new();
    }
}
