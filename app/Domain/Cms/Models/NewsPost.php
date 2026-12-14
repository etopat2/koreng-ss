<?php

declare(strict_types=1);

namespace App\Domain\Cms\Models;

use App\Models\Concerns\SyncableSchoolModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NewsPost extends SyncableSchoolModel
{
    protected $table = 'news_posts';

    protected function casts(): array
    {
        return parent::casts() + ['published_at' => 'datetime', 'scheduled_at' => 'datetime', 'featured' => 'boolean', 'cover_consent_public' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
