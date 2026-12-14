<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicMediaController
{
    public function image(Request $request, string $id, int $width = 960): StreamedResponse
    {
        abort_unless(in_array($width, [480, 960, 1600], true), 404);
        $schoolId = School::currentId();
        $upload = DB::table('sync_uploads')->where('school_id', $schoolId)->where('id', $id)->first();
        abort_if($upload === null || ! $this->isApprovedPublicImage($schoolId, $id), 404);
        $variants = json_decode((string) $upload->image_variants, true);
        $format = $request->query('format') === 'avif' ? 'avif' : 'webp';
        $path = $variants[$format][$width] ?? ($format === 'webp' ? $upload->safe_image_path : null);
        abort_if(! is_string($path) || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'public, max-age=86400, stale-while-revalidate=604800']);
    }

    private function isApprovedPublicImage(?string $schoolId, string $id): bool
    {
        if ($schoolId === null) {
            return false;
        }
        if (DB::table('cms_gallery_photos')->join('cms_gallery_albums', 'cms_gallery_albums.id', '=', 'cms_gallery_photos.album_id')
            ->where('cms_gallery_photos.school_id', $schoolId)->where('cms_gallery_photos.image_url', $id)
            ->where('cms_gallery_photos.is_public', true)->where('cms_gallery_photos.consent_public', true)
            ->where('cms_gallery_albums.is_public', true)->whereNull('cms_gallery_photos.deleted_at')->whereNull('cms_gallery_albums.deleted_at')->exists()) {
            return true;
        }
        foreach (['cms_partners', 'cms_staff_profiles', 'cms_vacancies'] as $table) {
            if (Schema::hasTable($table) && DB::table($table)->where('school_id', $schoolId)->where('image_url', $id)->where('is_public', true)->whereNull('deleted_at')->exists()) {
                return true;
            }
        }

        return Schema::hasTable('news_posts') && DB::table('news_posts')->where('school_id', $schoolId)->where('cover_media', $id)->where('cover_consent_public', true)->where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now())->exists();
    }
}
