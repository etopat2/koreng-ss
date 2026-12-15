<?php

declare(strict_types=1);

namespace App\Domain\Students\Models;

use App\Models\Concerns\SchoolOwnedModel;
use App\Models\SchoolClass;
use App\Support\Sync\Syncable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

class Student extends SchoolOwnedModel
{
    use Syncable;

    protected function casts(): array
    {
        return parent::casts() + ['date_of_birth' => 'date', 'enrolled_on' => 'date', 'consent_flags' => 'array', 'fm' => 'array'];
    }

    /** @return BelongsToMany<Guardian, $this, Pivot, 'pivot'> */
    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'student_guardians')->withPivot(['id', 'relationship', 'primary_contact', 'sponsor', 'emergency_contact'])->withTimestamps();
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'school_class_id');
    }

    /** @return HasMany<StudentDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class);
    }

    /** @return HasMany<StudentStatusHistory, $this> */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(StudentStatusHistory::class);
    }

    /** @return BelongsToMany<StudentGroup, $this, Pivot, 'pivot'> */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(StudentGroup::class, 'student_group_memberships')->withPivot(['id', 'starts_on', 'ends_on'])->withTimestamps();
    }

    public function getFullNameAttribute(): string
    {
        return trim(implode(' ', array_filter([$this->first_name, $this->middle_name, $this->last_name])));
    }
}
