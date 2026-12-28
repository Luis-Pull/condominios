<?php

namespace App\Auth\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Auth\Database\Factories\UserFactory;
use App\Registry\Models\Person;
use App\Registry\Models\SiteRole;
use App\Registry\Models\TenantRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

/**
 * An account in a tenant. A person with accounts in two tenants has two users, and both can have the same id
 * and the same email. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements OAuthenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The person of the registry that the account belongs to. A manager or an accountant can have none.
     *
     * @return HasOne<Person, $this>
     */
    public function person(): HasOne
    {
        return $this->hasOne(Person::class);
    }

    /**
     * @return HasMany<SiteRole, $this>
     */
    public function siteRoles(): HasMany
    {
        return $this->hasMany(SiteRole::class);
    }

    /**
     * @return HasMany<TenantRole, $this>
     */
    public function tenantRoles(): HasMany
    {
        return $this->hasMany(TenantRole::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }
}
