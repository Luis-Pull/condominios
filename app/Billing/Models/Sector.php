<?php

namespace App\Billing\Models;

use App\Billing\Database\Factories\SectorFactory;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Building;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The units that share an expense: all of them, the ones of a building or others, like the parking spaces. Its
 * coefficients say which ones they are. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property int|null $building_id
 * @property string $name
 * @property bool $is_general
 */
class Sector extends Model
{
    /** @use HasFactory<SectorFactory> */
    use HasFactory;

    protected $table = 'BIL_sectors';

    protected $fillable = ['name', 'is_general', 'building_id'];

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return BelongsTo<Building, $this>
     */
    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    /**
     * @return HasMany<UnitCoefficient, $this>
     */
    public function unitCoefficients(): HasMany
    {
        return $this->hasMany(UnitCoefficient::class);
    }

    /**
     * Get the attributes that should be cast. A request can bring the id of the building as text.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'building_id' => 'integer',
            'is_general'  => 'boolean',
        ];
    }

    protected static function newFactory(): SectorFactory
    {
        return SectorFactory::new();
    }
}
