<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DocumentTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DocumentTemplateController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('settings.view') || $request->user()?->can('settings.manage'), 403);

        return response()->json(['data' => DocumentTemplate::query()->latest()->get(), 'meta' => []]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('settings.manage'), 403);
        $data = $this->validated($request);
        $template = DocumentTemplate::query()->create($data + ['active' => true]);
        $this->snapshot($request, $template);

        return response()->json(['data' => $template, 'meta' => []], 201);
    }

    public function update(Request $request, DocumentTemplate $template): JsonResponse
    {
        abort_unless($request->user()?->can('settings.manage'), 403);
        $data = $this->validated($request);
        DB::transaction(function () use ($request, $template, $data): void {
            $this->snapshot($request, $template);
            $template->fill($data)->setAttribute('version', $template->version + 1)->save();
        });

        return response()->json(['data' => $template->fresh(), 'meta' => []]);
    }

    public function revisions(Request $request, DocumentTemplate $template): JsonResponse
    {
        abort_unless($request->user()?->can('settings.view') || $request->user()?->can('settings.manage'), 403);

        return response()->json(['data' => DB::table('document_template_revisions')->where('document_template_id', $template->id)->where('school_id', $template->school_id)->latest()->get(), 'meta' => []]);
    }

    public function restore(Request $request, DocumentTemplate $template, string $revision): JsonResponse
    {
        abort_unless($request->user()?->can('settings.manage'), 403);
        $snapshot = DB::table('document_template_revisions')->where('id', $revision)->where('document_template_id', $template->id)->where('school_id', $template->school_id)->first();
        abort_unless($snapshot !== null, 404);
        $data = json_decode($snapshot->snapshot, true, flags: JSON_THROW_ON_ERROR);
        abort_unless(is_array($data), 422, 'This template version cannot be restored.');
        DB::transaction(function () use ($request, $template, $data): void {
            $this->snapshot($request, $template);
            $template->fill(array_intersect_key($data, array_flip(['type', 'name', 'content', 'page_size', 'active'])) + ['active' => true])->setAttribute('version', $template->version + 1)->save();
        });

        return response()->json(['data' => $template->fresh(), 'meta' => []]);
    }

    /** @return array{type: string, name: string, content: string, page_size: string, active?: bool} */
    private function validated(Request $request): array
    {
        return $request->validate(['type' => ['required', 'in:letter,receipt,invoice,certificate,id_card'], 'name' => ['required', 'string', 'max:120'], 'content' => ['required', 'string', 'max:50000'], 'page_size' => ['required', 'in:A4,A5,80mm'], 'active' => ['sometimes', 'boolean']]);
    }

    private function snapshot(Request $request, DocumentTemplate $template): void
    {
        DB::table('document_template_revisions')->insert(['id' => (string) str()->ulid(), 'school_id' => $template->school_id, 'document_template_id' => $template->id, 'snapshot' => json_encode($template->only(['type', 'name', 'content', 'page_size', 'active', 'version']), JSON_THROW_ON_ERROR), 'created_by' => $request->user()?->id, 'created_at' => now(), 'updated_at' => now()]);
    }
}
