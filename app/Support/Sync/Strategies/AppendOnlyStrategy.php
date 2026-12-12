<?php

declare(strict_types=1);

namespace App\Support\Sync\Strategies;

class AppendOnlyStrategy implements ConflictStrategy
{
    public function outcome(bool $exists, bool $versionChanged, bool $locked): string
    {
        return $exists ? 'rejected' : 'applied';
    }
}
