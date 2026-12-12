<?php

declare(strict_types=1);

namespace App\Support\Sync\Strategies;

class ManualReviewStrategy implements ConflictStrategy
{
    public function outcome(bool $exists, bool $versionChanged, bool $locked): string
    {
        return $exists && $versionChanged ? 'conflict' : ($exists ? 'merged' : 'applied');
    }
}
