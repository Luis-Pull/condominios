<?php

namespace App\Collections\Models;

use App\Collections\Database\Factories\ReceiptFactory;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Unit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The receipt of a payment for a unit. It is never deleted: it is voided. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property string $number
 * @property int $payment_id
 * @property int $unit_id
 * @property string $amount
 * @property string $balance_after
 * @property Carbon $issued_at
 * @property Carbon|null $voided_at
 * @property string|null $void_reason
 */
class Receipt extends Model
{
    /** @use HasFactory<ReceiptFactory> */
    use HasFactory;

    protected $table = 'COL_receipts';

    protected $fillable = ['number', 'amount', 'balance_after', 'issued_at', 'voided_at', 'void_reason'];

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
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount'        => 'decimal:2',
            'balance_after' => 'decimal:2',
            'issued_at'     => 'datetime',
            'voided_at'     => 'datetime',
        ];
    }

    protected static function newFactory(): ReceiptFactory
    {
        return ReceiptFactory::new();
    }
}
