<?php

namespace App\Billing\Models;

use App\Billing\Database\Factories\BudgetFactory;
use App\OrgUnits\Models\Site;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * What a condominium expects to spend in a year. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property int $year
 * @property string $status
 * @property int|null $approved_by The user who approved it
 * @property Carbon|null $approved_at
 */
class Budget extends Model
{
    public const string STATUS_DRAFT = 'draft';

    public const string STATUS_APPROVED = 'approved';

    /** @use HasFactory<BudgetFactory> */
    use HasFactory;

    protected $table = 'BIL_budgets';

    protected $fillable = ['year', 'status', 'approved_at'];

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return HasMany<BudgetLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(BudgetLine::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
        ];
    }

    protected static function newFactory(): BudgetFactory
    {
        return BudgetFactory::new();
    }
}
