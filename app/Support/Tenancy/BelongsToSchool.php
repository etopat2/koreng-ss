<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Models\School;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToSchool
{
    public static function bootBelongsToSchool(): void
    {
        static::addGlobalScope('school', function (Builder $builder): void {
            $schoolId = School::currentId();
            $schoolId === null
                ? $builder->whereRaw('1 = 0')
                : $builder->where($builder->getModel()->qualifyColumn('school_id'), $schoolId);
        });

        static::creating(function (Model $model): void {
            if (! $model->getAttribute('school_id')) {
                $model->setAttribute('school_id', School::currentId());
            }
        });
    }

    /** @return BelongsTo<School, $this> */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
