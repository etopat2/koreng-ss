<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Club;
use App\Models\ColourSet;
use App\Models\GradingScheme;
use App\Models\House;
use App\Models\ReportFormat;
use App\Models\School;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdvancedSettingsController extends Controller
{
    private const COLLECTIONS = [
        'houses' => House::class,
        'clubs' => Club::class,
        'colours' => ColourSet::class,
        'schemes' => GradingScheme::class,
        'formats' => ReportFormat::class,
    ];

    public function index(Request $request, string $collection): JsonResponse
    {
        abort_unless($request->user()?->can('settings.view') || $request->user()?->can('settings.manage') || $request->user()?->can('academics.view') || $request->user()?->can('academics.manage'), 403);
        abort_unless(isset(self::COLLECTIONS[$collection]), 404);
        $model = self::COLLECTIONS[$collection];
        $query = $model::query();
        if ($collection === 'schemes') {
            $query->with(['bands', 'aggregationRules']);
        }
        $items = $query->orderBy('created_at')->get()->map(function ($item) use ($collection): array {
            $data = $item->toArray();
            if ($collection === 'colours') {
                $data['usage_count'] = 0;
            }

            return $data;
        });

        return response()->json(['data' => $items, 'meta' => []]);
    }

    public function store(Request $request, string $collection): JsonResponse
    {
        abort_unless($request->user()?->can('settings.manage') || $request->user()?->can('academics.manage'), 403);
        abort_unless(isset(self::COLLECTIONS[$collection]) && ! in_array($collection, ['schemes', 'formats'], true), 404);
        $data = $this->validateRecord($request, $collection);
        $record = self::COLLECTIONS[$collection]::query()->create($data);
        $this->audit($request, $collection, null, $record->getAttributes(), $record);

        return response()->json(['data' => $record, 'meta' => []], 201);
    }

    public function update(Request $request, string $collection, string $id): JsonResponse
    {
        abort_unless($request->user()?->can('settings.manage') || $request->user()?->can('academics.manage'), 403);
        abort_unless(isset(self::COLLECTIONS[$collection]) && ! in_array($collection, ['schemes', 'formats'], true), 404);
        $record = self::COLLECTIONS[$collection]::query()->findOrFail($id);
        $data = $this->validateRecord($request, $collection, $record->getKey());
        $old = $record->getAttributes();
        $record->fill($data)->setAttribute('version', (int) $record->getAttribute('version') + 1)->save();
        $this->audit($request, $collection, $old, $record->fresh()->getAttributes(), $record);

        return response()->json(['data' => $record->fresh(), 'meta' => []]);
    }

    public function copyScheme(Request $request, GradingScheme $scheme): JsonResponse
    {
        abort_unless($request->user()?->can('settings.manage') || $request->user()?->can('academics.manage'), 403);
        $scheme->load(['bands', 'aggregationRules']);
        $sourceCode = (string) $scheme->getAttribute('code');
        $base = $sourceCode.'-COPY';
        $number = 1;
        while (GradingScheme::query()->where('code', $base.'-'.$number)->exists()) {
            $number++;
        }
        $copy = DB::transaction(function () use ($scheme, $base, $number): GradingScheme {
            $copy = GradingScheme::query()->create([
                'code' => $base.'-'.$number,
                'name' => $scheme->getAttribute('name').' (copy)',
                'description' => $scheme->getAttribute('description'),
                'configuration' => $scheme->getAttribute('configuration'),
                'active' => true,
            ]);
            foreach ($scheme->bands as $band) {
                $copy->bands()->create($band->only(['code', 'label', 'minimum', 'maximum', 'points', 'descriptor', 'sort_order']));
            }
            foreach ($scheme->aggregationRules as $rule) {
                $copy->aggregationRules()->create(['code' => $rule->getAttribute('code'), 'configuration' => $rule->getAttribute('configuration')]);
            }

            return $copy->load(['bands', 'aggregationRules']);
        });
        $this->audit($request, 'schemes', null, $copy->getAttributes(), $copy);

        return response()->json(['data' => $copy, 'meta' => ['source' => $sourceCode]], 201);
    }

    public function updateCopiedScheme(Request $request, GradingScheme $scheme): JsonResponse
    {
        abort_unless($request->user()?->can('settings.manage') || $request->user()?->can('academics.manage'), 403);
        abort_unless(str_contains($scheme->code, '-COPY-'), 403, 'Make a copy before changing a grading system.');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'configuration' => ['sometimes', 'array'],
            'bands' => ['required', 'array', 'min:1'],
            'bands.*.id' => ['nullable', 'ulid'],
            'bands.*.code' => ['required', 'string', 'max:16'],
            'bands.*.label' => ['required', 'string', 'max:80'],
            'bands.*.minimum' => ['required', 'numeric', 'between:0,100'],
            'bands.*.maximum' => ['required', 'numeric', 'between:0,100', 'gte:bands.*.minimum'],
            'bands.*.points' => ['nullable', 'integer', 'between:0,99'],
            'bands.*.descriptor' => ['nullable', 'string', 'max:500'],
            'bands.*.sort_order' => ['required', 'integer', 'between:0,999'],
            'aggregation_rules' => ['sometimes', 'array'],
            'aggregation_rules.*.id' => ['nullable', 'ulid'],
            'aggregation_rules.*.code' => ['required_with:aggregation_rules', 'string', 'max:32'],
            'aggregation_rules.*.configuration' => ['required_with:aggregation_rules', 'array'],
        ]);
        $old = $scheme->load('bands')->toArray();
        DB::transaction(function () use ($scheme, $data): void {
            $scheme->fill(['name' => $data['name'], 'description' => $data['description'] ?? null, 'configuration' => $data['configuration'] ?? $scheme->getAttribute('configuration')])->setAttribute('version', (int) $scheme->getAttribute('version') + 1)->save();
            $keep = [];
            foreach ($data['bands'] as $bandData) {
                $id = $bandData['id'] ?? null;
                unset($bandData['id']);
                $band = $id ? $scheme->bands()->whereKey($id)->firstOrFail() : $scheme->bands()->make();
                $band->fill($bandData)->setAttribute('version', (int) ($band->getAttribute('version') ?? 0) + 1)->save();
                $keep[] = $band->getKey();
            }
            $scheme->bands()->whereNotIn('id', $keep)->delete();
            if (isset($data['aggregation_rules'])) {
                $ruleIds = [];
                foreach ($data['aggregation_rules'] as $ruleData) {
                    $id = $ruleData['id'] ?? null;
                    unset($ruleData['id']);
                    $rule = $id ? $scheme->aggregationRules()->whereKey($id)->firstOrFail() : $scheme->aggregationRules()->make();
                    $rule->fill($ruleData)->setAttribute('version', (int) ($rule->getAttribute('version') ?? 0) + 1)->save();
                    $ruleIds[] = $rule->getKey();
                }
                $scheme->aggregationRules()->whereNotIn('id', $ruleIds)->delete();
            }
        });
        $scheme->refresh()->load(['bands', 'aggregationRules']);
        $this->audit($request, 'schemes', $old, $scheme->toArray(), $scheme);

        return response()->json(['data' => $scheme, 'meta' => []]);
    }

    /** @return array<string, mixed> */
    private function validateRecord(Request $request, string $collection, ?string $ignore = null): array
    {
        $rules = match ($collection) {
            'houses' => ['name' => ['required', 'string', 'max:120'], 'colour' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'second_colour' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'motto' => ['nullable', 'string', 'max:255'], 'master' => ['nullable', 'string', 'max:190'], 'crest' => ['nullable', 'string', 'max:2048']],
            'clubs' => ['name' => ['required', 'string', 'max:120'], 'patron' => ['nullable', 'string', 'max:190'], 'meeting_day' => ['nullable', Rule::in(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'])], 'colour' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'description' => ['nullable', 'string', 'max:2000']],
            'colours' => ['kind' => ['required', Rule::in(['class', 'house', 'club', 'sport', 'other'])], 'name' => ['required', 'string', 'max:80'], 'hex' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'active' => ['sometimes', 'boolean']],
            default => abort(404),
        };
        $rules['name'][] = Rule::unique(match ($collection) {
            'houses' => 'houses', 'clubs' => 'clubs', default => 'colour_sets'
        }, 'name')->where('school_id', School::currentId())->ignore($ignore);

        return $request->validate($rules, ['colour.regex' => 'Choose a six-digit colour such as #23405F.', 'hex.regex' => 'Choose a six-digit colour such as #23405F.']);
    }

    /** @param array<string, mixed>|null $old
     * @param  array<string, mixed>  $new
     */
    private function audit(Request $request, string $collection, ?array $old, array $new, object $record): void
    {
        activity('settings')->event('advanced.settings.changed')->causedBy($request->user())->performedOn($record)
            ->withProperties(['group' => 'academics', 'collection' => $collection, 'old' => $old, 'new' => $new, 'device' => $request->header('X-Device-Id'), 'ip' => $request->ip()])
            ->log('School setup records changed');
    }
}
