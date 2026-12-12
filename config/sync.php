<?php

declare(strict_types=1);

use App\Domain\Cms\Models\NewsPost;
use App\Domain\Cms\Models\Notice;
use App\Domain\Cms\Sync\NewsPostScope;
use App\Domain\Cms\Sync\NewsPostSyncHandler;
use App\Domain\Cms\Sync\NoticeScope;
use App\Domain\Cms\Sync\NoticeSyncHandler;

return [
    'collections' => [
        'news_posts' => [
            'model' => NewsPost::class, 'handler' => NewsPostSyncHandler::class, 'strategy' => 'lww_fields',
            'scope' => NewsPostScope::class, 'permissions' => ['read' => 'cms.view', 'write' => 'cms.edit'],
            'sensitive' => false,
            'fields' => ['title' => 'string', 'slug' => 'string', 'excerpt' => 'text', 'body' => 'text', 'cover_media' => 'string', 'status' => 'string', 'published_at' => 'datetime', 'author_id' => 'string'],
            'indexes' => ['updated_at', 'status'],
        ],
        'notices' => [
            'model' => Notice::class, 'handler' => NoticeSyncHandler::class, 'strategy' => 'lww_fields',
            'scope' => NoticeScope::class, 'permissions' => ['read' => 'cms.view', 'write' => 'cms.edit'],
            'sensitive' => false,
            'fields' => ['title' => 'string', 'body' => 'text', 'audience' => 'json', 'starts_at' => 'datetime', 'ends_at' => 'datetime'],
            'indexes' => ['updated_at', 'starts_at', 'ends_at'],
        ],
    ],
    'retention_days' => 90,
];
