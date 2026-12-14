<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\SchoolOwnedModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends SchoolOwnedModel
{
    protected function casts(): array
    {
        return parent::casts() + ['level_availability' => 'array', 'active' => 'boolean'];
    }

    /** @return HasMany<SubjectPaper, $this> */
    public function papers(): HasMany
    {
        return $this->hasMany(SubjectPaper::class);
    }
}
