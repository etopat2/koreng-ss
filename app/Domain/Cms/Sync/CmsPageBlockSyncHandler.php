<?php

declare(strict_types=1);

namespace App\Domain\Cms\Sync;

use App\Domain\Cms\Models\CmsPageBlock;

class CmsPageBlockSyncHandler extends CmsCollectionSyncHandler
{
    protected function modelClass(): string
    {
        return CmsPageBlock::class;
    }
}
