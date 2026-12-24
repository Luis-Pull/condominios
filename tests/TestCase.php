<?php

namespace Tests;

use Illuminate\Database\Capsule\Manager;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    private static bool $dropsMemoryDatabase = false;

    /**
     * @return array<class-string, class-string>
     */
    protected function setUpTraits(): array
    {
        $this->dropMemoryDatabaseOfPostgres();

        return parent::setUpTraits();
    }

    /**
     * Drop the database ":memory:" at the end of the run, when it is one of PostgreSQL.
     *
     * phpunit.xml gives that name for SQLite. With only DB_CONNECTION=pgsql, "migrate" creates a real
     * database with it. A database that DB_DATABASE names is never dropped.
     */
    private function dropMemoryDatabaseOfPostgres(): void
    {
        /** @var array{driver: string, database: string} $connection */
        $connection = config()->array('database.connections.' . config()->string('database.default'));

        if (self::$dropsMemoryDatabase || $connection['driver'] !== 'pgsql' || $connection['database'] !== ':memory:') {
            return;
        }

        self::$dropsMemoryDatabase = true;

        register_shutdown_function(static function () use ($connection): void {
            // RefreshDatabase keeps the connection open for its next test, and PostgreSQL does not drop a database in use.
            RefreshDatabaseState::$inMemoryConnections = [];

            $manager = new Manager;
            $manager->addConnection([...$connection, 'database' => 'postgres']);
            $manager->getConnection()->getSchemaBuilder()->dropDatabaseIfExists(':memory:');
        });
    }
}
