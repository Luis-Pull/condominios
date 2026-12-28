<?php

use App\Tenancy\Models\Tenant;
use App\Tenancy\TenancyServiceProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Stancl\Tenancy\Exceptions\TenantDatabaseAlreadyExistsException;
use Tests\Concerns\InteractsWithTenants;
use Tests\Concerns\UsesPassportKeys;
use Tests\Support\TenantUser;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

uses(InteractsWithTenants::class, UsesPassportKeys::class);

function tenantDatabaseExists(string $id): bool
{
    $database = (new Tenant(['id' => $id]))->database();

    return $database->manager()->databaseExists((string) $database->getName());
}

it('answers the tenant of the path', function () {
    $acme = Tenant::factory()->create(['id' => 'acme', 'name' => 'Acme']);
    $globex = Tenant::factory()->create(['id' => 'globex', 'name' => 'Globex']);

    foreach ([$acme, $globex] as $tenant) {
        TenantUser::actingAs($tenant);

        getJson('/api/tenants/' . $tenant->id)->assertOk()->assertExactJson([
            'success' => true,
            'message' => null,
            'data'    => ['id' => $tenant->id, 'name' => $tenant->name],
            'errors'  => null,
        ]);
    }
});

it('answers 404 in JSON for a tenant that does not exist, without reporting it', function (string $id) {
    Exceptions::fake();

    get('/api/tenants/' . $id)->assertNotFound()->assertExactJson([
        'success' => false,
        'message' => 'Tenant not found.',
        'data'    => null,
        'errors'  => null,
    ]);

    Exceptions::assertNothingReported();
})->with([
    'unknown'               => 'nobody',
    'uppercase'             => 'ACME',
    'underscore'            => 'ac_me',
    'hyphen at the start'   => '-acme',
    'null byte'             => 'acme%00',
    'line break at the end' => 'acme%0A',
    '64 characters'         => str_repeat('a', 64),
]);

it('starts every request in the central database', function () {
    TenantUser::actingAs(Tenant::factory()->create(['id' => 'acme']));

    getJson('/api/tenants/acme')->assertOk();
    expect(tenant('id'))->toBe('acme');

    getJson('/api/health')->assertOk();
    expect(tenant())->toBeNull()
        ->and(DB::getDefaultConnection())->toBe(config('tenancy.database.central_connection'));
});

it('creates the database of a tenant with it and deletes it with it', function () {
    $tenant = Tenant::factory()->create(['id' => 'acme']);

    expect(tenantDatabaseExists('acme'))->toBeTrue();

    $tenant->delete();

    expect(tenantDatabaseExists('acme'))->toBeFalse();
});

it('leaves no tenant when its database cannot be created', function () {
    $prefix = config()->string('tenancy.database.prefix');
    // SQLite has no folder for this name, and the quote breaks the statement of PostgreSQL.
    config(['tenancy.database.prefix' => 'missing"/']);

    expect(fn () => Tenant::factory()->create(['id' => 'acme']))->toThrow(Exception::class, 'missing"/acme')
        ->and(Tenant::query()->count())->toBe(0)
        ->and(tenant())->toBeNull();

    config(['tenancy.database.prefix' => $prefix]);
    Tenant::factory()->create(['id' => 'acme']);

    expect(tenantDatabaseExists('acme'))->toBeTrue();
});

it('leaves no tenant when its database already exists, and keeps that database', function () {
    $owner = new Tenant(['id' => 'acme']);
    $manager = $owner->database()->manager();
    $manager->createDatabase($owner);

    try {
        expect(fn () => Tenant::factory()->create(['id' => 'acme']))->toThrow(TenantDatabaseAlreadyExistsException::class)
            ->and(Tenant::query()->count())->toBe(0)
            ->and(tenantDatabaseExists('acme'))->toBeTrue();
    } finally {
        $manager->deleteDatabase($owner);
    }
});

