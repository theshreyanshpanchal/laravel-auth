<?php

namespace Laraverse\LaravelAuth\Support;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Schema;

class AuthMigrationCleaner
{
    public function __construct(
        protected Filesystem $files,
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function removeDuplicatePersonalAccessTokenMigrations(): array
    {
        $removed = [];
        $path = database_path('migrations');

        if (! $this->files->isDirectory($path)) {
            return $removed;
        }

        foreach ($this->files->files($path) as $file) {
            if (! str_contains($file->getFilename(), 'personal_access_tokens')) {
                continue;
            }

            $this->files->delete($file->getPathname());
            $removed[] = $file->getPathname();
        }

        return $removed;
    }

    public function personalAccessTokensTableExists(): bool
    {
        try {
            return Schema::hasTable('personal_access_tokens');
        } catch (\Throwable) {
            return false;
        }
    }
}
