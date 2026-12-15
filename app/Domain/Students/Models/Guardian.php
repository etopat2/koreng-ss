<?php

declare(strict_types=1);

namespace App\Domain\Students\Models;

use App\Models\Concerns\SchoolOwnedModel;
use App\Support\Sync\Syncable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

class Guardian extends SchoolOwnedModel
{
    use Syncable;

    protected function casts(): array
    {
        return parent::casts() + ['fm' => 'array'];
    }

    /** @return BelongsToMany<Student, $this, Pivot, 'pivot'> */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'student_guardians')->withPivot(['id', 'relationship', 'primary_contact', 'sponsor', 'emergency_contact'])->withTimestamps();
    }
}
