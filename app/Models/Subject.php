<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\SchoolOwnedModel;

class Subject extends SchoolOwnedModel
{
    protected function casts(): array
    {
        return parent::casts() + ['level_availability' => 'array', 'active' => 'boolean'];
    }
}
