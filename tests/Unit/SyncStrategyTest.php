<?php

declare(strict_types=1);

use App\Support\Sync\Strategies\AppendOnlyStrategy;
use App\Support\Sync\Strategies\LockedAfterApprovalStrategy;
use App\Support\Sync\Strategies\LwwFieldsStrategy;
use App\Support\Sync\Strategies\ManualReviewStrategy;
use App\Support\Sync\Strategies\ServerAuthoritativeStrategy;

it('implements all five declared conflict outcomes', function (): void {
    expect((new LwwFieldsStrategy)->outcome(true, true, false))->toBe('merged')
        ->and((new AppendOnlyStrategy)->outcome(true, false, false))->toBe('rejected')
        ->and((new LockedAfterApprovalStrategy)->outcome(true, false, true))->toBe('rejected')
        ->and((new ServerAuthoritativeStrategy)->outcome(false, false, false))->toBe('applied')
        ->and((new ManualReviewStrategy)->outcome(true, true, false))->toBe('conflict');
});
