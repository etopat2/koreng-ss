<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Media\ImageVariantProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class UploadController extends Controller
{
    public function store(Request $request, ImageVariantProcessor $images): JsonResponse
    {
        abort_unless($request->user()->can('cms.edit'), 403, 'You do not have permission to upload this photo.');
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx', 'max:20480'],
            'upload_id' => ['required', 'ulid'],
            'record_id' => ['nullable', 'ulid'],
        ], [
            'file.mimes' => 'Choose an image, PDF, Word document, or Excel spreadsheet.',
            'file.max' => 'This file is larger than 20 MB. Choose a smaller file.',
        ]);

        $existing = DB::table('sync_uploads')->where('school_id', $request->user()->school_id)->where('id', $data['upload_id'])->first();
        if ($existing) {
            return response()->json(['data' => ['id' => $existing->id, 'mime_type' => $existing->mime_type, 'size' => $existing->size], 'meta' => []]);
        }

        $file = $data['file'];
        $extension = strtolower($file->getClientOriginalExtension() ?: 'img');
        $path = $file->storeAs('sync-uploads/'.$request->user()->school_id, $data['upload_id'].'.'.$extension, 'local');
        abort_unless(is_string($path) && $path !== '', 500, 'This photo could not be stored. Please try again.');
        $variants = null;
        $safeImagePath = null;
        if (str_starts_with((string) $file->getMimeType(), 'image/')) {
            try {
                $variants = $images->process($file, 'sync-uploads/'.$request->user()->school_id.'/variants', $data['upload_id']);
                $safeImagePath = $variants['webp'][max(array_keys($variants['webp']))];
            } catch (RuntimeException $exception) {
                abort(422, $exception->getMessage());
            }
        }

        DB::table('sync_uploads')->insert([
            'id' => $data['upload_id'], 'school_id' => $request->user()->school_id, 'user_id' => $request->user()->id,
            'record_id' => $data['record_id'] ?? null, 'path' => $path, 'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream', 'size' => $file->getSize(),
            'image_variants' => $variants ? json_encode($variants, JSON_THROW_ON_ERROR) : null, 'safe_image_path' => $safeImagePath,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return response()->json(['data' => ['id' => $data['upload_id'], 'mime_type' => $file->getMimeType(), 'size' => $file->getSize(), 'image_ready' => $variants !== null], 'meta' => []], 201);
    }
}
