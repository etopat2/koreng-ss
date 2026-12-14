<?php

declare(strict_types=1);

namespace App\Domain\Cms\Sync;

use App\Domain\Cms\Models\NewsPost;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class NewsPostSyncHandler extends AbstractCmsSyncHandler
{
    public function apply(?Model $record, string $recordId, array $fields, array $hlc, int $skewMs, User $user): Model
    {
        if (($fields['status'] ?? $record?->getAttribute('status')) === 'published' && ! $user->can('cms.publish')) {
            abort(403, 'A school approver must publish this news story.');
        }

        return parent::apply($record, $recordId, $fields, $hlc, $skewMs, $user);
    }

    protected function rules(): array
    {
        return ['title' => ['sometimes', 'string', 'max:255'], 'slug' => ['sometimes', 'string', 'max:255'], 'excerpt' => ['sometimes', 'nullable', 'string', 'max:1000'], 'body' => ['sometimes', 'string'], 'cover_media' => ['sometimes', 'nullable', 'string', 'max:255'], 'cover_consent_public' => ['sometimes', 'boolean'], 'category' => ['sometimes', 'nullable', 'string', 'max:80'], 'featured' => ['sometimes', 'boolean'], 'status' => ['sometimes', 'in:draft,published'], 'scheduled_at' => ['sometimes', 'nullable', 'date'], 'published_at' => ['sometimes', 'nullable', 'date']];
    }

    protected function modelClass(): string
    {
        return NewsPost::class;
    }
}
