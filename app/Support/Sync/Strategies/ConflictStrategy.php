<?php

declare(strict_types=1);

namespace App\Support\Sync\Strategies;

interface ConflictStrategy
{
    public function outcome(bool $exists, bool $versionChanged, bool $locked): string;
}
