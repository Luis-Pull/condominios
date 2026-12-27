<?php

namespace App\Registry\Models;

use App\OrgUnits\Models\Site;
use App\Registry\Database\Factories\CommonAreaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A place that is shared, like a park, a lobby or an events room: of one building or, without a building, of
 * the whole condominium. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property int|null $building_id
 * @property string $name
 * @property string $status
 */
class CommonArea extends Model
{
    public const string STATUS_ACTIVE = 'active';

    public const string STATUS_INACTIVE = 'inactive';

    /** @use HasFactory<CommonAreaFactory> */
    use HasFactory;

    protected $table = 'REG_common_areas';

    protected $fillable = ['name', 'status'];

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

    protected static function newFactory(): CommonAreaFactory
    {
        return CommonAreaFactory::new();
    }
}
