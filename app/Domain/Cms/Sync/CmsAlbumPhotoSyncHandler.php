<?php

declare(strict_types=1);

namespace App\Domain\Cms\Sync;

use App\Domain\Cms\Models\CmsAlbumPhoto;

class CmsAlbumPhotoSyncHandler extends CmsCollectionSyncHandler
{
    protected function modelClass(): string
    {
        return CmsAlbumPhoto::class;
    }
}
