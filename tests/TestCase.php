<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /**
     * Runs after the application (and its config) is created, but before
     * RefreshDatabase and the other testing traits execute.
     */
    protected function setUpTraits()
    {
        $this->refuseToRunAgainstARealDatabase();

        return parent::setUpTraits();
    }

    /**
     * Feature tests refresh the database (every table is dropped). Running
     * them with a production .env would erase the business's records, so the
     * suite stops unless it is pointed at a disposable database.
     */
    private function refuseToRunAgainstARealDatabase(): void
    {
        $connection = config('database.default');
        $database = (string) config("database.connections.{$connection}.database");
        $isDisposable = $database === ':memory:' || str_ends_with($database, '_testing');

        if (! $isDisposable) {
            throw new RuntimeException(
                "Refusing to run tests against database \"{$database}\". "
                .'Tests erase all data: use a dedicated database whose name ends in "_testing" (see phpunit.xml).'
            );
        }
    }
}
