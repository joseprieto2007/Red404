<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $connection = DB::connection();
        if ($connection->getDriverName() === 'sqlite' && $connection->getDatabaseName() === ':memory:') {
            return;
        }

        if ($connection->getDriverName() === 'mysql' && env('RED404_TEST_MYSQL') === '1'
            && in_array($connection->getDatabaseName(), ['red404_ci', 'red404_disposable'], true)
            && $connection->selectOne('select database() as connection_database')?->connection_database === $connection->getDatabaseName()) {
            return;
        }

        throw new RuntimeException('RefreshDatabase requires in-memory SQLite or an explicitly enabled disposable Red404 MySQL database.');
    }
}
