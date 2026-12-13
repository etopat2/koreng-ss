<?php

declare(strict_types=1);

use App\Domain\Cms\Models\CmsAlbum;
use App\Domain\Cms\Models\CmsAlbumPhoto;
use App\Domain\Cms\Models\CmsDownload;
use App\Domain\Cms\Models\CmsEvent;
use App\Domain\Cms\Models\CmsPage;
use App\Domain\Cms\Models\CmsPageBlock;
use App\Domain\Cms\Models\CmsPartner;
use App\Domain\Cms\Models\CmsStaffProfile;
use App\Domain\Cms\Models\CmsVacancy;
use App\Domain\Cms\Models\NewsPost;
use App\Domain\Cms\Models\Notice;
use App\Domain\Cms\Sync\CmsAlbumPhotoSyncHandler;
use App\Domain\Cms\Sync\CmsAlbumSyncHandler;
use App\Domain\Cms\Sync\CmsDownloadSyncHandler;
use App\Domain\Cms\Sync\CmsEventSyncHandler;
use App\Domain\Cms\Sync\CmsPageBlockSyncHandler;
use App\Domain\Cms\Sync\CmsPageSyncHandler;
use App\Domain\Cms\Sync\CmsPartnerSyncHandler;
use App\Domain\Cms\Sync\CmsSchoolScope;
use App\Domain\Cms\Sync\CmsStaffProfileSyncHandler;
use App\Domain\Cms\Sync\CmsVacancySyncHandler;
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
            'fields' => ['title' => 'string', 'slug' => 'string', 'excerpt' => 'text', 'body' => 'text', 'cover_media' => 'string', 'category' => 'string', 'featured' => 'boolean', 'status' => 'string', 'scheduled_at' => 'datetime', 'published_at' => 'datetime', 'author_id' => 'string'],
            'indexes' => ['updated_at', 'status'],
        ],
        'notices' => [
            'model' => Notice::class, 'handler' => NoticeSyncHandler::class, 'strategy' => 'lww_fields',
            'scope' => NoticeScope::class, 'permissions' => ['read' => 'cms.view', 'write' => 'cms.edit'],
            'sensitive' => false,
            'fields' => ['title' => 'string', 'body' => 'text', 'audience' => 'json', 'starts_at' => 'datetime', 'ends_at' => 'datetime'],
            'indexes' => ['updated_at', 'starts_at', 'ends_at'],
        ],
        'pages' => ['model' => CmsPage::class, 'handler' => CmsPageSyncHandler::class, 'strategy' => 'lww_fields', 'scope' => CmsSchoolScope::class, 'permissions' => ['read' => 'cms.view', 'write' => 'cms.edit'], 'sensitive' => false, 'fields' => ['slug' => 'string', 'title' => 'string', 'meta_description' => 'text', 'status' => 'string', 'scheduled_at' => 'datetime', 'published_at' => 'datetime'], 'indexes' => ['updated_at', 'status']],
        'page_blocks' => ['model' => CmsPageBlock::class, 'handler' => CmsPageBlockSyncHandler::class, 'strategy' => 'lww_fields', 'scope' => CmsSchoolScope::class, 'permissions' => ['read' => 'cms.view', 'write' => 'cms.edit'], 'sensitive' => false, 'fields' => ['page_id' => 'string', 'sort_order' => 'integer', 'type' => 'string', 'heading' => 'string', 'body' => 'text', 'data' => 'json'], 'indexes' => ['updated_at', 'page_id', 'sort_order']],
        'events' => ['model' => CmsEvent::class, 'handler' => CmsEventSyncHandler::class, 'strategy' => 'lww_fields', 'scope' => CmsSchoolScope::class, 'permissions' => ['read' => 'cms.view', 'write' => 'cms.edit'], 'sensitive' => false, 'fields' => ['kind' => 'string', 'name' => 'string', 'starts_on' => 'string', 'ends_on' => 'string', 'description' => 'text', 'is_public' => 'boolean'], 'indexes' => ['updated_at', 'starts_on', 'is_public']],
        'albums' => ['model' => CmsAlbum::class, 'handler' => CmsAlbumSyncHandler::class, 'strategy' => 'lww_fields', 'scope' => CmsSchoolScope::class, 'permissions' => ['read' => 'cms.view', 'write' => 'cms.edit'], 'sensitive' => false, 'fields' => ['slug' => 'string', 'title' => 'string', 'subtitle' => 'string', 'description' => 'text', 'image_url' => 'string', 'data' => 'json', 'is_public' => 'boolean', 'category' => 'string', 'cover_photo_id' => 'string'], 'indexes' => ['updated_at', 'is_public']],
        'album_photos' => ['model' => CmsAlbumPhoto::class, 'handler' => CmsAlbumPhotoSyncHandler::class, 'strategy' => 'lww_fields', 'scope' => CmsSchoolScope::class, 'permissions' => ['read' => 'cms.view', 'write' => 'cms.edit'], 'sensitive' => false, 'fields' => ['album_id' => 'string', 'image_url' => 'string', 'webp_url' => 'string', 'srcset' => 'text', 'caption' => 'string', 'is_public' => 'boolean', 'consent_public' => 'boolean', 'sort_order' => 'integer'], 'indexes' => ['updated_at', 'album_id', 'sort_order']],
        'downloads' => ['model' => CmsDownload::class, 'handler' => CmsDownloadSyncHandler::class, 'strategy' => 'lww_fields', 'scope' => CmsSchoolScope::class, 'permissions' => ['read' => 'cms.view', 'write' => 'cms.edit'], 'sensitive' => false, 'fields' => ['slug' => 'string', 'title' => 'string', 'subtitle' => 'string', 'description' => 'text', 'image_url' => 'string', 'data' => 'json', 'is_public' => 'boolean', 'category' => 'string', 'file_url' => 'string'], 'indexes' => ['updated_at', 'is_public', 'category']],
        'partners' => ['model' => CmsPartner::class, 'handler' => CmsPartnerSyncHandler::class, 'strategy' => 'lww_fields', 'scope' => CmsSchoolScope::class, 'permissions' => ['read' => 'cms.view', 'write' => 'cms.edit'], 'sensitive' => false, 'fields' => ['slug' => 'string', 'title' => 'string', 'subtitle' => 'string', 'description' => 'text', 'image_url' => 'string', 'data' => 'json', 'is_public' => 'boolean'], 'indexes' => ['updated_at', 'is_public']],
        'staff_profiles' => ['model' => CmsStaffProfile::class, 'handler' => CmsStaffProfileSyncHandler::class, 'strategy' => 'lww_fields', 'scope' => CmsSchoolScope::class, 'permissions' => ['read' => 'cms.view', 'write' => 'cms.edit'], 'sensitive' => false, 'fields' => ['slug' => 'string', 'title' => 'string', 'subtitle' => 'string', 'description' => 'text', 'image_url' => 'string', 'data' => 'json', 'is_public' => 'boolean'], 'indexes' => ['updated_at', 'is_public']],
        'vacancies' => ['model' => CmsVacancy::class, 'handler' => CmsVacancySyncHandler::class, 'strategy' => 'lww_fields', 'scope' => CmsSchoolScope::class, 'permissions' => ['read' => 'cms.view', 'write' => 'cms.edit'], 'sensitive' => false, 'fields' => ['slug' => 'string', 'title' => 'string', 'subtitle' => 'string', 'description' => 'text', 'image_url' => 'string', 'data' => 'json', 'is_public' => 'boolean', 'closes_at' => 'string', 'status' => 'string', 'scheduled_at' => 'datetime', 'published_at' => 'datetime'], 'indexes' => ['updated_at', 'status', 'closes_at']],
    ],
    'retention_days' => 90,
];
