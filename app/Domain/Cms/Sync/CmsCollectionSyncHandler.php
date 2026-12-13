<?php

declare(strict_types=1);

namespace App\Domain\Cms\Sync;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

abstract class CmsCollectionSyncHandler extends AbstractCmsSyncHandler
{
    public function apply(?Model $record, string $recordId, array $fields, array $hlc, int $skewMs, User $user): Model
    {
        if (($fields['status'] ?? $record?->getAttribute('status')) === 'published' && ! $user->can('cms.publish')) {
            abort(403, 'A school approver must publish this content.');
        }

        return parent::apply($record, $recordId, $fields, $hlc, $skewMs, $user);
    }

    protected function rules(): array
    {
        $rules = [];
        foreach ((array) config('sync.collections') as $entry) {
            if (($entry['handler'] ?? null) !== static::class) {
                continue;
            }
            foreach ((array) ($entry['fields'] ?? []) as $name => $type) {
                $rules[$name] = match ($type) {
                    'datetime', 'string' => ['sometimes', 'nullable', 'string', 'max:2048'],
                    'boolean' => ['sometimes', 'boolean'],
                    'integer' => ['sometimes', 'integer'],
                    'json' => ['sometimes', 'nullable', 'array'],
                    'text' => ['sometimes', 'nullable', 'string', 'max:50000'],
                    default => ['sometimes', 'nullable', 'string', 'max:2048'],
                };
            }
        }

        return $rules;
    }
}
