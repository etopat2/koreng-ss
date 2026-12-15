<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Students\Models\Student;
use App\Models\User;
use App\Support\Identity\DataScope;

class StudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('students.view');
    }

    public function view(User $user, Student $student): bool
    {
        return $user->can('students.view') && $student->school_id === $user->school_id
            && app(DataScope::class)->apply(Student::query(), $user, 'students')->whereKey($student->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('students.manage');
    }

    public function update(User $user, Student $student): bool
    {
        return $user->can('students.manage') && $student->school_id === $user->school_id
            && app(DataScope::class)->apply(Student::query(), $user, 'students')->whereKey($student->id)->exists();
    }
}
