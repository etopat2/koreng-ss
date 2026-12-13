<?php

declare(strict_types=1);

namespace App\Domain\Cms\Sync;

use App\Domain\Cms\Models\CmsPage;

class CmsPageSyncHandler extends CmsCollectionSyncHandler
{
    protected function modelClass(): string
    {
        return CmsPage::class;
    }
}
