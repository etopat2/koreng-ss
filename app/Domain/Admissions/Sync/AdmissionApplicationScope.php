<?php

declare(strict_types=1);

namespace App\Domain\Admissions\Sync;

use App\Domain\Admissions\Models\AdmissionApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class AdmissionApplicationScope
{
    /** @param Builder<AdmissionApplication> $query
     * @return Builder<AdmissionApplication>
     */
    public function apply(Builder $query, User $user): Builder
    {
        return $query->where('school_id', $user->school_id);
    }
}
