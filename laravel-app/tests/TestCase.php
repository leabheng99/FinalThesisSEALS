<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Safety net: tests use RefreshDatabase, which drops every table.
     * Refuse to run against anything except the in-memory SQLite database.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $default = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$default}.database");

        // In-memory SQLite (phpunit.xml), or a dedicated MySQL database whose name ends in "_testing"
        // (phpunit.mysql.xml) to catch MySQL-only problems. Never the real database.
        $sqliteMemory = $default === 'sqlite' && $database === ':memory:';
        $mysqlTesting = $default === 'mysql' && is_string($database) && str_ends_with($database, '_testing');
        if (!$sqliteMemory && !$mysqlTesting) {
            throw new RuntimeException(
                "Refusing to run tests against [{$default}:{$database}]. Use in-memory SQLite (phpunit.xml) or a *_testing MySQL database (phpunit.mysql.xml)."
            );
        }

        return $app;
    }

    /** Id of a built-in role (super_admin, branch_admin, registrar, accountant, teacher, staff). */
    protected function roleId(string $slug): int
    {
        return (int) \App\Models\Role::where('slug', $slug)->value('id');
    }
}
