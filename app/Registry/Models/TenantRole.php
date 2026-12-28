<?php

namespace App\Registry\Models;

use App\Auth\Models\User;
use App\Registry\Database\Factories\TenantRoleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A role of a user in the tenant, from one date to another: it is valid in all its condominiums, also in the
 * ones that are created later. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $user_id
 * @property string $role
 * @property Carbon $starts_on
 * @property Carbon|null $ends_on
 */
class TenantRole extends Model
{
    public const string ROLE_MANAGER = 'manager';

    /** @use HasFactory<TenantRoleFactory> */
    use HasFactory;

    protected $table = 'REG_tenant_roles';

    protected $fillable = ['role', 'starts_on', 'ends_on'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on'   => 'date',
        ];
    }

    protected static function newFactory(): TenantRoleFactory
    {
        return TenantRoleFactory::new();
    }
}
