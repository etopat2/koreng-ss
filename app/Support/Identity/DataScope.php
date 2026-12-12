<?php

declare(strict_types=1);

namespace App\Support\Identity;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Data restrictions are added by each module when its class and guardian links exist. */
final class DataScope
{
    /** @template TModel of Model
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function apply(Builder $query, User $user, string $resource): Builder
    {
        $query->where('school_id', $user->school_id);

        // Later modules add teacher class/subject ownership and parent linked-child filters here.
        return $query;
    }
}
