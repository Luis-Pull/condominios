<?php

namespace Tests\Support;

use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What a test of a module needs to compare its tables with the adopted design of the database, which each
 * module has in `Tests/Fixtures/schema.php`.
 */
final class TenantSchema
{
    /**
     * The tables of a module in the current database.
     *
     * @return list<string>
     */
    public static function tables(string $prefix): array
    {
        return array_values(array_filter(
            Schema::getTableListing(schemaQualified: false),
            fn (string $table): bool => str_starts_with($table, $prefix),
        ));
    }

    /**
     * The columns, constraints and indexes of some tables, as the catalog of PostgreSQL describes them.
     *
     * @param  list<string>  $tables
     * @return array<string, array<string, array<array-key, mixed>>>
     */
    public static function describe(array $tables): array
    {
        return array_map(fn (string $table): array => [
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
        ], array_combine($tables, $tables));
    }
}
