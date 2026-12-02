<?php

namespace Tests;

use App\Support\DemoRoundStore;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance(DemoRoundStore::class, new DemoRoundStore(':memory:'));
    }
}
