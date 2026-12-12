<?php

declare(strict_types=1);

namespace App\Domain\Cms\Sync;

use App\Domain\Cms\Models\NewsPost;
use App\Models\User;
use App\Support\Sync\SyncScope;
use Illuminate\Database\Eloquent\Builder;

/** @implements SyncScope<NewsPost> */
class NewsPostScope implements SyncScope
{
    /**
     * @param  Builder<NewsPost>  $query
     * @return Builder<NewsPost>
     */
    public function apply(Builder $query, User $user): Builder
    {
        return $query->where('school_id', $user->school_id);
    }
}
