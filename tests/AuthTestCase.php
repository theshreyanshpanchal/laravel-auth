<?php

namespace Tests;

use Database\Seeders\LaravelAuthSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

abstract class AuthTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LaravelAuthSeeder::class);
    }
}
