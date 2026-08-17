<?php

namespace Laraverse\LaravelAuth\Console;

use Illuminate\Console\Command;

class PublishSessionAuthCommand extends Command
{
    protected $signature = 'publish:session-auth';

    protected $description = 'Publish session auth (not implemented).';

    public function handle(): int
    {
        $this->warn('Session auth is not implemented yet. Sanctum is the supported driver. Use php artisan publish:sanctum-auth.');

        return self::SUCCESS;
    }
}
