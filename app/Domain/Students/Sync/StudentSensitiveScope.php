<?php

declare(strict_types=1);

namespace App\Domain\Students\Sync;

use App\Domain\Students\Models\StudentSensitiveRecord;
use App\Models\User;
use App\Support\Identity\DataScope;
use App\Support\Sync\SyncScope;
use Illuminate\Database\Eloquent\Builder;

/** @implements SyncScope<StudentSensitiveRecord> */
class StudentSensitiveScope implements SyncScope
{
    public function apply(Builder $query, User $user): Builder
    {
        return $query->where('school_id', $user->school_id)->whereHas('student', fn ($students) => app(DataScope::class)->apply($students, $user, 'students'));
    }
}
