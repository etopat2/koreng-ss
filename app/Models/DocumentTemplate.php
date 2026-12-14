<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\SchoolOwnedModel;

class DocumentTemplate extends SchoolOwnedModel
{
    protected function casts(): array
    {
        return parent::casts() + ['active' => 'boolean'];
    }
}
