<?php

namespace Laraverse\LaravelAuth\Console;

use Illuminate\Console\Command;

class PublishSessionAuthCommand extends Command
{
    protected $signature = 'publish:session-auth {--force : Overwrite existing published files}';

    protected $description = 'Publish session auth (not implemented). Use publish:sanctum-auth to copy Sanctum auth source into the app.';

    public function handle(): int
    {
        $this->warn('Session/web auth is not implemented. Publishing Sanctum auth source instead.');

        return $this->call('publish:sanctum-auth', [
            '--force' => $this->option('force'),
        ]);
    }
}
