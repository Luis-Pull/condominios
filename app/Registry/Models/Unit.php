<?php

namespace App\Registry\Models;

use App\OrgUnits\Models\Site;
use App\Registry\Database\Factories\UnitFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A private place of a condominium: an apartment, a parking space, a storage room, a shop. An accessory one,
 * like a parking space, can name its main unit. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property int|null $building_id
 * @property int|null $parent_unit_id
 * @property string $code
 * @property string $type
 * @property string|null $floor
 * @property string $status
 */
class Unit extends Model
{
    public const string TYPE_APARTMENT = 'apartment';

    public const string TYPE_PARKING = 'parking';

    public const string TYPE_STORAGE = 'storage';

    public const string TYPE_COMMERCIAL = 'commercial';

    public const string TYPE_OTHER = 'other';

    public const string STATUS_ACTIVE = 'active';

    public const string STATUS_INACTIVE = 'inactive';

    /** @use HasFactory<UnitFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'REG_units';

    protected $fillable = ['code', 'type', 'floor', 'status'];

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
     * @return BelongsTo<Unit, $this>
     */
    public function parentUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return HasMany<Unit, $this>
     */
    public function accessoryUnits(): HasMany
    {
        return $this->hasMany(Unit::class, 'parent_unit_id');
    }

    /**
     * @return HasMany<UnitHolder, $this>
     */
    public function holders(): HasMany
    {
        return $this->hasMany(UnitHolder::class);
    }

    protected static function newFactory(): UnitFactory
    {
        return UnitFactory::new();
    }
}
