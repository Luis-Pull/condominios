<?php

namespace App\Billing\Models;

use App\Billing\Database\Factories\FundFactory;
use App\OrgUnits\Models\Site;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Money of a condominium that is kept apart: the operating fund, the reserve or a special one. Its balance is the
 * sum of its movements. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property string $name
 * @property string $type
 * @property string|null $monthly_contribution
 * @property string|null $accounting_code Its code in the accounting system
 * @property bool $is_active
 * @property-read string|null $balance Only when the query sums the movements as `balance`: null without movements
 */
class Fund extends Model
{
    public const string TYPE_OPERATING = 'operating';

    public const string TYPE_RESERVE = 'reserve';

    public const string TYPE_SPECIAL = 'special';

    public const array TYPES = [self::TYPE_OPERATING, self::TYPE_RESERVE, self::TYPE_SPECIAL];

    /** @use HasFactory<FundFactory> */
    use HasFactory;

    protected $table = 'BIL_funds';

    protected $fillable = ['name', 'type', 'monthly_contribution', 'accounting_code', 'is_active'];

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return HasMany<FundMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(FundMovement::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'monthly_contribution' => 'decimal:2',
            'is_active'            => 'boolean',
            'balance'              => 'decimal:2',
        ];
    }

    protected static function newFactory(): FundFactory
    {
        return FundFactory::new();
    }
}
