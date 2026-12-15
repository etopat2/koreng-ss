<?php

declare(strict_types=1);

namespace App\Domain\Students\Sync;

use App\Domain\Students\Models\Guardian;
use App\Models\User;
use App\Support\Sync\SyncScope;
use Illuminate\Database\Eloquent\Builder;

/** @implements SyncScope<Guardian> */
class GuardianScope implements SyncScope
{
    public function apply(Builder $query, User $user): Builder
    {
        return $query->where('school_id', $user->school_id);
    }
}
