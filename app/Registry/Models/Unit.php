<?php

namespace App\Registry\Models;

use App\OrgUnits\Models\Site;
use App\Registry\Database\Factories\UnitFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\QueryException;

/**
 * A private place of a condominium: an apartment, a parking space, a storage room, a shop. Only a parking space or
 * a storage room can name its main unit. The database fills in its `tenant_id`.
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

    public const array TYPES = [
        self::TYPE_APARTMENT,
        self::TYPE_PARKING,
        self::TYPE_STORAGE,
        self::TYPE_COMMERCIAL,
        self::TYPE_OTHER,
    ];

    /** The types of the units that can have a main unit. */
    public const array ACCESSORY_TYPES = [self::TYPE_PARKING, self::TYPE_STORAGE];

    public const string STATUS_ACTIVE = 'active';

    public const string STATUS_INACTIVE = 'inactive';

    public const array STATUSES = [self::STATUS_ACTIVE, self::STATUS_INACTIVE];

    /** @use HasFactory<UnitFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'REG_units';

    protected $fillable = ['building_id', 'parent_unit_id', 'code', 'type', 'floor', 'status'];

    protected $attributes = ['status' => self::STATUS_ACTIVE];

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

    /**
     * Whether a record of any module names the unit, like a holder, a statement or an accessory unit. The soft delete
     * does not ask the foreign keys, so this asks them with a real one that is always undone. An accessory unit that
     * is deleted does not count.
     */
    public function isInUse(): bool
    {
        $connection = $this->getConnection();
        $connection->beginTransaction();

        try {
            $this->accessoryUnits()->onlyTrashed()->update(['parent_unit_id' => null]);
            self::query()->whereKey($this->id)->forceDelete();

            return false;
        } catch (QueryException $exception) {
            if (in_array($exception->getCode(), ['23000', '23001', '23503'], true)) {
                return true;
            }

            throw $exception;
        } finally {
            $connection->rollBack();
        }
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'building_id'    => 'integer',
            'parent_unit_id' => 'integer',
        ];
    }

    protected static function newFactory(): UnitFactory
    {
        return UnitFactory::new();
    }
}
