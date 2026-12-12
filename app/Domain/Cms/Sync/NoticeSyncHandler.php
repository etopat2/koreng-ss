<?php

declare(strict_types=1);

namespace App\Domain\Cms\Sync;

use App\Domain\Cms\Models\Notice;

class NoticeSyncHandler extends AbstractCmsSyncHandler
{
    protected function rules(): array
    {
        return ['title' => ['sometimes', 'string', 'max:255'], 'body' => ['sometimes', 'string'], 'audience' => ['sometimes', 'nullable', 'array'], 'starts_at' => ['sometimes', 'nullable', 'date'], 'ends_at' => ['sometimes', 'nullable', 'date']];
    }

    protected function modelClass(): string
    {
        return Notice::class;
    }
}
