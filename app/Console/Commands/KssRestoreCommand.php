<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Backup\BackupArchive;
use Illuminate\Console\Command;

class KssRestoreCommand extends Command
{
    protected $signature = 'kss:restore {archive : Backup ZIP located in storage/app/backups} {--force : Restore without the interactive confirmation}';

    protected $description = 'Restore a database and school storage backup';

    public function handle(BackupArchive $backup): int
    {
        $root = realpath(storage_path('app/backups'));
        $path = realpath((string) $this->argument('archive'));
        if ($root === false || $path === false || ! str_starts_with($path, $root.DIRECTORY_SEPARATOR) || ! is_file($path)) {
            $this->error('Choose a backup file from storage/app/backups.');

            return self::FAILURE;
        }
        if (! $this->option('force') && ! $this->confirm('This replaces the current database and stored files. Continue?')) {
            return self::SUCCESS;
        }
        try {
            $backup->restore($path);
        } catch (\Throwable $exception) {
            $this->error('Restore failed: '.$exception->getMessage());

            return self::FAILURE;
        }
        $this->info('Backup restored. Sign out and sign in again to refresh cached settings.');

        return self::SUCCESS;
    }
}
