<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CmsRevisionController extends Controller
{
    public function index(Request $request, string $type, string $id): JsonResponse
    {
        abort_unless($request->user()->can('cms.edit'), 403);
        $table = $this->table($type);
        $record = DB::table($table)->where('school_id', $request->user()->school_id)->where('id', $id)->first();
        abort_unless($record !== null, 404);
        $revisions = DB::table('cms_revisions')->where('school_id', $request->user()->school_id)->where('record_type', $table)->where('record_id', $id)->orderByDesc('revision')->limit(50)->get(['id', 'revision', 'snapshot', 'created_by', 'created_at']);

        return response()->json(['data' => $revisions, 'meta' => []]);
    }

    public function restore(Request $request, string $type, string $id, string $revision): JsonResponse
    {
        abort_unless($request->user()->can('cms.edit'), 403);
        $table = $this->table($type);
        $entry = DB::table('cms_revisions')->where('school_id', $request->user()->school_id)->where('record_type', $table)->where('record_id', $id)->where('revision', $revision)->first();
        abort_unless($entry !== null, 404);
        $snapshot = (array) json_decode($entry->snapshot, true);
        unset($snapshot['id'], $snapshot['school_id'], $snapshot['created_at'], $snapshot['updated_at'], $snapshot['deleted_at'], $snapshot['version'], $snapshot['fm']);
        DB::table($table)->where('school_id', $request->user()->school_id)->where('id', $id)->update($snapshot + ['version' => DB::raw('version + 1'), 'updated_at' => now()]);
        DB::table('sync_changes')->insert(['school_id' => $request->user()->school_id, 'collection' => $this->collection($table), 'record_id' => $id, 'op' => 'upsert', 'version' => DB::table($table)->where('id', $id)->value('version'), 'changed_at' => now()]);
        DB::table('cms_revisions')->insert(['id' => (string) Str::ulid(), 'school_id' => $request->user()->school_id, 'record_type' => $table, 'record_id' => $id, 'revision' => ((int) DB::table('cms_revisions')->where('school_id', $request->user()->school_id)->where('record_type', $table)->where('record_id', $id)->max('revision')) + 1, 'snapshot' => json_encode(DB::table($table)->where('id', $id)->first(), JSON_THROW_ON_ERROR), 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        activity('cms')->causedBy($request->user())->withProperties(['table' => $table, 'record_id' => $id, 'revision' => $revision])->log('cms.revision.restored');

        return response()->json(['data' => ['restored' => true], 'meta' => []]);
    }

    private function table(string $type): string
    {
        return match ($type) {
            'pages' => 'cms_pages', 'news' => 'news_posts', 'vacancies' => 'cms_vacancies', default => abort(404),
        };
    }

    private function collection(string $table): string
    {
        return match ($table) {
            'cms_pages' => 'pages', 'news_posts' => 'news_posts', default => 'vacancies'
        };
    }
}
