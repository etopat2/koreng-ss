<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Identity\Models\Device;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureDeviceActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->user()?->currentAccessToken();
        if ($token instanceof PersonalAccessToken && $token->device_id) {
            $device = Device::query()->find($token->device_id);
            if ($device === null || $device->revoked_at !== null || $device->user_id !== $request->user()->getKey()) {
                return response()->json(['message' => 'This device has been signed out. Please sign in again.', 'code' => 'device_revoked', 'errors' => []], 401);
            }
            $now = now();
            $device->forceFill(['last_seen_at' => $now])->save();
            $token->forceFill(['last_used_at' => $now, 'expires_at' => $now->copy()->addDays(30)])->save();
            $request->user()->forceFill(['last_seen_at' => $now])->save();
        }

        return $next($request);
    }
}
