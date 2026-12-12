<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuditEntry as AuditEntryResource;
use App\Models\School;
use Illuminate\Http\JsonResponse;
use Spatie\Activitylog\Models\Activity;

class AuditController extends Controller
{
    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Activity::class);
        $schoolId = School::currentId();
        $entries = Activity::query()->where('log_name', 'settings')
            ->where('properties->school_id', $schoolId)->latest()->paginate(50);

        return response()->json([
            'data' => $entries->getCollection()->map(fn (Activity $entry): array => (new AuditEntryResource($entry))->resolve()),
            'meta' => ['current_page' => $entries->currentPage(), 'last_page' => $entries->lastPage()],
        ]);
    }
}
