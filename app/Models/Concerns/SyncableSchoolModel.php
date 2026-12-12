<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Support\Sync\Syncable;

abstract class SyncableSchoolModel extends SchoolOwnedModel
{
    use Syncable;

    protected function casts(): array
    {
        return parent::casts() + ['fm' => 'array'];
    }
}
