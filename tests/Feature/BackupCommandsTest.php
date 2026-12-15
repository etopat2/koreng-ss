<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Console\Scheduling\Schedule;

it('schedules the daily backup at the configured school time', function (): void {
    $backup = collect(app(Schedule::class)->events())->first(fn ($event): bool => str_contains((string) $event->command, 'kss:backup'));

    expect($backup)->not->toBeNull()
        ->and($backup->expression)->toBe('30 2 * * *');
});

it('backs up and restores the database and local app files', function (): void {
    $database = tempnam(sys_get_temp_dir(), 'kss-db-');
    config(['database.default' => 'backup-test', 'database.connections.backup-test' => ['driver' => 'sqlite', 'database' => $database, 'prefix' => '', 'foreign_key_constraints' => true]]);
    DB::purge('backup-test');
    Schema::connection('backup-test')->create('backup_probe', function ($table): void {
        $table->string('name')->primary();
    });
    DB::connection('backup-test')->table('backup_probe')->insert(['name' => 'original']);
    Storage::disk('local')->put('backup-check/kept.txt', 'original file');

    $this->artisan('kss:backup')->assertSuccessful();
    $archive = collect(glob(storage_path('app/backups/*.zip')) ?: [])->last();
    expect($archive)->toBeString();
    DB::connection('backup-test')->table('backup_probe')->delete();
    Storage::disk('local')->delete('backup-check/kept.txt');

    $exitCode = Artisan::call('kss:restore', ['archive' => $archive, '--force' => true]);
    expect($exitCode)->toBe(0, Artisan::output());
    expect(DB::connection('backup-test')->table('backup_probe')->where('name', 'original')->exists())->toBeTrue();
    expect(Storage::disk('local')->get('backup-check/kept.txt'))->toBe('original file');
    Storage::disk('local')->delete('backup-check/kept.txt');

    @unlink($archive);
    @rmdir(dirname($archive));
    DB::purge('backup-test');
    @unlink($database);
});

it('rejects backup restores from outside the backup folder', function (): void {
    $outside = storage_path('app/outside-backup.zip');
    file_put_contents($outside, 'not a backup');
    $this->artisan('kss:restore', ['archive' => $outside, '--force' => true])->assertFailed();
    @unlink($outside);
});
