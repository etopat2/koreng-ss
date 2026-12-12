<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Identity\Models\Device;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SyncPullRequest;
use App\Http\Requests\Api\V1\SyncPushRequest;
use App\Http\Requests\Api\V1\SyncResolveRequest;
use App\Http\Requests\Api\V1\SyncSnapshotRequest;
use App\Support\Sync\SyncService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SyncController extends Controller
{
    public function __construct(private readonly SyncService $sync) {}

    public function push(SyncPushRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();
        $device = $this->device($request);
        abort_unless($data['device_id'] === $device->client_device_id, 403, 'This device does not match your signed-in device.');
        $results = $this->sync->push($user, $device, $data['mutations'], $data['client_time']);
        $skew = (int) DB::table('sync_devices_state')->where('device_id', $device->id)->value('clock_skew_ms');

        return response()->json(['data' => ['results' => $results], 'meta' => ['clock_skew_ms' => $skew, 'clock_warning' => abs($skew) > 86_400_000, 'server_time' => now()->toIso8601String()]]);
    }

    public function pull(SyncPullRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();
        $cursor = (int) ($data['cursor'] ?? 0);
        $limit = (int) ($data['limit'] ?? 500);
        $changes = DB::table('sync_changes')->where('school_id', $user->school_id)->where('seq', '>', $cursor)->orderBy('seq')->limit($limit)->get();
        if ($changes->isEmpty()) {
            return response()->json(['data' => ['records' => []], 'meta' => ['next_cursor' => $cursor, 'has_more' => false, 'server_time' => now()->toIso8601String()]]);
        }
        $latest = $changes->groupBy(fn ($change) => $change->collection.':'.$change->record_id)->map(fn ($rows) => $rows->last());
        $results = [];
        foreach ($latest as $change) {
            $config = config("sync.collections.{$change->collection}");
            if (! is_array($config)) {
                continue;
            }
            if (! $user->can($config['permissions']['read'])) {
                $results[] = ['collection' => $change->collection, 'id' => $change->record_id, 'op' => 'evict'];

                continue;
            }
            $model = $config['model'];
            $record = $model::withTrashed()->find($change->record_id);
            if (! $record || ! app($config['scope'])->apply($model::withTrashed(), $user)->whereKey($change->record_id)->exists() || ! app($config['handler'])->authorize($user, 'read', $record)) {
                $results[] = ['collection' => $change->collection, 'id' => $change->record_id, 'op' => 'evict'];

                continue;
            }
            $results[] = $this->sync->envelope($change->collection, $record);
        }
        $next = (int) $changes->last()->seq;
        $more = DB::table('sync_changes')->where('school_id', $user->school_id)->where('seq', '>', $next)->exists();
        DB::table('sync_devices_state')->where(['school_id' => $user->school_id, 'device_id' => $this->device($request)->id])->update(['last_cursor' => $next, 'last_synced_at' => now(), 'updated_at' => now()]);

        return response()->json(['data' => ['records' => $results], 'meta' => ['next_cursor' => $next, 'has_more' => $more, 'server_time' => now()->toIso8601String()]]);
    }

    public function snapshot(SyncSnapshotRequest $request): JsonResponse
    {
        $data = $request->validated();
        $config = config('sync.collections.'.$data['collection']);
        abort_unless(is_array($config) && $request->user()->can($config['permissions']['read']), 403, 'You do not have permission to download these records.');
        $model = $config['model'];
        $scope = app($config['scope']);
        $limit = (int) ($data['limit'] ?? 200);
        $offset = isset($data['page']) ? max(0, (int) base64_decode($data['page'], true)) : 0;
        $base = $scope->apply($model::query(), $request->user())->orderBy('id');
        $total = (clone $base)->count();
        $records = $base->offset($offset)->limit($limit)->get()->map(fn (Model $record) => $this->sync->envelope($data['collection'], $record))->all();
        $nextOffset = $offset + count($records);

        return response()->json(['data' => ['records' => $records], 'meta' => ['collection' => $data['collection'], 'page' => $nextOffset < $total ? base64_encode((string) $nextOffset) : null, 'total' => $total, 'downloaded' => $nextOffset, 'has_more' => $nextOffset < $total]]);
    }

    public function conflicts(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('cms.edit'), 403);
        $rows = DB::table('sync_conflicts')->where('school_id', $request->user()->school_id)->whereNull('resolved_at')->orderBy('created_at')->paginate(50);

        return response()->json(['data' => $rows->items(), 'meta' => ['current_page' => $rows->currentPage(), 'last_page' => $rows->lastPage()]]);
    }

    public function resolve(SyncResolveRequest $request, string $id): JsonResponse
    {
        abort_unless($request->user()->can('cms.edit'), 403);
        $conflict = DB::table('sync_conflicts')->where('school_id', $request->user()->school_id)->where('id', $id)->whereNull('resolved_at')->first();
        abort_unless($conflict !== null, 404);
        $config = config('sync.collections.'.$conflict->collection);
        abort_unless(is_array($config), 404);
        $record = $config['model']::query()->findOrFail($conflict->record_id);
        $value = json_decode($request->input('choice') === 'client' ? $conflict->client_value : $conflict->server_value, true);
        $record->setAttribute($conflict->field, $value);
        $record->version = ((int) $record->version) + 1;
        $record->save();
        DB::table('sync_conflicts')->where('id', $id)->update(['resolved_by' => $request->user()->id, 'resolution' => $request->input('choice'), 'resolved_at' => now(), 'updated_at' => now()]);
        activity('sync')->causedBy($request->user())->performedOn($record)->withProperties(['conflict_id' => $id, 'choice' => $request->input('choice')])->log('sync.conflict.resolved');

        return response()->json(['data' => ['record' => $this->sync->envelope($conflict->collection, $record)], 'meta' => []]);
    }

    public function health(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('audit.view') || $request->user()->can('settings.manage'), 403);
        $school = $request->user()->school_id;

        return response()->json(['data' => [
            'pending_changes' => DB::table('sync_changes')->where('school_id', $school)->count(),
            'pending_conflicts' => DB::table('sync_conflicts')->where('school_id', $school)->whereNull('resolved_at')->count(),
            'active_devices' => Device::query()->whereNull('revoked_at')->count(),
            'last_sync_at' => DB::table('sync_devices_state')->where('school_id', $school)->max('last_synced_at'),
        ], 'meta' => []]);
    }

    private function device(Request $request): Device
    {
        $token = $request->user()->currentAccessToken();
        abort_unless($token->device_id !== null, 401, 'Please sign in again to sync this device.');

        return Device::query()->whereKey($token->device_id)->where('user_id', $request->user()->id)->firstOrFail();
    }
}
