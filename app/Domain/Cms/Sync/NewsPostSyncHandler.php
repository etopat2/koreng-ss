<?php

declare(strict_types=1);

namespace App\Domain\Cms\Sync;

use App\Domain\Cms\Models\NewsPost;

class NewsPostSyncHandler extends AbstractCmsSyncHandler
{
    protected function rules(): array
    {
        return ['title' => ['sometimes', 'string', 'max:255'], 'slug' => ['sometimes', 'string', 'max:255'], 'excerpt' => ['sometimes', 'nullable', 'string', 'max:1000'], 'body' => ['sometimes', 'string'], 'cover_media' => ['sometimes', 'nullable', 'string', 'max:255'], 'status' => ['sometimes', 'in:draft,published'], 'published_at' => ['sometimes', 'nullable', 'date']];
    }

    protected function modelClass(): string
    {
        return NewsPost::class;
    }
}
