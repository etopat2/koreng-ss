<?php

declare(strict_types=1);

namespace App\Domain\Students\Sync;

use App\Domain\Students\Models\Student;
use App\Models\User;
use App\Support\Identity\DataScope;
use App\Support\Sync\SyncScope;
use Illuminate\Database\Eloquent\Builder;

/** @implements SyncScope<Student> */
class StudentScope implements SyncScope
{
    public function apply(Builder $query, User $user): Builder
    {
        return app(DataScope::class)->apply($query, $user, 'students');
    }
}
