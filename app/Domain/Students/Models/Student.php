<?php

declare(strict_types=1);

namespace App\Domain\Students\Models;

use App\Models\Concerns\SchoolOwnedModel;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends SchoolOwnedModel
{
    protected function casts(): array
    {
        return parent::casts() + ['date_of_birth' => 'date', 'enrolled_on' => 'date', 'consent_flags' => 'array', 'fm' => 'array'];
    }

    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'student_guardians')->withPivot(['id', 'relationship', 'primary_contact', 'sponsor', 'emergency_contact'])->withTimestamps();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(StudentStatusHistory::class);
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(StudentGroup::class, 'student_group_memberships')->withPivot(['id', 'starts_on', 'ends_on'])->withTimestamps();
    }

    public function getFullNameAttribute(): string
    {
        return trim(implode(' ', array_filter([$this->first_name, $this->middle_name, $this->last_name])));
    }
}
