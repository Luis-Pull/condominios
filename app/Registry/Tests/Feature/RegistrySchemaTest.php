<?php

use App\Tenancy\Models\Tenant;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\InteractsWithTenants;

uses(InteractsWithTenants::class);

it('creates the tables in the database of the tenant, not in the central one', function () {
    /** @var array<string, array<string, array<string, string>>> $schema */
    $schema = require __DIR__ . '/../Fixtures/schema.php';

    $registryTables = fn (): array => array_values(array_filter(
        Schema::getTableListing(schemaQualified: false),
        fn (string $table): bool => str_starts_with($table, 'REG_'),
    ));

    $central = $registryTables();
    $tenant = Tenant::factory()->create()->run($registryTables);

    expect($central)->toBeEmpty()
        ->and($tenant)->toEqualCanonicalizing(array_keys($schema));
});

it('creates in PostgreSQL the columns, constraints and indexes of the design', function () {
    /** @var array<string, array<string, array<string, string>>> $schema */
    $schema = require __DIR__ . '/../Fixtures/schema.php';

    $created = Tenant::factory()->create(['id' => 't1'])->run(fn (): array => array_map(fn (string $table): array => [
        'columns' => DB::table('pg_attribute as a')
            ->leftJoin('pg_attrdef as d', fn (JoinClause $join) => $join->on('d.adrelid', 'a.attrelid')->on('d.adnum', 'a.attnum'))
            ->whereRaw('a.attrelid = ?::regclass AND a.attnum > 0 AND NOT a.attisdropped', ["\"{$table}\""])
            ->orderBy('a.attnum')
            ->selectRaw("a.attname, format_type(a.atttypid, a.atttypmod) || CASE WHEN a.attnotnull THEN ' not null' ELSE '' END || COALESCE(' default ' || pg_get_expr(d.adbin, d.adrelid), '') AS definition")
            ->pluck('definition', 'attname')
            ->all(),
        // PostgreSQL 18 also lists each NOT NULL as a constraint: the columns already have it.
        'constraints' => DB::table('pg_constraint')
            ->whereRaw("conrelid = ?::regclass AND contype <> 'n'", ["\"{$table}\""])
            ->orderByRaw('conname COLLATE "C"')
            ->selectRaw('conname, pg_get_constraintdef(oid) AS definition')
            ->pluck('definition', 'conname')
            ->all(),
        'indexes' => DB::table('pg_index as i')
            ->join('pg_class as c', 'c.oid', '=', 'i.indexrelid')
            ->whereRaw('i.indrelid = ?::regclass', ["\"{$table}\""])
            ->whereRaw('NOT EXISTS (SELECT FROM pg_constraint WHERE conindid = i.indexrelid AND conrelid = i.indrelid)')
            ->orderByRaw('c.relname COLLATE "C"')
            ->selectRaw('c.relname, pg_get_indexdef(i.indexrelid) AS definition')
            ->pluck('definition', 'relname')
            ->all(),
    ], array_combine(array_keys($schema), array_keys($schema))));

    expect($created)->toBe($schema);
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'It reads the catalog of PostgreSQL.');
