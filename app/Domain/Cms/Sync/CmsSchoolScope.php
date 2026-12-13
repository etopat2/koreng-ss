<?php

declare(strict_types=1);

namespace App\Domain\Cms\Sync;

use App\Models\User;
use App\Support\Sync\SyncScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** @implements SyncScope<Model> */
class CmsSchoolScope implements SyncScope
{
    public function apply(Builder $query, User $user): Builder
    {
        return $query->where('school_id', $user->school_id);
    }
}
