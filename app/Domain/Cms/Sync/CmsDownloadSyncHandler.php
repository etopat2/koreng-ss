<?php

declare(strict_types=1);

namespace App\Domain\Cms\Sync;

use App\Domain\Cms\Models\CmsDownload;

class CmsDownloadSyncHandler extends CmsCollectionSyncHandler
{
    protected function modelClass(): string
    {
        return CmsDownload::class;
    }
}
