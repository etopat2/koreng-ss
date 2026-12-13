<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Backup\BackupArchive;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class KssBackupCommand extends Command
{
    protected $signature = 'kss:backup {--retention= : Number of days to keep backup files}';

    protected $description = 'Create a database and school storage backup';

    public function handle(BackupArchive $backup): int
    {
        $directory = storage_path('app/backups');
        File::ensureDirectoryExists($directory);
        $path = $directory.'/koreng-'.now()->format('Ymd-His').'.zip';
        try {
            $backup->create($path);
        } catch (\Throwable $exception) {
            $this->error('Backup failed: '.$exception->getMessage());

            return self::FAILURE;
        }
        $retention = max(1, (int) ($this->option('retention') ?: config('kss-backup.retention_days', 30)));
        foreach (File::files($directory) as $file) {
            if ($file->getExtension() === 'zip' && $file->getMTime() < now()->subDays($retention)->getTimestamp()) {
                File::delete($file->getPathname());
            }
        }
        $this->info('Backup saved to '.$path);

        return self::SUCCESS;
    }
}
