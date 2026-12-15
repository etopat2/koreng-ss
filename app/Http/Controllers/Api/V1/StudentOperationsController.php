<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Students\Models\Student;
use App\Domain\Students\Models\StudentGroup;
use App\Domain\Students\Models\StudentSensitiveRecord;
use App\Domain\Students\Models\StudentStatusHistory;
use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Support\Identity\DataScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StudentOperationsController extends Controller
{
    public function groups(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('students.view'), 403);

        return response()->json(['data' => StudentGroup::query()->withCount('students')->orderBy('kind')->orderBy('name')->get(), 'meta' => []]);
    }

    public function createGroup(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('students.manage'), 403);
        $data = $request->validate(['kind' => ['required', 'in:house,club,sport,other'], 'name' => ['required', 'string', 'max:120'], 'colour' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/']]);

        return response()->json(['data' => StudentGroup::query()->create($data), 'meta' => []], 201);
    }

    public function assignGroup(Request $request, Student $student): JsonResponse
    {
        abort_unless($request->user()->can('students.manage') && $student->school_id === $request->user()->school_id, 403);
        $data = $request->validate(['group_id' => ['required', 'ulid', 'exists:student_groups,id'], 'starts_on' => ['nullable', 'date'], 'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on']]);
        $group = StudentGroup::query()->findOrFail($data['group_id']);
        $student->groups()->syncWithoutDetaching([$group->id => ['id' => (string) Str::ulid(), 'school_id' => $student->school_id, 'starts_on' => $data['starts_on'] ?? null, 'ends_on' => $data['ends_on'] ?? null]]);

        return response()->json(['data' => $student->fresh()->load('groups'), 'meta' => []]);
    }

    public function groupRoll(Request $request, StudentGroup $group): JsonResponse
    {
        abort_unless($request->user()->can('students.view') && $group->school_id === $request->user()->school_id, 403);

        $visibleStudentIds = app(DataScope::class)->apply(Student::query(), $request->user(), 'students')->select('students.id');

        return response()->json(['data' => ['group' => $group, 'students' => $group->students()->whereIn('students.id', $visibleStudentIds)->with('schoolClass')->orderBy('last_name')->orderBy('first_name')->get()], 'meta' => []]);
    }

    public function changeStatus(Request $request, Student $student): JsonResponse
    {
        abort_unless($request->user()->can('students.manage') && $student->school_id === $request->user()->school_id, 403);
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended', 'transferred', 'completed', 'withdrawn', 'deceased'])], 'reason' => ['required', 'string', 'max:2000']]);
        DB::transaction(function () use ($student, $request, $data): void {
            $before = $student->status;
            $student->forceFill(['status' => $data['status'], 'version' => $student->version + 1, 'updated_by' => $request->user()->id])->save();
            StudentStatusHistory::query()->create(['student_id' => $student->id, 'from_status' => $before, 'to_status' => $data['status'], 'reason' => $data['reason'], 'changed_by' => $request->user()->id, 'changed_at' => now()]);
        });
        activity('students')->event('student.status_changed')->causedBy($request->user())->performedOn($student)->withProperties(['status' => $data['status']])->log('Student status changed');

        return response()->json(['data' => $student->fresh()->load('statusHistory'), 'meta' => []]);
    }

    public function previewPromotion(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('students.manage'), 403);
        $data = $request->validate(['student_ids' => ['required', 'array', 'min:1', 'max:500'], 'student_ids.*' => ['required', 'ulid'], 'to_class_id' => ['required', 'ulid', 'exists:school_classes,id']]);
        $students = Student::query()->whereIn('id', $data['student_ids'])->get();
        abort_if($students->count() !== count(array_unique($data['student_ids'])), 422, 'Some selected learners are outside your school or no longer available.');

        return response()->json(['data' => ['count' => $students->count(), 'from_classes' => $students->groupBy('school_class_id')->map->count(), 'to_class' => SchoolClass::query()->findOrFail($data['to_class_id'])], 'meta' => ['preview_only' => true]]);
    }

    public function commitPromotion(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('students.manage'), 403);
        $data = $request->validate(['student_ids' => ['required', 'array', 'min:1', 'max:500'], 'student_ids.*' => ['required', 'ulid'], 'to_class_id' => ['required', 'ulid', 'exists:school_classes,id'], 'reason' => ['nullable', 'string', 'max:2000']]);
        $undoHours = (int) setting('students.promotion_undo_hours', 24);
        $batch = (string) Str::ulid();
        DB::transaction(function () use ($data, $request, $undoHours, $batch): void {
            $students = Student::query()->whereIn('id', $data['student_ids'])->lockForUpdate()->get();
            abort_if($students->count() !== count(array_unique($data['student_ids'])), 422, 'Some selected learners are outside your school or no longer available.');
            foreach ($students as $student) {
                $from = $student->school_class_id;
                $student->forceFill(['school_class_id' => $data['to_class_id'], 'version' => $student->version + 1, 'updated_by' => $request->user()->id])->save();
                DB::table('student_promotions')->insert(['id' => (string) Str::ulid(), 'batch_id' => $batch, 'school_id' => $student->school_id, 'student_id' => $student->id, 'from_class_id' => $from, 'to_class_id' => $data['to_class_id'], 'changed_by' => $request->user()->id, 'undo_until' => now()->addHours($undoHours), 'reason' => $data['reason'] ?? null, 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
            }
        });
        activity('students')->event('students.promoted')->causedBy($request->user())->withProperties(['batch_id' => $batch, 'count' => count($data['student_ids'])])->log('Students promoted');

        return response()->json(['data' => ['batch_id' => $batch, 'count' => count($data['student_ids']), 'undo_until' => now()->addHours($undoHours)->toIso8601String()], 'meta' => []], 201);
    }

    public function undoPromotion(Request $request, string $batch): JsonResponse
    {
        abort_unless($request->user()->can('students.manage'), 403);
        $promotions = DB::table('student_promotions')->where('batch_id', $batch)->where('school_id', $request->user()->school_id)->whereNull('undone_at')->get();
        abort_if($promotions->isEmpty(), 404);
        abort_if($promotions->contains(fn ($row) => now()->greaterThan($row->undo_until)), 422, 'The undo window for this promotion has ended.');
        DB::transaction(function () use ($promotions): void {
            foreach ($promotions as $promotion) {
                Student::query()->whereKey($promotion->student_id)->update(['school_class_id' => $promotion->from_class_id, 'version' => DB::raw('version + 1'), 'updated_at' => now()]);
                DB::table('student_promotions')->where('id', $promotion->id)->update(['undone_at' => now(), 'updated_at' => now()]);
            }
        });

        return response()->json(['data' => ['undone' => $promotions->count()], 'meta' => []]);
    }

    public function sensitive(Request $request, Student $student): JsonResponse
    {
        abort_unless(($request->user()->can('students.sensitive.view') || $request->user()->can('health.manage')) && $student->school_id === $request->user()->school_id, 403);

        return response()->json(['data' => StudentSensitiveRecord::query()->firstOrNew(['student_id' => $student->id]), 'meta' => []]);
    }

    public function saveSensitive(Request $request, Student $student): JsonResponse
    {
        abort_unless(($request->user()->can('students.sensitive.view') || $request->user()->can('health.manage')) && $student->school_id === $request->user()->school_id, 403);
        $data = $request->validate(['special_needs' => ['nullable', 'string', 'max:10000'], 'health_alerts' => ['nullable', 'string', 'max:10000'], 'discipline_notes' => ['nullable', 'string', 'max:10000']]);
        $record = StudentSensitiveRecord::query()->updateOrCreate(['student_id' => $student->id], $data + ['school_id' => $student->school_id]);
        activity('students-sensitive')->event('student.sensitive_updated')->causedBy($request->user())->performedOn($record)->log('Sensitive student record updated');

        return response()->json(['data' => $record, 'meta' => []]);
    }

    public function colourChart(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('students.view'), 403);

        return response()->json(['data' => SchoolClass::query()->where('active', true)->orderBy('name')->get(['id', 'name', 'colour']), 'meta' => []]);
    }
}
