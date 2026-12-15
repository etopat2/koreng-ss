<?php

declare(strict_types=1);

namespace App\Domain\Students\Models;

use App\Models\Concerns\SchoolOwnedModel;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class StudentGroup extends SchoolOwnedModel
{
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'student_group_memberships')->withPivot(['id', 'starts_on', 'ends_on'])->withTimestamps();
    }
}
