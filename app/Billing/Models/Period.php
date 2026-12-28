<?php

namespace App\Billing\Models;

use App\Billing\Database\Factories\PeriodFactory;
use App\OrgUnits\Models\Site;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A month of a condominium: its expenses are shared among the units, which pay their statements, and then it is
 * closed. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property int $year
 * @property int $month
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 * @property Carbon $due_on
 * @property string $status
 * @property Carbon|null $issued_at
 * @property int|null $issued_by The user who issued it
 * @property Carbon|null $approved_at
 * @property int|null $approved_by The user who approved it
 * @property Carbon|null $closed_at
 * @property int|null $closed_by The user who closed it
 * @property Carbon|null $published_at
 * @property array<array-key, mixed>|null $closing_snapshot
 */
class Period extends Model
{
    public const string STATUS_OPEN = 'open';

    public const string STATUS_ISSUED = 'issued';

    public const string STATUS_CLOSED = 'closed';

    public const array STATUSES = [self::STATUS_OPEN, self::STATUS_ISSUED, self::STATUS_CLOSED];

    /** @use HasFactory<PeriodFactory> */
    use HasFactory;

    protected $table = 'BIL_periods';

    protected $fillable = [
        'year',
        'month',
        'starts_on',
        'ends_on',
        'due_on',
        'status',
        'issued_at',
        'approved_at',
        'closed_at',
        'published_at',
        'closing_snapshot',
    ];

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return HasMany<Expense, $this>
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /**
     * @return HasMany<Statement, $this>
     */
    public function statements(): HasMany
    {
        return $this->hasMany(Statement::class);
    }

    /**
     * @return HasMany<PeriodAdjustment, $this>
     */
    public function adjustments(): HasMany
    {
        return $this->hasMany(PeriodAdjustment::class);
    }

    /**
     * Whether the condominium has a period before this one and another after it, which would be left with a gap
     * without it.
     */
    public function isBetweenOthers(): bool
    {
        $periods = self::query()->where('site_id', $this->site_id);

        return $periods->clone()->whereDate('starts_on', '<', $this->starts_on)->exists()
            && $periods->clone()->whereDate('starts_on', '>', $this->starts_on)->exists();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on'        => 'date',
            'ends_on'          => 'date',
            'due_on'           => 'date',
            'issued_at'        => 'datetime',
            'approved_at'      => 'datetime',
            'closed_at'        => 'datetime',
            'published_at'     => 'datetime',
            'closing_snapshot' => 'array',
        ];
    }

    protected static function newFactory(): PeriodFactory
    {
        return PeriodFactory::new();
    }
}
