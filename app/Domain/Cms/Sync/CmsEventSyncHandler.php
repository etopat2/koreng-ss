<?php

declare(strict_types=1);

namespace App\Domain\Cms\Sync;

use App\Domain\Cms\Models\CmsEvent;

class CmsEventSyncHandler extends CmsCollectionSyncHandler
{
    protected function modelClass(): string
    {
        return CmsEvent::class;
    }
}
