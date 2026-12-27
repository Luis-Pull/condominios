<?php

namespace App\Billing\Models;

use App\Billing\Database\Factories\StatementFactory;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Unit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * What a unit has to pay for a period, and what it already owed. The debt is of the unit, not of a person. The
 * database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property int $period_id
 * @property int $unit_id
 * @property string $status
 * @property string $period_amount
 * @property string $previous_balance
 * @property string $total_due
 * @property string $paid_amount
 * @property Carbon $due_on
 * @property Carbon|null $issued_at
 */
class Statement extends Model
{
    public const string STATUS_DRAFT = 'draft';

    public const string STATUS_ISSUED = 'issued';

    public const string STATUS_VOID = 'void';

    /** @use HasFactory<StatementFactory> */
    use HasFactory;

    protected $table = 'BIL_statements';

    protected $fillable = [
        'status',
        'period_amount',
        'previous_balance',
        'total_due',
        'paid_amount',
        'due_on',
        'issued_at',
    ];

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
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return HasMany<StatementLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(StatementLine::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_amount'    => 'decimal:2',
            'previous_balance' => 'decimal:2',
            'total_due'        => 'decimal:2',
            'paid_amount'      => 'decimal:2',
            'due_on'           => 'date',
            'issued_at'        => 'datetime',
        ];
    }

    protected static function newFactory(): StatementFactory
    {
        return StatementFactory::new();
    }
}
