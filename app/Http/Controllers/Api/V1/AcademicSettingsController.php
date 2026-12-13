<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicCalendarEvent;
use App\Models\AcademicYear;
use App\Models\Level;
use App\Models\School;
use App\Models\Stream;
use App\Models\Subject;
use App\Models\SubjectCombination;
use App\Models\Term;
use App\Support\Settings\Features;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AcademicSettingsController extends Controller
{
    private const COLLECTIONS = ['years' => AcademicYear::class, 'terms' => Term::class, 'events' => AcademicCalendarEvent::class, 'levels' => Level::class, 'streams' => Stream::class, 'subjects' => Subject::class, 'combinations' => SubjectCombination::class];

    public function index(string $collection): JsonResponse
    {
        $model = $this->model($collection);
        abort_unless(request()->user()?->can('academics.view') || request()->user()?->can('academics.manage'), 403);
        if ($collection === 'combinations') {
            abort_unless(app(Features::class)->enabled('alevel'), 404);
        }
        $query = $model::query()->orderBy('created_at');
        if ($collection === 'terms') {
            $query->with('academicYear');
        }
        if ($collection === 'streams') {
            $query->with('level');
        }

        return response()->json(['data' => $query->get(), 'meta' => []]);
    }

    public function store(Request $request, string $collection): JsonResponse
    {
        $model = $this->model($collection);
        abort_unless($request->user()?->can('academics.manage'), 403);
        $data = $this->validated($request, $collection);
        $this->guardAlevel($collection, $data);
        $record = DB::transaction(function () use ($collection, $data, $model): Model {
            if ($collection === 'years' && ($data['active'] ?? false)) {
                $this->deactivateOtherYears();
            }

            return $model::query()->create($data);
        });
        $this->logChange($collection, null, $record->getAttributes(), $record);

        return response()->json(['data' => $record->fresh(), 'meta' => []], 201);
    }

    public function update(Request $request, string $collection, string $id): JsonResponse
    {
        $model = $this->model($collection);
        $record = $model::query()->findOrFail($id);
        abort_unless($request->user()?->can('academics.manage'), 403);
        $data = $this->validated($request, $collection, $record->getKey());
        $this->guardAlevel($collection, $data, $record);
        $old = $record->getAttributes();
        DB::transaction(function () use ($collection, $data, $record): void {
            if ($collection === 'years' && ($data['active'] ?? false)) {
                $this->deactivateOtherYears($record->getKey());
            }
            $record->fill($data);
            $record->version++;
            $record->save();
        });
        $this->logChange($collection, $old, $record->fresh()->getAttributes(), $record);

        return response()->json(['data' => $record->fresh(), 'meta' => []]);
    }

    private function model(string $collection): string
    {
        abort_unless(isset(self::COLLECTIONS[$collection]), 404);

        return self::COLLECTIONS[$collection];
    }

    /** @param array<string, mixed> $data */
    private function guardAlevel(string $collection, array $data, ?Model $record = null): void
    {
        $features = app(Features::class);
        if ($collection === 'combinations') {
            abort_unless($features->enabled('alevel'), 404);
        }

        if ($collection === 'levels') {
            $stage = $data['stage'] ?? ($record instanceof Level ? $record->stage : null);
            $active = $data['active'] ?? ($record instanceof Level ? $record->active : false);
            if ($stage === 'A' && $active && ! $features->enabled('alevel')) {
                throw ValidationException::withMessages(['active' => 'Turn on the A-Level feature before activating S5 or S6.']);
            }
        }
    }

    /** @param array<string, mixed>|null $old
     * @param  array<string, mixed>  $new
     */
    private function logChange(string $collection, ?array $old, array $new, Model $record): void
    {
        activity('settings')->event($old === null ? 'academic.settings.created' : 'academic.settings.updated')
            ->performedOn($record)
            ->causedBy(request()->user())
            ->withProperties([
                'group' => in_array($collection, ['years', 'terms', 'events'], true) ? 'calendar' : 'academics',
                'collection' => $collection,
                'record_id' => $record->getKey(),
                'school_id' => $record->getAttribute('school_id'),
                'old' => $old,
                'new' => $new,
                'device' => request()->header('X-Device-Id'),
                'ip' => request()->ip(),
            ])->log('Academic settings changed');
    }

    private function deactivateOtherYears(?string $exceptId = null): void
    {
        $years = AcademicYear::query()->where('active', true);
        if ($exceptId !== null) {
            $years->whereKeyNot($exceptId);
        }

        foreach ($years->get() as $year) {
            $old = $year->getAttributes();
            $year->active = false;
            $year->setAttribute('version', (int) $year->getAttribute('version') + 1);
            $year->save();
            $this->logChange('years', $old, $year->getAttributes(), $year);
        }
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, string $collection, ?string $ignore = null): array
    {
        $unique = fn (string $table, string $column = 'name') => Rule::unique($table, $column)->where('school_id', School::currentId())->ignore($ignore);
        $rules = match ($collection) {
            'years' => ['name' => ['required', 'string', 'max:20', $unique('academic_years')], 'starts_on' => ['nullable', 'date'], 'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'], 'active' => ['sometimes', 'boolean']],
            'terms' => ['academic_year_id' => ['required', 'ulid', Rule::exists('academic_years', 'id')->where('school_id', School::currentId())], 'number' => ['required', 'integer', 'between:1,4'], 'name' => ['required', 'string', 'max:80'], 'starts_on' => ['nullable', 'date'], 'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on']],
            'events' => ['kind' => ['required', Rule::in(['holiday', 'exam_window', 'results_release', 'event'])], 'name' => ['required', 'string', 'max:160'], 'starts_on' => ['required', 'date'], 'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'], 'description' => ['nullable', 'string', 'max:2000']],
            'levels' => ['code' => ['required', 'string', 'max:8', $unique('levels', 'code')], 'name' => ['required', 'string', 'max:80'], 'stage' => ['required', Rule::in(['O', 'A'])], 'active' => ['sometimes', 'boolean'], 'sort_order' => ['sometimes', 'integer', 'between:0,99']],
            'streams' => ['level_id' => ['required', 'ulid', Rule::exists('levels', 'id')->where('school_id', School::currentId())], 'name' => ['required', 'string', 'max:80'], 'code' => ['nullable', 'string', 'max:16'], 'active' => ['sometimes', 'boolean']],
            'subjects' => ['code' => ['required', 'string', 'max:20', $unique('subjects', 'code')], 'name' => ['required', 'string', 'max:120'], 'type' => ['required', Rule::in(['compulsory', 'elective', 'optional'])], 'level_availability' => ['nullable', 'array'], 'a_level_kind' => ['nullable', Rule::in(['principal', 'subsidiary'])], 'active' => ['sometimes', 'boolean']],
            'combinations' => ['code' => ['required', 'string', 'max:16', $unique('subject_combinations', 'code')], 'name' => ['required', 'string', 'max:120'], 'subjects' => ['required', 'array', 'min:2'], 'subjects.*' => ['string', 'max:20'], 'active' => ['sometimes', 'boolean']],
            default => abort(404),
        };

        return $request->validate($rules, ['ends_on.after_or_equal' => 'The end date must be on or after the start date.']);
    }
}
