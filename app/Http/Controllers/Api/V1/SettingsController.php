<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Settings\Models\Setting;
use App\Http\Controllers\Controller;
use App\Support\Settings\SettingRegistry;
use App\Support\Settings\SettingStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function reset(string $group, Request $request, SettingRegistry $registry, SettingStore $settings): JsonResponse
    {
        $this->authorize('update', Setting::class);
        abort_if($group !== 'all' && $registry->group($group) === [], 404);
        $expected = $group === 'all' ? 'RESET ALL SETTINGS' : 'RESET '.strtoupper($group);
        $request->validate(['confirmation' => ['required', 'string', 'in:'.$expected]]);
        $groups = $group === 'all' ? array_unique(array_map(fn ($definition) => $definition->group, $registry->all())) : [$group];
        $result = [];
        foreach ($groups as $name) {
            $defaults = [];
            foreach ($registry->group($name) as $key => $definition) {
                $defaults[substr($key, strlen($name) + 1)] = $definition->default;
            }
            $result[$name] = $settings->update($name, $defaults);
        }

        return response()->json(['data' => $result, 'meta' => []]);
    }

    public function public(SettingRegistry $registry, SettingStore $settings): JsonResponse
    {
        $data = [];
        foreach (array_unique(array_map(fn ($definition) => $definition->group, $registry->all())) as $group) {
            $groupData = $settings->group($group, true);
            if ($groupData !== []) {
                $data[$group] = $groupData;
            }
        }

        return response()->json(['data' => $data, 'meta' => []]);
    }

    public function show(string $group, SettingRegistry $registry, SettingStore $settings, Request $request): JsonResponse
    {
        abort_if($registry->group($group) === [], 404);
        $this->authorize('viewAny', Setting::class);

        return response()->json(['data' => $settings->group($group), 'meta' => []]);
    }

    public function update(string $group, Request $request, SettingRegistry $registry, SettingStore $settings): JsonResponse
    {
        abort_if($registry->group($group) === [], 404);
        $this->authorize('update', Setting::class);
        $values = $request->input('data');
        abort_unless(is_array($values), 422, 'Send the settings as a data object.');
        foreach ($values as $key => $value) {
            $canonical = app(SettingRegistry::class)->canonicalKey($group.'.'.$key);
            if (in_array($canonical, ['features.sms.live_enabled', 'schoolpay.live_enabled'], true) && filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
                abort(422, 'Use the guarded integration approval flow to turn on live connections.');
            }
        }

        return response()->json(['data' => $settings->update($group, $values), 'meta' => []]);
    }
}
