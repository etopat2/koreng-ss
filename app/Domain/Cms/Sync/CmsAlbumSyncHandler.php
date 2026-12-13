<?php

declare(strict_types=1);

namespace App\Domain\Cms\Sync;

use App\Domain\Cms\Models\CmsAlbum;

class CmsAlbumSyncHandler extends CmsCollectionSyncHandler
{
    protected function modelClass(): string
    {
        return CmsAlbum::class;
    }
}
