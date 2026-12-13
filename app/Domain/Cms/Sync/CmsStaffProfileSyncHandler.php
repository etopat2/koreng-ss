<?php

declare(strict_types=1);

namespace App\Domain\Cms\Sync;

use App\Domain\Cms\Models\CmsStaffProfile;

class CmsStaffProfileSyncHandler extends CmsCollectionSyncHandler
{
    protected function modelClass(): string
    {
        return CmsStaffProfile::class;
    }
}
