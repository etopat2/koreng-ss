<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Settings\Models\Setting;
use App\Http\Controllers\Controller;
use App\Models\School;
use App\Support\Settings\SettingRegistry;
use App\Support\Settings\SettingStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SettingsDataController extends Controller
{
    public function export(Request $request, SettingRegistry $registry, SettingStore $settings): JsonResponse
    {
        $this->authorize('viewAny', Setting::class);
        $data = [];
        foreach ($registry->all() as $key => $definition) {
            if (! $definition->sensitive) {
                $data[$definition->group][substr($key, strlen($definition->group) + 1)] = $settings->get($key);
            }
        }

        return response()->json(['format' => 'kss-settings-v1', 'school_id' => School::currentId(), 'exported_at' => now()->toIso8601String(), 'data' => $data]);
    }

    public function import(Request $request, SettingRegistry $registry, SettingStore $settings): JsonResponse
    {
        $this->authorize('update', Setting::class);
        $input = $request->validate(['format' => ['required', 'in:kss-settings-v1'], 'data' => ['required', 'array'], 'dry_run' => ['required', 'boolean']]);
        $diff = [];
        $validatedGroups = [];
        foreach ($input['data'] as $group => $values) {
            abort_if(! is_string($group) || $registry->group($group) === [] || ! is_array($values), 422, 'The settings file contains an unknown section.');
            $rules = [];
            foreach ($values as $name => $value) {
                $definition = $registry->get($group.'.'.$name);
                abort_if($definition === null || $definition->sensitive, 422, 'The settings file contains an unsupported or private value.');
                $rules[$name] = $definition->validation['value'] ?? 'nullable';
                $current = $settings->get($group.'.'.$name);
                if ($current !== $value) {
                    $diff[$group][$name] = ['current' => $current, 'incoming' => $value];
                }
            }
            $validatedGroups[$group] = Validator::make($values, $rules)->validate();
        }

        if (! $input['dry_run']) {
            DB::transaction(function () use ($validatedGroups, $settings): void {
                foreach ($validatedGroups as $group => $values) {
                    $settings->update($group, $values);
                }
            });
        }

        return response()->json(['data' => ['dry_run' => $input['dry_run'], 'changes' => $diff], 'meta' => []]);
    }
}
