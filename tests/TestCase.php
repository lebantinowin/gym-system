<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (! app()->environment('testing') || DB::getDriverName() !== 'sqlite' || DB::getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Tests require in-memory SQLite. Check phpunit.xml and cached configuration.');
        }
    }
}
