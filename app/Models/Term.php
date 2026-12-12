<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\SchoolOwnedModel;

class Term extends SchoolOwnedModel
{
    protected function casts(): array
    {
        return parent::casts() + ['starts_on' => 'date', 'ends_on' => 'date'];
    }
}
