<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Identity\Models\Device;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Identity\PhoneNumber;
use App\Support\Settings\SettingRegistry;
use App\Support\Settings\SettingStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request, SettingRegistry $registry, SettingStore $settings): JsonResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:190'], 'password' => ['required', 'string'],
            'device_id' => ['required', 'string', 'max:120'], 'device_name' => ['required', 'string', 'max:120'],
            'platform' => ['nullable', 'string', 'max:60'],
        ], ['login.required' => 'Enter your username or phone number.', 'password.required' => 'Enter your password.']);

        $login = trim($data['login']);
        $normalized = str_contains($login, '@') ? null : (preg_match('/\d/', $login) ? (function () use ($login): ?string {
            try {
                return PhoneNumber::normalize($login);
            } catch (ValidationException) {
                return null;
            }
        })() : null);
        $user = User::query()->where(function ($query) use ($login, $normalized): void {
            $query->where('username', $login);
            if ($normalized !== null) {
                $query->orWhere('phone', $normalized);
            }
        })->first();

        if ($user === null || $user->status !== 'active' || ! Hash::check($data['password'], $user->password)) {
            activity('auth')->event('login.failed')->withProperties(['login' => $login, 'ip' => $request->ip(), 'device_id' => $data['device_id']])->log('Sign-in failed');
            throw ValidationException::withMessages(['login' => 'The sign-in details do not match an active account.']);
        }

        $now = now();
        $device = Device::query()->updateOrCreate(
            ['user_id' => $user->getKey(), 'client_device_id' => $data['device_id']],
            ['school_id' => $user->school_id, 'name' => $data['device_name'], 'platform' => $data['platform'] ?? null, 'last_seen_at' => $now, 'revoked_at' => null],
        );
        $token = $user->createToken($device->name, $user->getAllPermissions()->pluck('name')->values()->all(), $now->copy()->addDays(30));
        $token->accessToken->forceFill(['device_id' => $device->id])->save();
        $user->forceFill(['last_seen_at' => $now])->save();
        activity('auth')->event('login.succeeded')->causedBy($user)->withProperties(['ip' => $request->ip(), 'device_id' => $device->client_device_id, 'device_name' => $device->name])->log('Sign-in succeeded');

        return response()->json(['data' => [
            'token' => $token->plainTextToken,
            'user' => $this->userData($user),
            'roles' => $user->getRoleNames()->values(),
            'permissions' => $user->getAllPermissions()->pluck('name')->values(),
            'settings' => $this->publicSettings($registry, $settings),
            'must_change_password' => $user->must_change_password,
        ], 'meta' => ['device_id' => $device->client_device_id, 'expires_at' => $token->accessToken->expires_at->toIso8601String()]]);
    }

    public function me(Request $request, SettingRegistry $registry, SettingStore $settings): JsonResponse
    {
        $user = $request->user();

        return response()->json(['data' => ['user' => $this->userData($user), 'roles' => $user->getRoleNames()->values(), 'permissions' => $user->getAllPermissions()->pluck('name')->values(), 'settings' => $this->publicSettings($registry, $settings)], 'meta' => []]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        activity('auth')->event('logout')->causedBy($request->user())->withProperties(['ip' => $request->ip(), 'device_id' => $request->header('X-Device-Id')])->log('Signed out');

        return response()->json(['data' => ['message' => 'You have signed out.'], 'meta' => []]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $minimum = (int) setting('security.password_min_length', 12);
        $data = $request->validate(['current_password' => ['required', 'current_password'], 'password' => ['required', 'string', 'min:'.$minimum, 'confirmed']]);
        $request->user()->forceFill(['password' => Hash::make($data['password']), 'must_change_password' => false])->save();
        activity('auth')->event('password.changed')->causedBy($request->user())->withProperties(['ip' => $request->ip()])->log('Password changed');

        return response()->json(['data' => ['message' => 'Your password has been changed.'], 'meta' => []]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        if (User::query()->where('email', $data['email'])->exists()) {
            Password::sendResetLink(['email' => $data['email']]);
        }

        return response()->json(['data' => ['message' => 'If an account uses that email, a reset link will be sent.'], 'meta' => []]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'], 'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:'.(int) setting('security.password_min_length', 12), 'confirmed'],
        ]);
        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password): void {
            $user->forceFill(['password' => Hash::make($password), 'must_change_password' => false, 'remember_token' => Str::random(60)])->save();
            $user->tokens()->delete();
            activity('auth')->event('password.reset')->causedBy($user)->withProperties(['ip' => request()->ip()])->log('Password reset by email');
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'This reset link is no longer valid. Request a new one.']);
        }

        return response()->json(['data' => ['message' => 'Your password has been reset. You can now sign in.'], 'meta' => []]);
    }

    /** @return array<string, mixed> */
    private function userData(User $user): array
    {
        return ['id' => $user->id, 'name' => $user->name, 'username' => $user->username, 'phone' => $user->phone, 'email' => $user->email, 'status' => $user->status, 'must_change_password' => $user->must_change_password];
    }

    /** @return array<string, mixed> */
    private function publicSettings(SettingRegistry $registry, SettingStore $store): array
    {
        $data = [];
        foreach (array_unique(array_map(fn ($definition) => $definition->group, $registry->all())) as $group) {
            $groupData = $store->group($group, true);
            if ($groupData !== []) {
                $data[$group] = $groupData;
            }
        }

        return $data;
    }
}
