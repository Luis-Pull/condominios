<?php

namespace Tests\Concerns;

use App\Tenancy\Models\Tenant;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * For a test that creates tenants: each one gets a real database, which is dropped after the test.
 *
 * It replaces RefreshDatabase, whose transaction does not let PostgreSQL create a database. It
 * migrates the central database for each test, because the one in memory of SQLite lasts one test.
 */
trait InteractsWithTenants
{
    use DatabaseMigrations;

    /**
     * Register the clean-up before the one of DatabaseMigrations, which drops the table of the tenants.
     */
    protected function beforeRefreshingDatabase(): void
    {
        $this->beforeApplicationDestroyed(fn () => $this->dropTenantDatabases());
    }

    /**
     * Give the databases of this run a name of their own, so they never are the ones of the application.
     */
    protected function afterRefreshingDatabase(): void
    {
        config(['tenancy.database.prefix' => 'condominios_test_' . getmypid() . '_']);

        // In SQLite the database of a tenant is a file in this folder.
        File::ensureDirectoryExists($this->tenantDatabasesPath());
        app()->useDatabasePath($this->tenantDatabasesPath());
    }

    private function dropTenantDatabases(): void
    {
        tenancy()->end();
        $failure = null;

        try {
            foreach (Tenant::all() as $tenant) {
                try {
                    $tenant->delete();
                } catch (Throwable $exception) {
                    $failure ??= $exception;
                }
            }
        } finally {
            app()->useDatabasePath(base_path('database'));
            File::deleteDirectory($this->tenantDatabasesPath());
        }

        if ($failure !== null) {
            throw $failure;
        }
    }

    private function tenantDatabasesPath(): string
    {
        return storage_path('framework/testing/tenants-' . getmypid());
    }
}
