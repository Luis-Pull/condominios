<?php

namespace App\OrgUnits\Models;

use App\OrgUnits\Database\Factories\SiteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A condominium that the tenant manages. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property string $name
 * @property string $slug
 */
class Site extends Model
{
    /** @use HasFactory<SiteFactory> */
    use HasFactory;

    protected $table = 'ORG_sites';

    protected $fillable = ['name', 'slug'];

    /**
     * @return HasMany<Department, $this>
     */
    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    protected static function newFactory(): SiteFactory
    {
        return SiteFactory::new();
    }
}
