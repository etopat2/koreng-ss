<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Support\Media\ImageVariantProcessor;
use App\Support\Settings\SettingStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BrandMediaController extends Controller
{
    public function store(Request $request, ImageVariantProcessor $images): JsonResponse
    {
        abort_unless($request->user()->can('settings.manage'), 403);
        $data = $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
            'purpose' => ['required', 'string', 'in:crest,horizontal,mark,signature,stamp'],
        ], [
            'file.image' => 'Choose a JPG, PNG, or WebP image.',
            'file.max' => 'This image is larger than 20 MB. Choose a smaller file.',
        ]);
        $schoolId = (string) $request->user()->school_id;
        $uploadId = (string) Str::ulid();
        $file = $data['file'];
        $extension = strtolower($file->getClientOriginalExtension() ?: 'img');
        $originalPath = $file->storeAs('sync-uploads/'.$schoolId, $uploadId.'.'.$extension, 'local');
        abort_unless(is_string($originalPath) && $originalPath !== '', 500, 'This image could not be stored. Please try again.');

        try {
            $variants = $images->process($file, 'brand-assets/'.$schoolId, $uploadId);
        } catch (RuntimeException $exception) {
            Storage::disk('local')->delete($originalPath);
            abort(422, $exception->getMessage());
        }

        $safeImagePath = $variants['webp'][max(array_keys($variants['webp']))];
        DB::table('sync_uploads')->insert([
            'id' => $uploadId,
            'school_id' => $schoolId,
            'user_id' => $request->user()->id,
            'record_id' => null,
            'path' => $originalPath,
            'original_name' => 'brand:'.$data['purpose'].':'.$file->getClientOriginalName(),
            'mime_type' => 'image/webp',
            'size' => $file->getSize(),
            'image_variants' => json_encode($variants, JSON_THROW_ON_ERROR),
            'safe_image_path' => $safeImagePath,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $public = in_array($data['purpose'], ['crest', 'horizontal', 'mark'], true);
        $settingValue = $public ? '/brand-media/'.$uploadId : '/api/v1/settings/brand/media/'.$uploadId;

        return response()->json(['data' => [
            'id' => $uploadId,
            'purpose' => $data['purpose'],
            'setting_value' => $settingValue,
            'widths' => array_keys($variants['webp']),
            'image_ready' => true,
        ], 'meta' => []], 201);
    }

    public function publicImage(string $id, SettingStore $settings): StreamedResponse
    {
        $source = '/brand-media/'.$id;
        $isCurrentLogo = collect(['brand.logo.crest', 'brand.logo.horizontal', 'brand.logo.mark'])
            ->contains(fn (string $key): bool => $settings->get($key) === $source);
        abort_unless($isCurrentLogo, 404);

        return $this->imageResponse($id, (string) School::currentId(), true);
    }

    public function privateImage(Request $request, string $id): StreamedResponse
    {
        abort_unless($request->user()->can('settings.manage'), 403);
        $source = '/api/v1/settings/brand/media/'.$id;
        $isPrivateBrandAsset = collect(['brand.signature_image', 'brand.stamp_image'])
            ->contains(fn (string $key): bool => app(SettingStore::class)->get($key) === $source);
        abort_unless($isPrivateBrandAsset, 404);

        return $this->imageResponse($id, (string) $request->user()->school_id, false);
    }

    private function imageResponse(string $id, string $schoolId, bool $public): StreamedResponse
    {
        abort_if($schoolId === '', 404);
        $upload = DB::table('sync_uploads')->where('school_id', $schoolId)->where('id', $id)->first();
        abort_unless($upload !== null && is_string($upload->safe_image_path), 404);
        abort_unless(Storage::disk('local')->exists($upload->safe_image_path), 404);

        return Storage::disk('local')->response($upload->safe_image_path, null, [
            'Content-Type' => 'image/webp',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $public ? 'public, max-age=3600, immutable' : 'private, no-store',
        ]);
    }
}
