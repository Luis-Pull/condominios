<?php

use App\Tenancy\Models\Tenant;
use Stancl\Tenancy\Bootstrappers\DatabaseTenancyBootstrapper;
use Stancl\Tenancy\Bootstrappers\QueueTenancyBootstrapper;
use Stancl\Tenancy\TenantDatabaseManagers\MySQLDatabaseManager;
use Stancl\Tenancy\TenantDatabaseManagers\PostgreSQLDatabaseManager;
use Stancl\Tenancy\TenantDatabaseManagers\SQLiteDatabaseManager;
use Stancl\Tenancy\UUIDGenerator;

return [

    'tenant_model' => Tenant::class,

    /*
    | The id of a tenant that is created without one.
    */

    'id_generator' => UUIDGenerator::class,

    /*
    |--------------------------------------------------------------------------
    | Bootstrappers
    |--------------------------------------------------------------------------
    |
    | What changes to the tenant of the request. A job that is dispatched for a
    | tenant also runs in that tenant.
    |
    | Three bootstrappers of the package are left out:
    |
    | - Cache: it needs a store with tags, and the store "database" has none. The
    |   cache is shared, so a key with data of a tenant must include its id.
    | - Filesystem: the application stores no files of a tenant.
    | - Redis: the application does not use Redis directly.
    |
    | The sessions, the cache, the queue and the features of Pennant have their
    | tables only in the central database: the file of each one names the central
    | connection, because the default one is the tenant's inside a tenant.
    |
    */

    'bootstrappers' => [
        DatabaseTenancyBootstrapper::class,
        QueueTenancyBootstrapper::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Databases
    |--------------------------------------------------------------------------
    |
    | Each tenant has its own database, named prefix + id + suffix, with the
    | settings of the central connection. In SQLite it is a file in the folder
    | "database", which database/.gitignore leaves out by this prefix.
    |
    */

    'database' => [
        'central_connection' => env('DB_CONNECTION', 'sqlite'),

        'template_tenant_connection' => null,

        'prefix' => 'condominios_tenant_',
        'suffix' => '',

        'managers' => [
            'sqlite'  => SQLiteDatabaseManager::class,
            'mysql'   => MySQLDatabaseManager::class,
            'mariadb' => MySQLDatabaseManager::class,
            'pgsql'   => PostgreSQLDatabaseManager::class,
        ],
    ],

    'features' => [],

    /*
    | The routes of the package serve the files of a tenant, found by its domain.
    */

    'routes' => false,

    /*
    | The parameters of the command tenants:migrate. The path is a pattern: the
    | folder of the tables of a tenant of every module, in the order of the dates
    | of the migrations. It must never be empty: the command would then create the
    | tables of the central database in the one of the tenant.
    */

    'migration_parameters' => [
        '--force'    => true,
        '--path'     => [base_path('app/*/Database/Migrations/Tenant')],
        '--realpath' => true,
    ],

    /*
    | The parameters of the command tenants:seed.
    */

    'seeder_parameters' => [
        '--class' => 'DatabaseSeeder',
    ],

];
