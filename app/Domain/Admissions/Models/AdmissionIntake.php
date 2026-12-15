<?php

declare(strict_types=1);

namespace App\Domain\Admissions\Models;

use App\Models\Concerns\SchoolOwnedModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdmissionIntake extends SchoolOwnedModel
{
    protected function casts(): array
    {
        return parent::casts() + ['requirements' => 'array', 'published' => 'boolean', 'opens_on' => 'date', 'closes_on' => 'date'];
    }

    /** @return HasMany<AdmissionApplication, $this> */
    public function applications(): HasMany
    {
        return $this->hasMany(AdmissionApplication::class, 'intake_id');
    }
}
