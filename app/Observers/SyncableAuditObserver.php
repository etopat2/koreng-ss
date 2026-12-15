<?php

declare(strict_types=1);

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;

class SyncableAuditObserver
{
    public function created(Model $model): void
    {
        $this->record($model, 'created');
    }

    public function updated(Model $model): void
    {
        $this->record($model, 'updated');
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'deleted');
    }

    private function record(Model $model, string $event): void
    {
        $changes = $event === 'updated' ? $model->getChanges() : $model->getAttributes();
        $safe = [];
        foreach ($changes as $field => $value) {
            if (in_array($field, ['id', 'school_id', 'created_at', 'updated_at', 'deleted_at', 'version', 'fm'], true)) {
                continue;
            }
            $safe[$field] = preg_match('/password|secret|token|phone|email|address|body|message|payload/i', (string) $field)
                ? '[redacted]'
                : ['changed' => true];
        }

        activity('sync')->event('sync.model.'.$event)->performedOn($model)
            ->withProperties(['school_id' => $model->getAttribute('school_id'), 'collection' => $model->getTable(), 'model' => $model::class, 'record_id' => $model->getKey(), 'fields' => $safe])
            ->log('Synced school record '.$event);
    }
}
