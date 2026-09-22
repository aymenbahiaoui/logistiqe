<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;

abstract class TestCase extends BaseTestCase
{
    /**
     * With DB_DATABASE=:memory: (see phpunit.xml), RefreshDatabase keeps the
     * same SQLite connection alive across tests instead of tearing the app
     * down between them, so the `array` cache driver's singleton ArrayStore
     * (and the unique-job locks ShouldBeUniqueUntilProcessing writes into
     * its instance-level $locks array — see vendor Illuminate\Cache\ArrayLock)
     * can survive from one test into the next. RefreshDatabase resets
     * auto-increment ids back to the same small numbers every test, so two
     * unrelated tests both creating "company 1 / product 1" compute an
     * identical uniqueId() and can collide on a stale lock, silently
     * no-op'ing a later dispatch(). Flushing here gives every test a clean
     * lock/cache slate regardless of what a previous test left behind.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }
}
