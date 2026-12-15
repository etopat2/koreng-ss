<?php

declare(strict_types=1);

namespace App\Domain\Students\Models;

use App\Models\Concerns\SchoolOwnedModel;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

class StudentGroup extends SchoolOwnedModel
{
    /** @return BelongsToMany<Student, $this, Pivot, 'pivot'> */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'student_group_memberships')->withPivot(['id', 'starts_on', 'ends_on'])->withTimestamps();
    }
}
