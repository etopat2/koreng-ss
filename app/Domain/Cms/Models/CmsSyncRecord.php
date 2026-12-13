<?php

declare(strict_types=1);

namespace App\Domain\Cms\Models;

use App\Models\Concerns\SyncableSchoolModel;

abstract class CmsSyncRecord extends SyncableSchoolModel
{
    protected function casts(): array
    {
        return parent::casts() + ['data' => 'array', 'is_public' => 'boolean', 'scheduled_at' => 'datetime', 'published_at' => 'datetime', 'closes_at' => 'date'];
    }
}
