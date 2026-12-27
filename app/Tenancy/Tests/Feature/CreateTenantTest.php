<?php

use App\Tenancy\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\Concerns\InteractsWithTenants;

use function Pest\Laravel\assertDatabaseCount;

uses(InteractsWithTenants::class);

it('creates a tenant with its migrated database', function () {
    // Artisan::output() has the output of tenants:migrate, which runs inside this command.
    $output = new BufferedOutput;
    $exitCode = Artisan::call('tenants:create', ['id' => 'acme', 'name' => 'Acme'], $output);

    expect($exitCode)->toBe(Command::SUCCESS)
        ->and($output->fetch())->toContain('Tenant [acme] created.');

    $tenant = Tenant::query()->sole();

    expect($tenant->id)->toBe('acme')
        ->and($tenant->name)->toBe('Acme')
        ->and($tenant->run(fn (): bool => Schema::hasTable('migrations')))->toBeTrue();
});

it('fails for the id of a tenant that exists, and keeps that tenant', function () {
    Tenant::factory()->create(['id' => 'acme', 'name' => 'Acme']);

    $exitCode = Artisan::call('tenants:create', ['id' => 'acme', 'name' => 'Other']);

    expect($exitCode)->toBe(Command::FAILURE)
        ->and(Artisan::output())->toContain('The tenant [acme] already exists.');

    $tenant = Tenant::query()->sole();

    expect($tenant->name)->toBe('Acme')
        ->and($tenant->run(fn (): bool => Schema::hasTable('migrations')))->toBeTrue();
});

it('fails for an id that no tenant can have', function (string $id, string $message) {
    $exitCode = Artisan::call('tenants:create', ['id' => $id, 'name' => 'Acme']);

    expect($exitCode)->toBe(Command::FAILURE)
        ->and(Artisan::output())->toContain($message);

    assertDatabaseCount('tenants', 0);
})->with([
    'empty'                               => ['', 'The id of the tenant [] must have at most 63 lowercase letters, digits and hyphens'],
    'zero'                                => ['0', 'The id of the tenant [0] must have at most 63 lowercase letters, digits and hyphens'],
    'uppercase'                           => ['Acme', 'The id of the tenant [Acme] must have at most 63 lowercase letters, digits and hyphens'],
    'null byte'                           => ["ac\0me", 'must have at most 63 lowercase letters, digits and hyphens'],
    'too long for the name of a database' => [str_repeat('a', 63), 'has more than 63 characters'],
]);

it('fails when the database of the tenant already exists, and keeps that database', function () {
    $owner = new Tenant(['id' => 'acme']);
    $manager = $owner->database()->manager();
    $database = (string) $owner->database()->getName();
    $manager->createDatabase($owner);

    try {
        $exitCode = Artisan::call('tenants:create', ['id' => 'acme', 'name' => 'Acme']);

        expect($exitCode)->toBe(Command::FAILURE)
            ->and(Artisan::output())->toContain("Database {$database} already exists.");

        assertDatabaseCount('tenants', 0);
        expect($manager->databaseExists($database))->toBeTrue();
    } finally {
        $manager->deleteDatabase($owner);
    }
});

it('fails for a name that the tenant cannot have', function (string $name, string $message) {
    $exitCode = Artisan::call('tenants:create', ['id' => 'acme', 'name' => $name]);

    expect($exitCode)->toBe(Command::FAILURE)
        ->and(Artisan::output())->toContain($message);

    assertDatabaseCount('tenants', 0);
})->with([
    'blank'          => [' ', 'The name field is required.'],
    '256 characters' => [str_repeat('a', 256), 'The name field must not be greater than 255 characters.'],
]);
