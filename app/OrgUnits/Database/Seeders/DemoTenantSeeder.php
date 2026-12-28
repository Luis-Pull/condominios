<?php

namespace App\OrgUnits\Database\Seeders;

use App\Auth\Models\User;
use App\OrgUnits\Models\Site;
use App\Registry\Models\TenantRole;
use App\Tenancy\Models\Tenant;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Creates a demo tenant with two sites, their departments and a manager, only outside production. To run it
 * again creates what is missing, and does not change what exists.
 *
 * DatabaseSeeder must not call it: it silences the events of the models, and the one of the tenant
 * creates its database.
 */
class DemoTenantSeeder extends Seeder
{
    private const string TENANT_ID = 'demo';

    private const string MANAGER_EMAIL = 'manager@example.com';

    /**
     * It is public: the demo tenant has no data of a real person.
     */
    private const string MANAGER_PASSWORD = 'password';

    /**
     * The names of the sites, by slug.
     */
    private const array SITES = [
        'los-olivos' => 'Los Olivos',
        'los-aromos' => 'Los Aromos',
    ];

    /**
     * The names of the departments of each site, by slug.
     */
    private const array DEPARTMENTS = [
        'finance'     => 'Finance',
        'accounting'  => 'Accounting',
        'maintenance' => 'Maintenance',
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('The demo tenant cannot be created in production.');
        }

        Tenant::query()
            ->firstOrCreate(['id' => self::TENANT_ID], ['name' => 'Demo'])
            ->run(function (): void {
                $this->seedSites();
                $this->seedManager();
            });
    }

    private function seedSites(): void
    {
        foreach (self::SITES as $siteSlug => $siteName) {
            $site = Site::query()->firstOrCreate(['slug' => $siteSlug], ['name' => $siteName]);

            foreach (self::DEPARTMENTS as $slug => $name) {
                $site->departments()->firstOrCreate(['slug' => $slug], ['name' => $name]);
            }
        }
    }

    private function seedManager(): void
    {
        User::query()
            ->firstOrCreate(['email' => self::MANAGER_EMAIL], ['name' => 'Demo Manager', 'password' => self::MANAGER_PASSWORD])
            ->tenantRoles()->firstOrCreate(['role' => TenantRole::ROLE_MANAGER], ['starts_on' => TenantRole::startDateInForceNow()]);
    }
}
