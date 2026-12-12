<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\SchoolOwnedModel;

class GradingScheme extends SchoolOwnedModel
{
    protected function casts(): array
    {
        return parent::casts() + ['configuration' => 'array', 'active' => 'boolean'];
    }
}
