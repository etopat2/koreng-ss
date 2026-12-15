<?php

declare(strict_types=1);

namespace App\Support\Identity;

use App\Domain\Identity\Models\ClassTeacher;
use App\Domain\Identity\Models\GuardianLink;
use App\Domain\Identity\Models\SubjectTeacher;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Applies school and assignment relationships when a module has those records. */
final class DataScope
{
    /** @template TModel of Model
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function apply(Builder $query, User $user, string $resource): Builder
    {
        $query->where('school_id', $user->school_id);

        if ($user->hasAnyRole(['Platform Owner', 'System Administrator', 'Headteacher', 'Deputy Headteacher', 'Director of Studies'])) {
            return $query;
        }

        if ($resource === 'school_classes') {
            $classIds = ClassTeacher::query()->where('user_id', $user->getKey())->pluck('class_id')
                ->merge(SubjectTeacher::query()->where('user_id', $user->getKey())->whereNotNull('class_id')->pluck('class_id'))
                ->unique()->values();

            return $query->whereIn($query->getModel()->qualifyColumn('id'), $classIds);
        }

        if ($resource === 'students') {
            if ($user->hasRole('Parent/Guardian')) {
                $studentIds = GuardianLink::query()->where('guardian_user_id', $user->getKey())->where('verified', true)->pluck('student_id');

                return $query->whereIn($query->getModel()->qualifyColumn('id'), $studentIds);
            }

            $classIds = ClassTeacher::query()->where('user_id', $user->getKey())->pluck('class_id')
                ->merge(SubjectTeacher::query()->where('user_id', $user->getKey())->whereNotNull('class_id')->pluck('class_id'))
                ->unique()->values();

            return $classIds->isEmpty()
                ? $query
                : $query->whereIn($query->getModel()->qualifyColumn('school_class_id'), $classIds);
        }

        return $query;
    }
}
