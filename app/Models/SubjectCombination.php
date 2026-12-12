<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\SchoolOwnedModel;

class SubjectCombination extends SchoolOwnedModel
{
    protected function casts(): array
    {
        return parent::casts() + ['subjects' => 'array', 'active' => 'boolean'];
    }
}