it('leaves no tenant and no database when a migration of the tenant fails', function () {
    $migrations = storage_path('framework/testing/migrations-' . getmypid());
    $paths = config()->array('tenancy.migration_parameters.--path');

    File::ensureDirectoryExists($migrations);
    File::put($migrations . '/2026_01_01_000000_create_broken_table.php', <<<'PHP'
        <?php

        return new class extends Illuminate\Database\Migrations\Migration
        {
            public function up(): void
            {
                Illuminate\Support\Facades\Schema::create('broken', fn ($table) => $table->id());

                throw new RuntimeException('The migration is broken.');
            }
        };
        PHP);
    config(['tenancy.migration_parameters.--path' => [$migrations]]);

    try {
        expect(fn () => Tenant::factory()->create(['id' => 'acme']))->toThrow(RuntimeException::class, 'The migration is broken.');
    } finally {
        File::deleteDirectory($migrations);
    }

    expect(tenant())->toBeNull()
        ->and(DB::getDefaultConnection())->toBe(config('tenancy.database.central_connection'))
        ->and(Tenant::query()->count())->toBe(0)
        ->and(tenantDatabaseExists('acme'))->toBeFalse();

    config(['tenancy.migration_parameters.--path' => $paths]);
    TenantUser::actingAs(Tenant::factory()->create(['id' => 'acme']));

    getJson('/api/tenants/acme')->assertOk();
});

it('rejects the id of a tenant that cannot name its path and its database', function (string $id) {
    expect(fn () => Tenant::factory()->create(['id' => $id]))->toThrow(InvalidArgumentException::class)
        ->and(Tenant::query()->count())->toBe(0);
})->with([
    'uppercase'             => 'Acme',
    'underscore'            => 'ac_me',
    'hyphen at the start'   => '-acme',
    'quote'                 => 'ac"me',
    'line break at the end' => "acme\n",
    'space'                 => ' ',
    '64 characters'         => str_repeat('a', 64),
]);

it('accepts an id only while the name of its database fits in PostgreSQL', function () {
    $longest = 63 - strlen(config()->string('tenancy.database.prefix'));

    Tenant::factory()->create(['id' => str_repeat('a', $longest)]);

    expect(fn () => Tenant::factory()->create(['id' => str_repeat('a', $longest + 1)]))
        ->toThrow(InvalidArgumentException::class, 'has more than 63 characters');
});

it('runs each tenant in its own database, without the tables of the central one', function () {
    $databases = Tenant::factory()->count(2)->create()->map(
        fn (Tenant $tenant): mixed => $tenant->run(function (): string {
            expect(Schema::hasTable('migrations'))->toBeTrue()
                ->and(Schema::hasTable('sessions'))->toBeFalse()
                ->and(Schema::hasTable('tenants'))->toBeFalse();

            return DB::connection()->getDatabaseName();
        }),
    );

    expect($databases->unique())->toHaveCount(2)
        ->and(Schema::hasTable('sessions'))->toBeTrue();
});

it('migrates the tenant folder of every module in the database of a tenant', function () {
    $modules = storage_path('framework/testing/modules-' . getmypid());

    foreach (['Billing' => 'BIL_periods', 'Registry' => 'REG_units'] as $module => $table) {
        File::ensureDirectoryExists("{$modules}/{$module}/Database/Migrations/Tenant");
        File::put("{$modules}/{$module}/Database/Migrations/Tenant/2026_01_01_000000_create_{$table}_table.php", <<<PHP
            <?php

            return new class extends Illuminate\Database\Migrations\Migration
            {
                public function up(): void
                {
                    Illuminate\Support\Facades\Schema::create('{$table}', fn (\$table) => \$table->id());
                }
            };
            PHP);
    }

    /** @var list<string> $paths */
    $paths = config()->array('tenancy.migration_parameters.--path');
    config(['tenancy.migration_parameters.--path' => str_replace(base_path('app'), $modules, $paths)]);

    try {
        $tenant = Tenant::factory()->create();
    } finally {
        File::deleteDirectory($modules);
    }

    expect($tenant->run(fn (): bool => Schema::hasTable('BIL_periods') && Schema::hasTable('REG_units')))->toBeTrue()
        ->and(Schema::hasTable('BIL_periods'))->toBeFalse();
});

it('gives each tenant its own database when the central connection is set with a URL', function () {
    $connection = 'database.connections.' . config()->string('tenancy.database.central_connection');
    config([$connection . '.url' => config()->string($connection . '.driver') . '://host/from_url']);

    (new TenancyServiceProvider(app()))->boot();

    $settings = (new Tenant(['id' => 'acme']))->database()->connection();

    expect(config($connection . '.database'))->toEndWith('from_url')
        ->and($settings)->not->toHaveKey('url')
        ->and($settings['database'])->toEndWith('_acme');
});

it('names the database of a tenant with the prefix of the application', function () {
    /** @var array{database: array{prefix: string}} $config */
    $config = require config_path('tenancy.php');

    expect($config['database']['prefix'])->toBe('condominios_tenant_');
});
