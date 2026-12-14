<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\SchoolOwnedModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicYear extends SchoolOwnedModel
{
    protected function casts(): array
    {
        return parent::casts() + ['starts_on' => 'date', 'ends_on' => 'date', 'active' => 'boolean'];
    }

    /** @return HasMany<SchoolClass, $this> */
    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }
}
