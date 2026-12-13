<?php

declare(strict_types=1);

namespace App\Support\Backup;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use ZipArchive;

class BackupArchive
{
    public function create(string $archivePath): void
    {
        $working = storage_path('app/'.uniqid('kss-backup-', true));
        if (! mkdir($working, 0700, true) && ! is_dir($working)) {
            throw new RuntimeException('Could not create a temporary backup folder.');
        }

        try {
            file_put_contents($working.'/database.sql', $this->databaseDump());
            $storageZip = new ZipArchive;
            $storagePath = $working.'/storage.zip';
            if ($storageZip->open($storagePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Could not create the storage archive.');
            }
            $storageRoot = storage_path('app');
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($storageRoot, \FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if (! $file->isFile() || str_starts_with($file->getPathname(), $working)) {
                    continue;
                }
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($storageRoot) + 1));
                if (str_starts_with($relative, 'backups/') || str_starts_with($relative, 'framework/') || str_starts_with($relative, 'logs/')) {
                    continue;
                }
                $storageZip->addFile($file->getPathname(), $relative);
            }
            $storageZip->close();

            $archive = new ZipArchive;
            if ($archive->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Could not create the backup file.');
            }
            $archive->addFile($working.'/database.sql', 'database.sql');
            $archive->addFile($storagePath, 'storage.zip');
            $archive->addFromString('manifest.json', json_encode([
                'created_at' => now()->toIso8601String(),
                'database_driver' => DB::connection()->getDriverName(),
                'application' => config('app.name'),
            ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
            $archive->close();
        } finally {
            $this->removeDirectory($working);
        }
    }

    public function restore(string $archivePath): void
    {
        $working = storage_path('app/'.uniqid('kss-restore-', true));
        if (! mkdir($working, 0700, true) && ! is_dir($working)) {
            throw new RuntimeException('Could not create a temporary restore folder.');
        }
        try {
            $archive = new ZipArchive;
            if ($archive->open($archivePath) !== true || $archive->locateName('database.sql') === false || $archive->locateName('storage.zip') === false) {
                throw new RuntimeException('This is not a complete Koreng backup file.');
            }
            $archive->extractTo($working, ['database.sql', 'storage.zip']);
            $archive->close();
            $this->restoreDatabase(file_get_contents($working.'/database.sql') ?: '');
            $this->restoreStorage($working.'/storage.zip');
        } finally {
            $this->removeDirectory($working);
        }
    }

    private function databaseDump(): string
    {
        $connection = DB::connection();
        $pdo = $connection->getPdo();
        $tables = match ($connection->getDriverName()) {
            'sqlite' => $pdo->query("SELECT name, sql FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(\PDO::FETCH_ASSOC),
            'mysql' => $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN),
            default => throw new RuntimeException('Backups currently support MySQL and SQLite databases.'),
        };
        $sql = $connection->getDriverName() === 'mysql'
            ? "-- Koreng Secondary School database backup\nSET FOREIGN_KEY_CHECKS=0;\n"
            : "-- Koreng Secondary School database backup\nPRAGMA foreign_keys=OFF;\n";
        foreach ($tables as $tableInfo) {
            if ($connection->getDriverName() === 'sqlite') {
                $table = (string) $tableInfo['name'];
                $sql .= 'DROP TABLE IF EXISTS '.$this->quoteIdentifier($table).";\n".$tableInfo['sql'].";\n";
            } else {
                $table = (string) $tableInfo;
                $create = $pdo->query('SHOW CREATE TABLE '.$this->quoteIdentifier($table))->fetch(\PDO::FETCH_NUM);
                $sql .= 'DROP TABLE IF EXISTS '.$this->quoteIdentifier($table).";\n".$create[1].";\n";
            }
            foreach ($pdo->query('SELECT * FROM '.$this->quoteIdentifier($table))->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                $columns = array_map(fn (string $column): string => $this->quoteIdentifier($column), array_keys($row));
                $values = array_map(fn ($value): string => $this->quoteValue($value), array_values($row));
                $sql .= 'INSERT INTO '.$this->quoteIdentifier($table).' ('.implode(', ', $columns).') VALUES ('.implode(', ', $values).');'."\n";
            }
        }

        return $sql.($connection->getDriverName() === 'mysql' ? "SET FOREIGN_KEY_CHECKS=1;\n" : "PRAGMA foreign_keys=ON;\n");
    }

    private function restoreDatabase(string $sql): void
    {
        if (trim($sql) === '') {
            throw new RuntimeException('The database part of this backup is empty.');
        }
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::unprepared($sql);

            return;
        }
        if (DB::connection()->getDriverName() !== 'mysql') {
            throw new RuntimeException('Restoring this database type is not supported.');
        }
        $settings = config('database.connections.mysql');
        $mysql = $this->findMysqlClient();
        $process = new Process([
            $mysql,
            '--host='.(string) ($settings['host'] ?? '127.0.0.1'),
            '--port='.(string) ($settings['port'] ?? 3306),
            '--user='.(string) ($settings['username'] ?? ''),
            '--default-character-set=utf8mb4',
            (string) ($settings['database'] ?? ''),
        ], null, ['MYSQL_PWD' => (string) ($settings['password'] ?? '')]);
        $process->setInput($sql);
        $process->setTimeout(300);
        $process->run();
        if (! $process->isSuccessful()) {
            throw new RuntimeException('The MySQL client could not restore the database. Check that mysql is installed and the database account can restore data.');
        }
    }

    private function restoreStorage(string $zipPath): void
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('The storage part of this backup could not be opened.');
        }
        $target = storage_path('app');
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = str_replace('\\', '/', (string) $zip->getNameIndex($index));
            if (str_starts_with($name, '/') || preg_match('#(^|/)\.\.(/|$)#', $name)) {
                $zip->close();
                throw new RuntimeException('The backup contains an unsafe storage path.');
            }
        }
        $zip->extractTo($target);
        $zip->close();
    }

    private function quoteIdentifier(string $identifier): string
    {
        return DB::connection()->getDriverName() === 'mysql'
            ? '`'.str_replace('`', '``', $identifier).'`'
            : '"'.str_replace('"', '""', $identifier).'"';
    }

    private function quoteValue(mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        if (is_resource($value)) {
            $value = stream_get_contents($value);
        }
        if (DB::connection()->getDriverName() === 'mysql') {
            return "'".str_replace(['\\', "'"], ['\\\\', "\\'"], (string) $value)."'";
        }

        return "'".str_replace("'", "''", (string) $value)."'";
    }

    private function findMysqlClient(): string
    {
        $binary = PHP_OS_FAMILY === 'Windows' ? 'mysql.exe' : 'mysql';
        $paths = array_filter([
            (new ExecutableFinder)->find($binary),
            'C:\\xampp\\mysql\\bin\\'.$binary,
            'C:\\xampp\\mariadb\\bin\\'.$binary,
        ]);
        foreach ($paths as $path) {
            if (is_file($path)) {
                return $path;
            }
        }
        throw new RuntimeException('The mysql client was not found. Install or add it to PATH before restoring a MySQL backup.');
    }

    private function removeDirectory(string $path): void
    {
        if (! is_dir($path)) {
            return;
        }
        $items = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($path);
    }
}
