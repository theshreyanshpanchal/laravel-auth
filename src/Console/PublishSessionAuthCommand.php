<?php

namespace Laraverse\LaravelAuth\Console;

use Illuminate\Console\Command;
use Laraverse\LaravelAuth\Support\AuthCodePublisher;

class PublishSessionAuthCommand extends Command
{
    protected $signature = 'publish:session-auth {--force : Overwrite existing published files}';

    protected $description = 'Publish auth and RBAC application code (controllers, services, routes, models, and more) into the host app.';

    public function handle(): int
    {
        $published = (new AuthCodePublisher($this->laravel['files'], (bool) $this->option('force')))->publish();

        $this->info('Auth and RBAC code published into the application.');
        $this->newLine();
        $this->line('Published (or skipped if already present without --force):');

        foreach ($published as $path) {
            $this->line('  '.str_replace(base_path().DIRECTORY_SEPARATOR, '', $path));
        }

        if ($published === []) {
            $this->comment('No new files were written. Re-run with --force to overwrite.');
        }

        $this->newLine();
        $this->info('Next steps:');
        $this->line('  1. Review routes/auth.php, app/Http/Controllers/Auth, app/Services, and app/Models');
        $this->line('  2. php artisan migrate');
        $this->line('  3. php artisan db:seed --class=Database\\Seeders\\LaravelAuthSeeder');

        return self::SUCCESS;
    }
}
