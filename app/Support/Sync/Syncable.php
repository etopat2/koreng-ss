<?php

declare(strict_types=1);

namespace App\Support\Sync;

use Illuminate\Database\Eloquent\Model;

trait Syncable
{
    public static function bootSyncable(): void
    {
        static::creating(function (Model $model): void {
            $model->setAttribute('version', max(1, (int) ($model->getAttribute('version') ?? 1)));
            $model->setAttribute('fm', $model->getAttribute('fm') ?? []);
        });

        static::created(fn (Model $model) => app(SyncChangeWriter::class)->record($model, 'upsert'));
        static::updated(function (Model $model): void {
            if ($model->wasChanged(['version', 'deleted_at']) || $model->wasChanged()) {
                app(SyncChangeWriter::class)->record($model, 'upsert');
            }
        });
        static::deleted(fn (Model $model) => app(SyncChangeWriter::class)->record($model, 'delete'));
    }
}
