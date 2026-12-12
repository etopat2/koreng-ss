<?php

declare(strict_types=1);

namespace App\Support\Sync;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

final class SyncChangeWriter
{
    public function record(Model $model, string $op): void
    {
        if (! $model->getAttribute('school_id') || ! $model->getKey()) {
            return;
        }
        $collection = (string) $model->getTable();
        if (! array_key_exists($collection, (array) config('sync.collections', []))) {
            return;
        }

        DB::table('sync_changes')->insert([
            'school_id' => $model->getAttribute('school_id'), 'collection' => $collection,
            'record_id' => $model->getKey(), 'op' => $op,
            'version' => (int) ($model->getAttribute('version') ?? 1), 'changed_at' => now(),
        ]);
    }
}
