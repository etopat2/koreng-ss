<?php

declare(strict_types=1);

namespace App\Domain\Students\Models;

use App\Models\Concerns\SchoolOwnedModel;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Guardian extends SchoolOwnedModel
{
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'student_guardians')->withPivot(['id', 'relationship', 'primary_contact', 'sponsor', 'emergency_contact'])->withTimestamps();
    }
}
