<?php

namespace Tests;

use Database\Seeders\AdminUserSeeder;
use Database\Seeders\LaravelAuthSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

abstract class SessionAuthTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LaravelAuthSeeder::class);
        $this->seed(AdminUserSeeder::class);
    }
}
