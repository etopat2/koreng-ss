<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuditEntry as AuditEntryResource;
use App\Models\School;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class AuditController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Activity::class);
        $filters = $request->validate([
            'group' => ['sometimes', 'string', 'in:brand,school,calendar,academics,features,sms,fees,reports,security,sync,privacy,localisation'],
            'user_id' => ['sometimes', 'string', 'max:64'],
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date', 'after_or_equal:from'],
        ]);
        $schoolId = School::currentId();
        $query = Activity::query()->where('log_name', 'settings')->where('properties->school_id', $schoolId);
        if (isset($filters['group'])) {
            $query->where('properties->group', $filters['group']);
        }
        if (isset($filters['user_id'])) {
            $query->where('causer_id', $filters['user_id']);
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
