<?php

namespace App\OrgUnits\Database\Seeders;

use App\Auth\Models\User;
use App\OrgUnits\Models\Site;
use App\Registry\Models\SiteRole;
use App\Registry\Models\TenantRole;
use App\Registry\Models\Unit;
use App\Registry\Models\UnitHolder;
use App\Tenancy\Models\Tenant;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Creates a demo tenant with two sites and their departments, a manager, and a member of the committee and an
 * owner of one of the sites, only outside production. To run it again creates what is missing, and does not
 * change what exists.
 *
 * DatabaseSeeder must not call it: it silences the events of the models, and the one of the tenant
 * creates its database.
 */
class DemoTenantSeeder extends Seeder
{
    private const string TENANT_ID = 'demo';

    private const string MANAGER_EMAIL = 'manager@example.com';

    private const string COMMITTEE_EMAIL = 'committee@example.com';

    private const string OWNER_EMAIL = 'owner@example.com';

    /**
     * The one of every demo user. It is public: the demo tenant has no data of a real person.
     */
    private const string PASSWORD = 'password';

    /**
     * The site of the member of the committee and of the owner, who do not enter the other one.
     */
    private const string RESIDENTS_SITE = 'los-olivos';

    private const string OWNER_UNIT = 'A-101';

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

                $site = Site::query()->where('slug', self::RESIDENTS_SITE)->sole();
                $this->seedCommitteeMember($site);
                $this->seedOwner($site);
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
        $this->user(self::MANAGER_EMAIL, 'Demo Manager')
            ->tenantRoles()->firstOrCreate(['role' => TenantRole::ROLE_MANAGER], ['starts_on' => TenantRole::startDateInForceNow()]);
    }

    private function seedCommitteeMember(Site $site): void
    {
        $roles = $this->user(self::COMMITTEE_EMAIL, 'Demo Committee Member')->siteRoles();

        if ($roles->clone()->where('site_id', $site->id)->where('role', SiteRole::ROLE_COMMITTEE)->doesntExist()) {
            $roles->make(['role' => SiteRole::ROLE_COMMITTEE, 'starts_on' => TenantRole::startDateInForceNow()])
                ->site()->associate($site)
                ->save();
        }
    }

    /**
     * What was deleted from the registry stays deleted: its unique keys do not let it be created again.
     */
    private function seedOwner(Site $site): void
    {
        $person = $this->user(self::OWNER_EMAIL, 'Demo Owner')
            ->person()->withTrashed()->firstOrCreate([], ['name' => 'Demo Owner', 'email' => self::OWNER_EMAIL]);
        $unit = $this->ownerUnit($site);

        if ($person->unitHolders()->where('unit_id', $unit->id)->where('role', UnitHolder::ROLE_OWNER)->doesntExist()) {
            $holder = $person->unitHolders()->make([
                'role'               => UnitHolder::ROLE_OWNER,
                'starts_on'          => TenantRole::startDateInForceNow(),
                'is_billing_contact' => true,
            ]);
            $holder->site()->associate($site);
            $holder->unit()->associate($unit);
            $holder->save();
        }
    }

    private function ownerUnit(Site $site): Unit
    {
        $unit = Unit::query()->withTrashed()->where('site_id', $site->id)->where('code', self::OWNER_UNIT)->first();

        if ($unit === null) {
            $unit = new Unit(['code' => self::OWNER_UNIT, 'type' => Unit::TYPE_APARTMENT, 'status' => Unit::STATUS_ACTIVE]);
            $unit->site()->associate($site);
            $unit->save();
        }

        return $unit;
    }

    private function user(string $email, string $name): User
    {
        return User::query()->firstOrCreate(['email' => $email], ['name' => $name, 'password' => self::PASSWORD]);
    }
}
