<?php

declare(strict_types=1);

namespace App\Domain\Cms\Models;

use App\Models\Concerns\SyncableSchoolModel;

class Notice extends SyncableSchoolModel
{
    protected $table = 'notices';

    protected function casts(): array
    {
        return parent::casts() + ['audience' => 'array', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }
}
