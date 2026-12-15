<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuditEntry as AuditEntryResource;
use App\Models\School;
use App\Support\Settings\SettingRegistry;
use App\Support\Settings\SettingStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class AuditController extends Controller
{
    public function restore(Request $request, string $id, SettingRegistry $registry, SettingStore $settings): JsonResponse
    {
        abort_unless($request->user()?->can('settings.manage'), 403);
        $entry = Activity::query()->whereKey($id)->where('log_name', 'settings')->where('properties->school_id', School::currentId())->firstOrFail();
        $properties = $entry->properties->toArray();
        $group = $properties['group'] ?? null;
        $key = $properties['key'] ?? null;
        abort_unless(is_string($group) && is_string($key), 422, 'This change cannot be restored from the audit history.');
        $definition = $registry->get($group.'.'.$key);
        abort_unless($definition !== null && ! $definition->sensitive && array_key_exists('old', $properties), 422, 'This private or incomplete change cannot be restored.');
        $settings->update($group, [$key => $properties['old']]);

        return response()->json(['data' => ['restored' => true, 'group' => $group, 'key' => $key], 'meta' => []]);
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Activity::class);
        $filters = $request->validate([
            'group' => ['sometimes', 'string', 'in:brand,school,calendar,academics,features,sms,fees,reports,security,sync,privacy,localisation'],
            'collection' => ['sometimes', 'string', 'max:80'],
            'event' => ['sometimes', 'string', 'max:120'],
            'user_id' => ['sometimes', 'string', 'max:64'],
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date', 'after_or_equal:from'],
        ]);
        $schoolId = School::currentId();
        $query = Activity::query()->whereIn('log_name', ['settings', 'sync', 'identity'])->where('properties->school_id', $schoolId);
        if (isset($filters['group'])) {
            $query->where('properties->group', $filters['group']);
        }
        if (isset($filters['user_id'])) {
            $query->where('causer_id', $filters['user_id']);
        }
        if (isset($filters['collection'])) {
            $query->where('properties->collection', $filters['collection']);
        }
        if (isset($filters['event'])) {
            $query->where('event', $filters['event']);
        }
        if (isset($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }
        if (isset($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }
        $entries = $query->latest()->paginate(50)->withQueryString();

        return response()->json([
            'data' => $entries->getCollection()->map(fn (Activity $entry): array => (new AuditEntryResource($entry))->resolve()),
            'meta' => ['current_page' => $entries->currentPage(), 'last_page' => $entries->lastPage()],
        ]);
    }
}
