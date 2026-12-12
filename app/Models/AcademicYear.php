<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\SchoolOwnedModel;

class AcademicYear extends SchoolOwnedModel
{
    protected function casts(): array
    {
        return parent::casts() + ['starts_on' => 'date', 'ends_on' => 'date', 'active' => 'boolean'];
    }
}
