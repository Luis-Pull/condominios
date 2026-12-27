<?php

namespace App\Registry\Models;

use App\OrgUnits\Models\Site;
use App\Registry\Database\Factories\CondominiumFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What the registry adds to a site, which is the condominium: one row for each site, with its key.
 * The database fills in its `tenant_id`.
 *
 * @property int $site_id
 * @property string $tenant_id
 * @property string|null $address
 * @property string $currency
 * @property string $timezone
 * @property string $status
 */
class Condominium extends Model
{
    public const string STATUS_ACTIVE = 'active';

    public const string STATUS_INACTIVE = 'inactive';

    /** @use HasFactory<CondominiumFactory> */
    use HasFactory;

    protected $table = 'REG_condominiums';

    protected $primaryKey = 'site_id';

    public $incrementing = false;

    protected $fillable = ['address', 'currency', 'timezone', 'status'];

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    protected static function newFactory(): CondominiumFactory
    {
        return CondominiumFactory::new();
    }
}
