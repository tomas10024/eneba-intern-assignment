<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        // Tests empty the database, so never let them run on another one.
        $database = $app['config']->get('database.connections.pgsql.database');

        if (! str_ends_with((string) $database, '_test')) {
            throw new RuntimeException("Refusing to run tests on the database \"{$database}\".");
        }

        return $app;
    }
}
