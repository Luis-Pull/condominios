<?php

namespace App\Billing\Models;

use App\Billing\Database\Factories\PeriodAdjustmentFactory;
use App\OrgUnits\Models\Site;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A correction of a closed period, which does not change: another period, which is open, receives it. The database
 * fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property int $period_id
 * @property int $adjustment_no
 * @property int $applied_period_id
 * @property int|null $expense_id
 * @property int|null $statement_line_id
 * @property string $reason
 * @property string $amount
 * @property int $created_by The user who created it
 */
class PeriodAdjustment extends Model
{
    /** @use HasFactory<PeriodAdjustmentFactory> */
    use HasFactory;

    protected $table = 'BIL_period_adjustments';

    protected $fillable = ['adjustment_no', 'reason', 'amount'];

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return BelongsTo<Period, $this>
     */
    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    /**
     * @return BelongsTo<Period, $this>
     */
    public function appliedPeriod(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    /**
     * @return BelongsTo<Expense, $this>
     */
    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    /**
     * @return BelongsTo<StatementLine, $this>
     */
    public function statementLine(): BelongsTo
    {
        return $this->belongsTo(StatementLine::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    protected static function newFactory(): PeriodAdjustmentFactory
    {
        return PeriodAdjustmentFactory::new();
    }
}
