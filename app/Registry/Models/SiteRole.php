<?php

namespace App\Registry\Models;

use App\Auth\Models\User;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Registry\Database\Factories\SiteRoleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A role of a user in a condominium, from one date to another, in one of its internal areas or in all of it.
 * The owners and renters are not here: they are the holders of a unit. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property int $user_id
 * @property int|null $department_id
 * @property string $role
 * @property Carbon $starts_on
 * @property Carbon|null $ends_on
 */
class SiteRole extends Model
{
    public const string ROLE_ADMINISTRATOR = 'administrator';

    public const string ROLE_ACCOUNTANT = 'accountant';

    public const string ROLE_TREASURER = 'treasurer';

    public const string ROLE_COMMITTEE = 'committee';

    public const string ROLE_CARETAKER = 'caretaker';

    public const string ROLE_STAFF = 'staff';

    /** @use HasFactory<SiteRoleFactory> */
    use HasFactory;

    protected $table = 'REG_site_roles';

    protected $fillable = ['role', 'starts_on', 'ends_on'];

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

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

    protected static function newFactory(): SiteRoleFactory
    {
        return SiteRoleFactory::new();
    }
}
