<?php

declare(strict_types=1);

namespace App\Domain\Students\Sync;

use App\Domain\Students\Models\Guardian;
use App\Domain\Students\Models\Student;
use App\Models\User;
use App\Support\Identity\DataScope;
use App\Support\Sync\SyncScope;
use Illuminate\Database\Eloquent\Builder;

/** @implements SyncScope<Guardian> */
class GuardianScope implements SyncScope
{
    public function apply(Builder $query, User $user): Builder
    {
        $visibleStudentIds = app(DataScope::class)->apply(Student::query(), $user, 'students')->select('students.id');

        return $query->where('school_id', $user->school_id)->whereHas('students', fn ($students) => $students->whereIn('students.id', $visibleStudentIds));
    }
}
