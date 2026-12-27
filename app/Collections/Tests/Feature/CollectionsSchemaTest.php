<?php

use App\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithTenants;
use Tests\Support\TenantSchema;

uses(InteractsWithTenants::class);

it('creates the tables in the database of the tenant, not in the central one', function () {
    /** @var array<string, array<string, array<string, string>>> $schema */
    $schema = require __DIR__ . '/../Fixtures/schema.php';

    $central = TenantSchema::tables('COL_');
    $tenant = Tenant::factory()->create()->run(fn (): array => TenantSchema::tables('COL_'));

    expect($central)->toBeEmpty()
        ->and($tenant)->toEqualCanonicalizing(array_keys($schema));
});

it('creates in PostgreSQL the columns, constraints and indexes of the design', function () {
    /** @var array<string, array<string, array<string, string>>> $schema */
    $schema = require __DIR__ . '/../Fixtures/schema.php';

    $created = Tenant::factory()->create(['id' => 't1'])->run(fn (): array => TenantSchema::describe(array_keys($schema)));

    expect($created)->toBe($schema);
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'It reads the catalog of PostgreSQL.');
