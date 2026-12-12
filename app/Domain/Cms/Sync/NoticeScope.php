<?php

declare(strict_types=1);

namespace App\Domain\Cms\Sync;

use App\Domain\Cms\Models\Notice;
use App\Models\User;
use App\Support\Sync\SyncScope;
use Illuminate\Database\Eloquent\Builder;

/** @implements SyncScope<Notice> */
class NoticeScope implements SyncScope
{
    /**
     * @param  Builder<Notice>  $query
     * @return Builder<Notice>
     */
    public function apply(Builder $query, User $user): Builder
    {
        return $query->where('school_id', $user->school_id);
    }
}
