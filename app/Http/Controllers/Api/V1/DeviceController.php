<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Identity\Models\Device;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeviceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', User::class);
        $devices = Device::query()->with('user:id,name,username')->addSelect([
            'sync_last_at' => DB::table('sync_devices_state')->select('last_synced_at')->whereColumn('device_id', 'devices.id')->limit(1),
        ])->latest('last_seen_at')->paginate(50);

        return response()->json(['data' => $devices->items(), 'meta' => ['current_page' => $devices->currentPage(), 'last_page' => $devices->lastPage()]]);
    }

    public function report(Request $request): JsonResponse
    {
        $data = $request->validate([
            'app_version' => ['required', 'string', 'max:40'],
            'storage_used_bytes' => ['nullable', 'integer', 'min:0', 'max:1099511627776'],
            'storage_quota_bytes' => ['nullable', 'integer', 'min:0', 'max:1099511627776'],
            'queued_mutations' => ['required', 'integer', 'min:0', 'max:100000'],
            'queued_uploads' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);
        $token = $request->user()->currentAccessToken();
        abort_unless($token->device_id !== null, 401, 'Please sign in again to report this device.');
        $device = Device::query()->whereKey($token->device_id)->where('user_id', $request->user()->id)->firstOrFail();
        $device->forceFill([...$data, 'last_seen_at' => now(), 'last_reported_at' => now()])->save();

        return response()->json(['data' => ['reported' => true], 'meta' => []]);
    }

    public function revoke(Request $request, Device $device): JsonResponse
    {
        $this->authorize('update', $device->user);
        $device->forceFill(['revoked_at' => now()])->save();
        activity('auth')->event('device.revoked')->causedBy($request->user())->performedOn($device)->withProperties(['ip' => $request->ip()])->log('Device signed out remotely');

        return response()->json(['data' => ['message' => 'The device has been signed out.'], 'meta' => []]);
    }
}
