<?php

declare(strict_types=1);

namespace App\Support\Sync;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

trait Syncable
{
    public static function bootSyncable(): void
    {
        static::creating(function (Model $model): void {
            $model->setAttribute('version', max(1, (int) ($model->getAttribute('version') ?? 1)));
            $model->setAttribute('fm', $model->getAttribute('fm') ?? []);
        });

        static::created(function (Model $model): void {
            app(SyncChangeWriter::class)->record($model, 'upsert');
            self::saveCmsRevision($model);
        });
        static::updated(function (Model $model): void {
            if ($model->wasChanged(['version', 'deleted_at']) || $model->wasChanged()) {
                app(SyncChangeWriter::class)->record($model, 'upsert');
                self::saveCmsRevision($model);
            }
        });
        static::deleted(fn (Model $model) => app(SyncChangeWriter::class)->record($model, 'delete'));
    }

    private static function saveCmsRevision(Model $model): void
    {
        if ((! str_starts_with($model->getTable(), 'cms_') && $model->getTable() !== 'news_posts') || $model->getTable() === 'cms_revisions' || ! Schema::hasTable('cms_revisions')) {
            return;
        }
        $revision = ((int) DB::table('cms_revisions')->where('school_id', $model->getAttribute('school_id'))->where('record_type', $model->getTable())->where('record_id', $model->getKey())->max('revision')) + 1;
        DB::table('cms_revisions')->insert([
            'id' => (string) Str::ulid(),
            'school_id' => $model->getAttribute('school_id'),
            'record_type' => $model->getTable(),
            'record_id' => $model->getKey(),
            'revision' => $revision,
            'snapshot' => json_encode($model->getAttributes(), JSON_THROW_ON_ERROR),
            'created_by' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
