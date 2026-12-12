<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\SchoolOwnedModel;

class GradingBand extends SchoolOwnedModel
{
    protected function casts(): array
    {
        return parent::casts() + ['minimum' => 'float', 'maximum' => 'float'];
    }
}
