<?php

declare(strict_types=1);

namespace App\Support\Settings;

use App\Domain\Settings\Models\Setting;
use App\Models\School;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SettingStore
{
    public function __construct(private readonly SettingRegistry $registry) {}

    public function get(string $key, mixed $default = null): mixed
    {
        $key = $this->registry->canonicalKey($key);
        if (! Schema::hasTable('settings')) {
            return $default ?? $this->registry->get($key)?->default;
        }

        $definition = $this->registry->get($key);
        $schoolId = School::currentId();
        if ($schoolId === null) {
            return $default ?? $definition?->default;
        }

        $value = Cache::remember($this->cacheKey($schoolId, $key), 300, function () use ($key, $definition): mixed {
            [$group, $name] = array_pad(explode('.', $key, 2), 2, '');
            $stored = Setting::query()->where('group', $group)->where('key', $name)->first()?->value;
            if ($stored === null) {
                return $definition?->default;
            }

            return $definition?->sensitive ? Crypt::decryptString((string) $stored) : $stored;
        });

        return $value ?? $default ?? $definition?->default;
    }

    /** @return array<string, mixed> */
    public function group(string $group, bool $publicOnly = false): array
    {
        $values = [];
        foreach ($this->registry->group($group) as $key => $definition) {
            if ($publicOnly && ! $definition->public) {
                continue;
            }
            $shortKey = substr($key, strlen($group) + 1);
            $canonicalKey = $this->registry->canonicalKey($key);
            $values[$shortKey] = $definition->sensitive ? ['configured' => (bool) $this->get($canonicalKey)] : $this->get($canonicalKey);
        }

        return $values;
    }

    /** @param array<string, mixed> $values
     * @return array<string, mixed>
     */
    public function update(string $group, array $values, bool $guardedLiveSwitch = false): array
    {
        $rules = [];
        $definitions = [];
        $names = [];
        $validationValues = [];
        foreach ($values as $name => $value) {
            $key = $this->registry->canonicalKey($group.'.'.$name);
            if (! $guardedLiveSwitch && in_array($key, ['features.sms.live_enabled', 'schoolpay.live_enabled'], true) && filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
                throw ValidationException::withMessages(['live_enabled' => 'Use the guarded integration approval flow to turn on live connections.']);
            }
            if (! $guardedLiveSwitch && in_array($key, ['sms.last_test_at', 'schoolpay.last_test_at'], true) && is_string($value) && trim($value) !== '') {
                throw ValidationException::withMessages(['last_test_at' => 'Only a successful provider test can update this time.']);
            }
            $definition = $this->registry->get($key);
            if ($definition === null) {
                throw ValidationException::withMessages(['settings' => 'This setting is not recognised.']);
            }
            $definitions[$key] = $definition;
            $validationName = str_replace('.', '__', (string) $name);
            $names[$validationName] = (string) $name;
            $validationValues[$validationName] = $value;
            $rules[$validationName] = $definition->validation['value'] ?? 'nullable';
        }

        $validated = Validator::make($validationValues, $rules, [
            'value.required' => 'Please enter a value.',
            'value.boolean' => 'Choose on or off.',
            'value.integer' => 'Enter a whole number.',
            'value.email' => 'Enter a valid email address.',
        ])->validate();

        $schoolId = School::currentId();
        abort_if($schoolId === null, 409, 'Set up the school before changing settings.');
        $schoolProfile = [];

        foreach ($validated as $validationName => $value) {
            $name = $names[$validationName];
            $key = $this->registry->canonicalKey($group.'.'.$name);
            $definition = $definitions[$key];
            [$settingGroup, $settingKey] = explode('.', $key, 2);
            $setting = Setting::query()->firstOrNew(['group' => $settingGroup, 'key' => $settingKey]);
            $oldValue = $setting->exists ? ($definition->sensitive ? '••••••' : $setting->value) : $definition->default;
            $setting->value = $definition->sensitive ? Crypt::encryptString((string) $value) : $value;
            $setting->version = (int) ($setting->version ?? 0) + 1;
            $setting->save();
            $schoolColumn = match ($settingKey) {
                'name', 'motto', 'established_year', 'village', 'parish', 'sub_county', 'district', 'country' => $settingKey,
                default => null,
            };
            if ($group === 'school' && $schoolColumn !== null) {
                $schoolProfile[$schoolColumn] = $value;
            }
            activity('settings')->event('settings.updated')->performedOn($setting)->causedBy(auth()->user())
                ->withProperties([
                    'group' => $group,
                    'key' => $settingKey,
                    'school_id' => $schoolId,
                    'old' => $definition->sensitive ? '••••••' : $oldValue,
                    'new' => $definition->sensitive ? '••••••' : $value,
                    'device' => request()->header('X-Device-Id'),
                    'ip' => request()->ip(),
                ])->log('School setting changed');
            Cache::forget($this->cacheKey($schoolId, $key));
        }

        if ($schoolProfile !== []) {
            $school = School::query()->find($schoolId);
            if ($school !== null && $school->only(array_keys($schoolProfile)) !== $schoolProfile) {
                $school->fill($schoolProfile);
                $school->version++;
                $school->save();
            }
        }

        return $this->group($group);
    }

    private function cacheKey(string $schoolId, string $key): string
    {
        return "settings:{$schoolId}:{$key}";
    }
}
