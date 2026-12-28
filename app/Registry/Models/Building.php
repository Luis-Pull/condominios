<?php

namespace App\Registry\Models;

use App\OrgUnits\Models\Site;
use App\Registry\Database\Factories\BuildingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A tower or a block of a condominium. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property string $name
 * @property string $status
 */
class Building extends Model
{
    public const string STATUS_ACTIVE = 'active';

    public const string STATUS_INACTIVE = 'inactive';

    public const array STATUSES = [self::STATUS_ACTIVE, self::STATUS_INACTIVE];

    /** @use HasFactory<BuildingFactory> */
    use HasFactory;

    protected $table = 'REG_buildings';

    protected $fillable = ['name', 'status'];

    protected $attributes = ['status' => self::STATUS_ACTIVE];

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return HasMany<Unit, $this>
     */
    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    /**
     * @return HasMany<CommonArea, $this>
     */
    public function commonAreas(): HasMany
    {
        return $this->hasMany(CommonArea::class);
    }

    protected static function newFactory(): BuildingFactory
    {
        return BuildingFactory::new();
    }
}
