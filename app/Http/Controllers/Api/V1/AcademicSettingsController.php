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
use App\Models\SchoolClass;
use App\Models\SubjectPaper;
use App\Models\Term;
use App\Support\Settings\Features;
use App\Support\Settings\SettingStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AcademicSettingsController extends Controller
{
    private const COLLECTIONS = ['years' => AcademicYear::class, 'terms' => Term::class, 'events' => AcademicCalendarEvent::class, 'levels' => Level::class, 'streams' => Stream::class, 'subjects' => Subject::class, 'papers' => SubjectPaper::class, 'classes' => SchoolClass::class, 'combinations' => SubjectCombination::class];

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
        if ($collection === 'classes') {
            $query->with(['academicYear', 'level', 'stream']);
        }
        if ($collection === 'papers') {
            $query->with('subject');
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

        $warning = $collection === 'classes' ? $this->duplicateColourWarning($record) : null;

        return response()->json(['data' => $record->fresh(), 'meta' => array_filter(['warning' => $warning])], 201);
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

        $warning = $collection === 'classes' ? $this->duplicateColourWarning($record) : null;

        return response()->json(['data' => $record->fresh(), 'meta' => array_filter(['warning' => $warning])]);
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

        if ($collection === 'classes') {
            $levelId = $data['level_id'] ?? ($record instanceof SchoolClass ? $record->level_id : null);
            $streamId = $data['stream_id'] ?? ($record instanceof SchoolClass ? $record->stream_id : null);
            if ($streamId && ! Stream::query()->whereKey($streamId)->where('level_id', $levelId)->exists()) {
                throw ValidationException::withMessages(['stream_id' => 'Choose a stream that belongs to this level.']);
            }
            $yearId = $data['academic_year_id'] ?? ($record instanceof SchoolClass ? $record->academic_year_id : null);
            $colour = $data['colour'] ?? ($record instanceof SchoolClass ? $record->colour : null);
            if ($colour && app(SettingStore::class)->get('academics.class_colour_strict', false) && SchoolClass::query()->where('academic_year_id', $yearId)->where('colour', $colour)->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))->exists()) {
                throw ValidationException::withMessages(['colour' => 'Choose a colour that no other class uses in this academic year.']);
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
            'papers' => ['subject_id' => ['required', 'ulid', Rule::exists('subjects', 'id')->where('school_id', School::currentId())], 'code' => ['required', 'string', 'max:24'], 'name' => ['required', 'string', 'max:120'], 'maximum_mark' => ['required', 'numeric', 'gt:0', 'max:9999'], 'pass_mark' => ['required', 'numeric', 'min:0', 'lte:maximum_mark'], 'active' => ['sometimes', 'boolean']],
            'classes' => ['academic_year_id' => ['required', 'ulid', Rule::exists('academic_years', 'id')->where('school_id', School::currentId())], 'level_id' => ['required', 'ulid', Rule::exists('levels', 'id')->where('school_id', School::currentId())], 'stream_id' => ['nullable', 'ulid', Rule::exists('streams', 'id')->where('school_id', School::currentId())], 'class_teacher_user_id' => ['nullable', 'ulid', Rule::exists('users', 'id')->where('school_id', School::currentId())], 'name' => ['required', 'string', 'max:100'], 'colour' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'active' => ['sometimes', 'boolean']],
            'combinations' => ['code' => ['required', 'string', 'max:16', $unique('subject_combinations', 'code')], 'name' => ['required', 'string', 'max:120'], 'subjects' => ['required', 'array', 'min:2'], 'subjects.*' => ['string', 'max:20'], 'active' => ['sometimes', 'boolean']],
            default => abort(404),
        };

        return $request->validate($rules, ['ends_on.after_or_equal' => 'The end date must be on or after the start date.']);
    }

    private function duplicateColourWarning(Model $record): ?string
    {
        if (! $record instanceof SchoolClass || ! $record->colour) {
            return null;
        }

        $duplicate = SchoolClass::query()->where('academic_year_id', $record->academic_year_id)
            ->where('colour', $record->colour)->whereKeyNot($record->getKey())->exists();

        return $duplicate ? 'Another class in this academic year uses the same colour.' : null;
    }
}
