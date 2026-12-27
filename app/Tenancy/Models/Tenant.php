<?php

namespace App\Tenancy\Models;

use App\Tenancy\Database\Factories\TenantFactory;
use App\Tenancy\Exceptions\InvalidTenantIdException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

/**
 * A tenant, in the central database. Its id is the one of the path, `/api/tenants/{tenant}`, and to
 * create or delete it also creates or deletes its own database.
 *
 * @property string $id
 * @property string $name
 */
class Tenant extends BaseTenant implements TenantWithDatabase
{
    /** @use HasFactory<TenantFactory> */
    use HasDatabase, HasFactory;

    /**
     * PostgreSQL cuts a longer name without an error: two tenants could get the same database.
     */
    private const int DATABASE_NAME_MAX_LENGTH = 63;

    /**
     * The columns of the table: the package keeps any other attribute in `data`.
     *
     * @return list<string>
     */
    public static function getCustomColumns(): array
    {
        return ['id', 'name', 'created_at', 'updated_at'];
    }

    /**
     * Whether the id has the form of the one of a tenant: it is part of a path and of the name of a database.
     */
    public static function isValidId(string $id): bool
    {
        return preg_match('/\A[a-z0-9][a-z0-9-]{0,62}\z/', $id) === 1;
    }

    protected static function booted(): void
    {
        static::creating(function (Tenant $tenant): void {
            if (! self::isValidId($tenant->id)) {
                throw new InvalidTenantIdException("The id of the tenant [{$tenant->id}] must have at most 63 lowercase letters, digits and hyphens, and not start with a hyphen.");
            }

            $database = (string) $tenant->database()->getName();

            if (strlen($database) > self::DATABASE_NAME_MAX_LENGTH) {
                throw new InvalidTenantIdException("The id of the tenant [{$tenant->id}] is too long: the name of its database [{$database}] has more than 63 characters.");
            }
        });
    }

    protected static function newFactory(): TenantFactory
    {
        return TenantFactory::new();
    }
}
