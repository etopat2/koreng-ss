<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Settings\Models\Setting;
use App\Http\Controllers\Controller;
use App\Support\SchoolPay\SchoolPayGateway;
use App\Support\Settings\SettingStore;
use App\Support\Sms\AfricasTalkingGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class IntegrationSettingsController extends Controller
{
    public function show(string $provider, SettingStore $settings): JsonResponse
    {
        $this->authorize('viewAny', Setting::class);
        abort_unless(in_array($provider, ['sms', 'schoolpay'], true), 404);
        $data = $settings->group($provider);
        $lastTest = $data['last_test_at'] ?? null;
        $data['last_test_at'] = $lastTest ?: null;
        $data['status'] = ! ($data['enabled'] ?? true) ? 'manual' : (($data['live_enabled'] ?? false) ? 'live' : 'simulation');
        $data['readiness'] = $provider === 'sms'
            ? ['module_enabled' => (bool) ($data['enabled'] ?? false), 'username' => (bool) data_get($data, 'username.configured'), 'api_key' => (bool) data_get($data, 'api_key.configured'), 'sender_id' => trim((string) ($data['sender_id'] ?? '')) !== '', 'recent_test' => $this->recentTest($lastTest)]
            : ['school_code' => trim((string) ($data['school_code'] ?? '')) !== '', 'api_password' => (bool) data_get($data, 'api_password.configured'), 'recent_test' => $this->recentTest($lastTest), 'recent_backup' => $this->recentBackup()];

        return response()->json(['data' => $data, 'meta' => []]);
    }

    public function test(string $provider, Request $request, SettingStore $settings, AfricasTalkingGateway $sms, SchoolPayGateway $schoolPay): JsonResponse
    {
        abort_unless($request->user()?->can('settings.manage'), 403);
        abort_unless(in_array($provider, ['sms', 'schoolpay'], true), 404);
        if ($provider === 'sms') {
            $data = $request->validate(['recipient' => ['required', 'string', 'regex:/^\+256[0-9]{9}$/'], 'message' => ['required', 'string', 'max:160']]);
            abort_unless((string) $request->user()->phone === $data['recipient'], 422, 'Test SMS can only be sent to the administrator’s saved phone number.');
            $result = $sms->send($data['recipient'], $data['message']);
            abort_unless($result['accepted'], 422, $result['detail']);
        } else {
            $schoolPay->fetch(now()->subDay()->toDateString(), now()->subDay()->toDateString());
        }
        $testedAt = now()->toIso8601String();
        $settings->update($provider, ['last_test_at' => $testedAt], true);

        return response()->json(['data' => ['success' => true, 'tested_at' => $testedAt, 'message' => 'Connection test succeeded. Live sending remains off until separately approved.'], 'meta' => []]);
    }

    public function live(string $provider, Request $request, SettingStore $settings): JsonResponse
    {
        abort_unless($request->user()?->can('settings.manage'), 403);
        abort_unless(in_array($provider, ['sms', 'schoolpay'], true), 404);
        $turningOn = $request->boolean('enabled');
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'password' => [$turningOn ? 'required' : 'nullable', 'string'],
            'confirmation' => [$turningOn ? 'required' : 'nullable', 'string'],
            'readiness' => ['sometimes', 'array'],
        ]);
        if ($turningOn) {
            abort_unless(Hash::check((string) $data['password'], (string) $request->user()->getAuthPassword()), 422, 'The administrator password did not match.');
            $phrase = $provider === 'sms' ? 'ENABLE LIVE SMS' : 'ENABLE LIVE SCHOOLPAY';
            abort_unless($data['confirmation'] === $phrase, 422, 'Type the confirmation words exactly as shown.');
            $readiness = $this->readiness($provider, $settings);
            $checks = $data['readiness'] ?? [];
            $requiredChecks = $provider === 'sms' ? ['quiet_hours', 'opt_outs', 'consent', 'cost_review'] : ['sync_health', 'manual_process', 'official_endpoint_review'];
            $allChecksDone = collect($requiredChecks)->every(fn (string $item): bool => ($checks[$item] ?? false) === true);
            if (! $readiness['credentials'] || ! $readiness['tested'] || ($provider === 'sms' && ! ($readiness['module'] ?? false)) || ($provider === 'schoolpay' && ! $this->recentBackup()) || ! $allChecksDone) {
                throw ValidationException::withMessages(['readiness' => 'Complete the readiness checks and run a successful connection test within the last 10 minutes.']);
            }
        }
        $settings->update($provider, ['live_enabled' => (bool) $data['enabled']], true);
        activity('integrations')->event('integration.live-switch')->causedBy($request->user())
            ->withProperties(['provider' => $provider, 'enabled' => (bool) $data['enabled'], 'school_id' => $request->user()->school_id])
            ->log('Integration live switch changed');

        return response()->json(['data' => ['live_enabled' => (bool) $data['enabled']], 'meta' => []]);
    }

    public function balance(Request $request, SettingStore $settings, AfricasTalkingGateway $sms): JsonResponse
    {
        abort_unless($request->user()?->can('settings.manage'), 403);
        abort_unless((bool) $settings->get('sms.live_enabled', false), 409, 'Balance checks are available only after live SMS is approved.');

        return response()->json(['data' => $sms->balance(), 'meta' => []]);
    }

    /** @return array{credentials: bool, tested: bool, module?: bool} */
    private function readiness(string $provider, SettingStore $settings): array
    {
        $lastTest = $settings->get($provider.'.last_test_at');
        $tested = is_string($lastTest) && $lastTest !== '' && now()->diffInMinutes($lastTest) <= 10;
        if ($provider === 'sms') {
            return ['credentials' => (bool) $settings->get('sms.username') && (bool) $settings->get('sms.api_key'), 'tested' => $tested, 'module' => (bool) $settings->get('sms.enabled')];
        }

        return ['credentials' => (bool) $settings->get('schoolpay.school_code') && (bool) $settings->get('schoolpay.api_password'), 'tested' => $tested];
    }

    private function recentTest(mixed $lastTest): bool
    {
        return is_string($lastTest) && $lastTest !== '' && now()->diffInMinutes($lastTest) <= 10;
    }

    private function recentBackup(): bool
    {
        $directory = storage_path('app/backups');
        if (! is_dir($directory)) {
            return false;
        }
        foreach (glob($directory.'/koreng-*.zip') ?: [] as $file) {
            if (is_file($file) && filesize($file) > 0 && filemtime($file) >= now()->subHours(48)->getTimestamp()) {
                return true;
            }
        }

        return false;
    }
}
