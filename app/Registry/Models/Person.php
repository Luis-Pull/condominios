<?php

namespace App\Registry\Models;

use App\Auth\Models\User;
use App\Registry\Database\Factories\PersonFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A person or a company of the registry: an owner, an occupant, who pays. It is of the tenant, so it can have
 * units in several of its condominiums. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int|null $user_id The account of the person, which has none until it is invited
 * @property string $name
 * @property string|null $document_number
 * @property string|null $email
 * @property string|null $phone
 */
class Person extends Model
{
    /** @use HasFactory<PersonFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'REG_people';

    protected $fillable = ['name', 'document_number', 'email', 'phone'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<UnitHolder, $this>
     */
    public function unitHolders(): HasMany
    {
        return $this->hasMany(UnitHolder::class);
    }

    protected static function newFactory(): PersonFactory
    {
        return PersonFactory::new();
    }
}
