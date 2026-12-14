<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Models\School;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicDownloadController
{
    public function signedUrl(Request $request, string $id): JsonResponse
    {
        abort_unless($request->user()->can('cms.view'), 403);
        $download = DB::table('cms_downloads')->where('school_id', $request->user()->school_id)->where('id', $id)->whereNull('deleted_at')->first();
        abort_if($download === null, 404);

        return response()->json(['data' => ['url' => URL::temporarySignedRoute('public.downloads.file', now()->addMinutes(30), ['slug' => $download->slug])], 'meta' => []]);
    }

    public function download(Request $request, string $slug): StreamedResponse|RedirectResponse
    {
        $schoolId = School::currentId();
        $download = DB::table('cms_downloads')->where('school_id', $schoolId)->where('slug', $slug)->whereNull('deleted_at')->first();
        abort_if($download === null, 404);
        if (! $download->is_public) {
            abort_unless($request->hasValidSignature(), 403);
        }
        $reference = (string) ($download->file_url ?? '');
        if (Str::startsWith($reference, ['https://', 'http://'])) {
            abort_unless($download->is_public, 403);

            return redirect()->away($reference);
        }
        if (Str::isUlid($reference)) {
            $reference = (string) DB::table('sync_uploads')->where('school_id', $schoolId)->where('id', $reference)->value('path');
        }
        abort_if($reference === '' || str_contains($reference, '..') || ! Storage::disk('local')->exists($reference), 404);

        return Storage::disk('local')->download($reference, basename($reference));
    }
}
