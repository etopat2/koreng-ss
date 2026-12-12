<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Identity\Models\Device;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', User::class);
        $devices = Device::query()->with('user:id,name,username')->latest('last_seen_at')->paginate(50);

        return response()->json(['data' => $devices->items(), 'meta' => ['current_page' => $devices->currentPage(), 'last_page' => $devices->lastPage()]]);
    }

    public function revoke(Request $request, Device $device): JsonResponse
    {
        $this->authorize('update', $device->user);
        $device->forceFill(['revoked_at' => now()])->save();
        activity('auth')->event('device.revoked')->causedBy($request->user())->performedOn($device)->withProperties(['ip' => $request->ip()])->log('Device signed out remotely');

        return response()->json(['data' => ['message' => 'The device has been signed out.'], 'meta' => []]);
    }
}
