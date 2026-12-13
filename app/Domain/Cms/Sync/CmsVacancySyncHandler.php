<?php

declare(strict_types=1);

namespace App\Domain\Cms\Sync;

use App\Domain\Cms\Models\CmsVacancy;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class CmsVacancySyncHandler extends CmsCollectionSyncHandler
{
    protected function modelClass(): string
    {
        return CmsVacancy::class;
    }

    public function apply(?Model $record, string $recordId, array $fields, array $hlc, int $skewMs, User $user): Model
    {
        if (in_array($fields['status'] ?? $record?->getAttribute('status'), ['approved', 'published'], true) && ! $user->can('cms.publish')) {
            abort(403, 'A school approver must publish this vacancy.');
        }
        $status = $fields['status'] ?? null;
        $saved = parent::apply($record, $recordId, $fields, $hlc, $skewMs, $user);
        if ($status === 'pending_approval' && ! $saved->getAttribute('submitted_by')) {
            $saved->setAttribute('submitted_by', $user->id);
        }
        if ($status === 'approved') {
            $saved->setAttribute('approved_by', $user->id);
        }
        if (in_array($status, ['pending_approval', 'approved'], true)) {
            $saved->save();
        }

        return $saved;
    }
}
