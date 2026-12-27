<?php

namespace App\Collections\Models;

use App\Billing\Models\Statement;
use App\Collections\Database\Factories\PaymentAllocationFactory;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Unit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The part of a payment that pays a statement or, without one, that is a balance in favor of the unit. It is never
 * deleted: it is reversed. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property int $payment_id
 * @property int $allocation_no
 * @property int $unit_id
 * @property int|null $statement_id
 * @property string $amount
 * @property int $allocated_by The user who allocated it
 * @property Carbon $allocated_at
 * @property Carbon|null $reversed_at
 * @property int|null $reversed_by The user who reversed it
 * @property string|null $reversal_reason
 */
class PaymentAllocation extends Model
{
    /** @use HasFactory<PaymentAllocationFactory> */
    use HasFactory;

    protected $table = 'COL_payment_allocations';

    protected $fillable = ['allocation_no', 'amount', 'allocated_at', 'reversed_at', 'reversal_reason'];

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return BelongsTo<Statement, $this>
     */
    public function statement(): BelongsTo
    {
        return $this->belongsTo(Statement::class);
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
            'allocated_at' => 'datetime',
            'reversed_at'  => 'datetime',
        ];
    }

    protected static function newFactory(): PaymentAllocationFactory
    {
        return PaymentAllocationFactory::new();
    }
}
