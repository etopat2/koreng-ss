<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Identity\Models\GuardianLink;
use App\Models\User;

class GuardianLinkPolicy
{
    public function viewStudent(User $user, string $studentId): bool
    {
        return $user->can('students.manage')
            || GuardianLink::query()->where('guardian_user_id', $user->getKey())->where('student_id', $studentId)->where('verified', true)->exists();
    }

    public function manage(User $user, GuardianLink $link): bool
    {
        return $user->can('students.manage') && $link->school_id === $user->school_id;
    }
}
