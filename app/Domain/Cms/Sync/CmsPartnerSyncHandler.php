<?php

declare(strict_types=1);

namespace App\Domain\Cms\Sync;

use App\Domain\Cms\Models\CmsPartner;

class CmsPartnerSyncHandler extends CmsCollectionSyncHandler
{
    protected function modelClass(): string
    {
        return CmsPartner::class;
    }
}
