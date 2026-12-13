<?php

declare(strict_types=1);

namespace App\Domain\Cms\Models;

class CmsEvent extends CmsSyncRecord
{
    protected $table = 'academic_calendar_events';
}
