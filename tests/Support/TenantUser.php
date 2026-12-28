<?php

namespace Tests\Support;

use App\Auth\Models\User;
use App\Registry\Models\TenantRole;
use App\Tenancy\Models\Tenant;
use Laravel\Passport\Passport;

/**
 * The user of a test that calls the routes of a tenant, which require one. The test also uses
 * Tests\Concerns\UsesPassportKeys.
 */
final class TenantUser
{
    /**
     * Create a user in the tenant and send the next requests as that user, who has no role: the routes that
     * require one answer 403.
     */
    public static function actingAs(Tenant $tenant): User
    {
        // The database fills in the tenant_id, so a user that was just created does not have it yet.
        $user = $tenant->run(fn (): User => User::factory()->create()->refresh());

        Passport::actingAs($user);

        return $user;
    }

    /**
     * Create a manager of the tenant, who may do everything in it, and send the next requests as that user.
     */
    public static function actingAsManager(Tenant $tenant): User
    {
        $user = self::actingAs($tenant);
        $tenant->run(fn (): TenantRole => TenantRole::factory()->for($user)->create());

        return $user;
    }
}
