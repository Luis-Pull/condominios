<?php

namespace App\Registry\Models;

use App\OrgUnits\Models\Site;
use App\Registry\Database\Factories\UnitHolderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * What a person is of a unit, from one date to another. The one who lives there and pays rent is a `renter`,
 * because a tenant is the company that manages the condominiums. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property int $unit_id
 * @property int $person_id
 * @property string $role
 * @property Carbon $starts_on
 * @property Carbon|null $ends_on
 * @property bool $is_billing_contact
 */
class UnitHolder extends Model
{
    public const string ROLE_OWNER = 'owner';

    public const string ROLE_RENTER = 'renter';

    public const string ROLE_OCCUPANT = 'occupant';

    /** @use HasFactory<UnitHolderFactory> */
    use HasFactory;

    protected $table = 'REG_unit_holders';

    protected $fillable = ['role', 'starts_on', 'ends_on', 'is_billing_contact'];

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return BelongsTo<Person, $this>
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on'          => 'date',
            'ends_on'            => 'date',
            'is_billing_contact' => 'boolean',
        ];
    }

    protected static function newFactory(): UnitHolderFactory
    {
        return UnitHolderFactory::new();
    }
}
