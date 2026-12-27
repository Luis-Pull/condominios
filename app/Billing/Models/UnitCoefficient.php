<?php

namespace App\Billing\Models;

use App\Billing\Database\Factories\UnitCoefficientFactory;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Unit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The part of a unit in the expenses of a sector, from one date to another, as a percentage. The database fills in
 * its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property int $sector_id
 * @property int $unit_id
 * @property string $coefficient
 * @property Carbon $effective_from
 * @property Carbon|null $effective_to
 */
class UnitCoefficient extends Model
{
    /** @use HasFactory<UnitCoefficientFactory> */
    use HasFactory;

    protected $table = 'BIL_unit_coefficients';

    protected $fillable = ['coefficient', 'effective_from', 'effective_to'];

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return BelongsTo<Sector, $this>
     */
    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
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
            'coefficient'    => 'decimal:6',
            'effective_from' => 'date',
            'effective_to'   => 'date',
        ];
    }

    protected static function newFactory(): UnitCoefficientFactory
    {
        return UnitCoefficientFactory::new();
    }
}
