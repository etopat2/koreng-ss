<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Admissions\Actions\CreateAdmissionApplication;
use App\Domain\Admissions\Models\AdmissionApplication;
use App\Domain\Admissions\Models\AdmissionIntake;
use App\Domain\Students\Actions\AssignAdmissionNumber;
use App\Domain\Students\Models\Guardian;
use App\Domain\Students\Models\Student;
use App\Http\Controllers\Controller;
use App\Models\DocumentTemplate;
use App\Models\School;
use App\Support\Identity\PhoneNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdmissionsController extends Controller
{
    public function publicIntakes(): JsonResponse
    {
        $id = School::currentId();
        $intakes = AdmissionIntake::query()->withCount('applications')->where('school_id', $id)->where('published', true)->where(fn ($q) => $q->whereNull('opens_on')->orWhere('opens_on', '<=', today()))->where(fn ($q) => $q->whereNull('closes_on')->orWhere('closes_on', '>=', today()))->orderBy('year')->get();

        return response()->json(['data' => $intakes->map(function (AdmissionIntake $intake): array {
            $data = $intake->only(['id', 'name', 'year', 'level', 'seats', 'requirements', 'opens_on', 'closes_on', 'application_fee_ugx']);
            $data['seats'] = $intake->seats === null ? null : max(0, $intake->seats - (int) $intake->applications_count);

            return $data;
        }), 'meta' => []]);
    }

    public function publicApply(Request $request, CreateAdmissionApplication $create): JsonResponse
    {
        abort_if((string) $request->input('website', '') !== '', 422, 'We could not accept this application.');
        $intake = AdmissionIntake::query()->where('school_id', School::currentId())->where('published', true)->whereKey($request->input('intake_id'))->where(fn ($q) => $q->whereNull('closes_on')->orWhere('closes_on', '>=', today()))->firstOrFail();
        $validated = Validator::make($request->all(), $this->applicationRules($request))->validate();
        $validated['guardian_phone'] = PhoneNumber::normalize($validated['guardian_phone']);
        $application = $create->execute($intake, $validated);

        return response()->json(['data' => ['application_no' => $application->application_no, 'status' => $application->status], 'meta' => []], 201);
    }

    public function track(Request $request): JsonResponse
    {
        $data = $request->validate(['application_no' => ['required', 'string', 'max:40'], 'phone' => ['required', 'string', 'max:40']]);
        try {
            $phone = PhoneNumber::normalize($data['phone']);
        } catch (ValidationException) {
            return response()->json(['message' => 'We could not find an application with those details.'], 404);
        }
        $application = AdmissionApplication::query()->where('application_no', $data['application_no'])->where('guardian_phone', $phone)->first();
        abort_if($application === null, 404, 'We could not find an application with those details.');

        return response()->json(['data' => ['application_no' => $application->application_no, 'status' => $application->status, 'remarks' => $application->remarks], 'meta' => []]);
    }

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('admissions.view'), 403);
        $query = AdmissionApplication::query()->with('intake')->latest();
        foreach (['status', 'intake_id', 'parish', 'sex'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->input($field));
            }
        }

        return response()->json(['data' => $query->paginate(30), 'meta' => []]);
    }

    public function intakes(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('admissions.manage'), 403);

        return response()->json(['data' => AdmissionIntake::query()->withCount('applications')->orderByDesc('year')->get(), 'meta' => []]);
    }

    public function saveIntake(Request $request, ?string $id = null): JsonResponse
    {
        abort_unless($request->user()->can('admissions.manage'), 403);
        $data = $request->validate(['name' => ['required', 'string', 'max:160'], 'year' => ['required', 'integer', 'between:2020,2100'], 'level' => ['required', 'regex:/^S[1-6]$/'], 'seats' => ['nullable', 'integer', 'min:1'], 'requirements' => ['nullable', 'array', 'max:30'], 'requirements.*' => ['string', 'max:200'], 'opens_on' => ['nullable', 'date'], 'closes_on' => ['nullable', 'date', 'after_or_equal:opens_on'], 'application_fee_ugx' => ['nullable', 'integer', 'min:0'], 'published' => ['boolean']]);
        $intake = $id ? AdmissionIntake::query()->findOrFail($id) : new AdmissionIntake;
        $intake->fill($data)->save();

        return response()->json(['data' => $intake, 'meta' => []], $id ? 200 : 201);
    }

    public function walkIn(Request $request, CreateAdmissionApplication $create): JsonResponse
    {
        abort_unless($request->user()->can('admissions.manage'), 403);
        $data = Validator::make($request->all(), ['intake_id' => ['required', 'ulid', 'exists:admission_intakes,id'], ...$this->applicationRules()])->validate();
        $intake = AdmissionIntake::query()->findOrFail($data['intake_id']);

        return response()->json(['data' => $create->execute($intake, $data, true)], 201);
    }

    public function transition(Request $request, string $id): JsonResponse
    {
        abort_unless($request->user()->can('admissions.review'), 403);
        $data = $request->validate(['status' => ['required', 'in:screened,test_scheduled,interview_scheduled,scored,shortlisted,waiting_list,admitted,rejected'], 'remarks' => ['nullable', 'string', 'max:5000'], 'interview_at' => ['nullable', 'date'], 'scores' => ['nullable', 'array'], 'scores.*' => ['numeric', 'min:0', 'max:100']]);
        if (isset($data['scores'])) {
            $rubric = collect((array) setting('workflows.interview_rubric', []))->keyBy('key');
            abort_if($rubric->isEmpty(), 422, 'Set the interview scoring rubric before entering scores.');
            foreach ($data['scores'] as $key => $score) {
                abort_unless($rubric->has($key) && is_numeric($score) && (float) $score <= (float) ($rubric[$key]['maximum'] ?? 100), 422, 'Check each score against the configured rubric.');
            }
        }
        $application = AdmissionApplication::query()->findOrFail($id);
        $allowed = ['received' => ['screened'], 'screened' => ['test_scheduled', 'interview_scheduled', 'scored', 'shortlisted', 'waiting_list'], 'test_scheduled' => ['scored'], 'interview_scheduled' => ['scored'], 'scored' => ['shortlisted', 'waiting_list', 'rejected'], 'shortlisted' => ['admitted', 'waiting_list', 'rejected'], 'waiting_list' => ['admitted', 'rejected']];
        abort_unless(in_array($data['status'], $allowed[$application->status] ?? [], true), 422, 'This application cannot move to that step yet.');
        if ($data['status'] === 'admitted') {
            abort_unless($request->user()->can('admissions.approve'), 403);
        }
        $application->fill($data + ['approved_by' => $data['status'] === 'admitted' ? $request->user()->id : null, 'approved_at' => $data['status'] === 'admitted' ? now() : null]);
        $application->version++;
        $application->save();
        activity('admissions')->event('application.status_changed')->causedBy($request->user())->performedOn($application)->log('Admission application status changed');

        return response()->json(['data' => $application, 'meta' => []]);
    }

    public function convert(Request $request, string $id, AssignAdmissionNumber $numbers): JsonResponse
    {
        abort_unless($request->user()->can('admissions.approve'), 403);
        $data = $request->validate(['school_class_id' => ['nullable', 'ulid', Rule::exists('school_classes', 'id')->where('school_id', $request->user()->school_id)], 'stream_name' => ['nullable', 'string', 'max:80'], 'student_type' => ['required', 'in:day,boarding']]);
        $application = AdmissionApplication::query()->with('intake')->findOrFail($id);
        abort_unless($application->status === 'admitted', 422);
        $student = DB::transaction(function () use ($id, $request, $data, $numbers): Student {
            $application = AdmissionApplication::query()->with('intake')->lockForUpdate()->findOrFail($id);
            if ($application->student_id) {
                return Student::query()->findOrFail($application->student_id);
            }
            $student = Student::create(['school_id' => $application->school_id, 'first_name' => $application->first_name, 'middle_name' => $application->middle_name, 'last_name' => $application->last_name, 'sex' => $application->sex, 'date_of_birth' => $application->date_of_birth, 'religion' => $application->religion, 'previous_school' => $application->previous_school, 'parish' => $application->parish, 'school_class_id' => $data['school_class_id'] ?? null, 'stream_name' => $data['stream_name'] ?? null, 'student_type' => $data['student_type'], 'status' => 'active', 'enrolled_on' => today(), 'created_by' => $request->user()->id, 'updated_by' => $request->user()->id]);
            $names = preg_split('/\s+/', trim($application->guardian_name), 2) ?: [$application->guardian_name];
            $guardian = Guardian::firstOrCreate(['school_id' => $application->school_id, 'phone' => $application->guardian_phone], ['first_name' => $names[0], 'last_name' => $names[1] ?? null, 'email' => $application->guardian_email]);
            $student->guardians()->attach($guardian->id, ['id' => (string) Str::ulid(), 'school_id' => $application->school_id, 'relationship' => 'Guardian', 'primary_contact' => true]);
            $numbers->execute($student);
            $application->student_id = $student->id;
            $application->version++;
            $application->save();

            return $student;
        });

        return response()->json(['data' => ['student_id' => $student->id, 'admission_no' => $student->admission_no], 'meta' => []]);
    }

    public function analytics(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('admissions.view'), 403);
        $rows = AdmissionApplication::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->get();
        $group = fn (string $column) => AdmissionApplication::query()->selectRaw($column.', COUNT(*) as total')->groupBy($column)->orderByDesc('total')->get();

        return response()->json(['data' => ['status' => $rows, 'parish' => $group('parish'), 'gender' => $group('sex'), 'previous_school' => $group('previous_school'), 'source' => $group('source')], 'meta' => []]);
    }

    public function letter(Request $request, string $id): JsonResponse
    {
        abort_unless($request->user()->can('admissions.view'), 403);
        $application = AdmissionApplication::query()->with('intake')->findOrFail($id);
        abort_unless(in_array($application->status, ['admitted', 'waiting_list', 'rejected'], true), 422, 'An outcome letter is available after a decision.');
        $templateType = match ($application->status) {
            'waiting_list' => 'waiting_list', 'rejected' => 'regret', default => 'admission'
        };
        $template = DocumentTemplate::query()->where('type', $templateType)->where('active', true)->latest()->first();
        $defaultType = match ($application->status) {
            'waiting_list' => 'WAITING LIST NOTICE', 'rejected' => 'ADMISSION DECISION', default => 'ADMISSION OFFER'
        };
        $content = (string) ($template ? $template->content : "$defaultType\n\nDear {{guardian.name}},\n\nWe are writing about {{learner.name}}'s application for {{intake.level}} in {{intake.year}}. Please contact the school office if you need more information.\n\nApplication number: {{application.number}}\nRequirements: {{intake.requirements}}\nApplication fee: UGX {{intake.fee}}\n\nYours faithfully,\nHeadteacher");
        $content = str_replace(['{{guardian.name}}', '{{learner.name}}', '{{intake.level}}', '{{intake.year}}', '{{application.number}}', '{{intake.requirements}}', '{{intake.fee}}', '{{school.name}}'], [$application->guardian_name, trim($application->first_name.' '.$application->last_name), $application->intake->level, (string) $application->intake->year, $application->application_no, implode(', ', (array) $application->intake->requirements), $application->intake->application_fee_ugx === null ? 'To be confirmed' : number_format($application->intake->application_fee_ugx), (string) setting('school.name', 'Koreng Secondary School')], $content);
        $html = '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Admission letter</title><style>body{font:16px/1.6 Arial,sans-serif;color:#14202b;max-width:760px;margin:3rem auto;padding:1rem}pre{white-space:pre-wrap;font:inherit}@media print{button{display:none}body{margin:0}}</style><button onclick="window.print()">Print this letter</button><pre>'.e($content).'</pre></html>';

        return response()->json(['data' => ['html' => $html, 'application_no' => $application->application_no], 'meta' => []]);
    }

    public function meritList(Request $request): StreamedResponse
    {
        abort_unless($request->user()->can('admissions.view'), 403);
        $request->validate(['intake_id' => ['required', 'ulid', 'exists:admission_intakes,id']]);
        $rows = AdmissionApplication::query()->where('intake_id', $request->string('intake_id'))->whereIn('status', ['scored', 'shortlisted', 'waiting_list', 'admitted'])->get()->sortByDesc(fn (AdmissionApplication $application): float => array_sum(array_map('floatval', (array) $application->scores)))->values();

        return response()->streamDownload(static function () use ($rows): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['rank', 'application_no', 'learner', 'parish', 'status', 'score']);
            foreach ($rows as $index => $application) {
                fputcsv($stream, [$index + 1, $application->application_no, trim($application->first_name.' '.$application->last_name), $application->parish, $application->status, array_sum(array_map('floatval', (array) $application->scores))]);
            }
            fclose($stream);
        }, 'admissions-merit-list.csv', ['Content-Type' => 'text/csv']);
    }

    public function analyticsExport(Request $request): StreamedResponse
    {
        abort_unless($request->user()->can('admissions.view'), 403);
        $data = $request->validate(['group' => ['required', 'in:parish,sex,previous_school,source,status']]);
        $column = $data['group'];
        $rows = AdmissionApplication::query()->selectRaw($column.', COUNT(*) as total')->groupBy($column)->orderByDesc('total')->get();

        return response()->streamDownload(static function () use ($rows, $column): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, [$column, 'applicants']);
            foreach ($rows as $row) {
                fputcsv($stream, [$row->{$column} ?? 'Not given', $row->getAttribute('total')]);
            }
            fclose($stream);
        }, 'admissions-by-'.$column.'.csv', ['Content-Type' => 'text/csv']);
    }

    /** @return array<string, array<int, string>> */
    private function applicationRules(?Request $request = null): array
    {
        $rules = ['first_name' => ['required', 'string', 'max:100'], 'middle_name' => ['nullable', 'string', 'max:100'], 'last_name' => ['required', 'string', 'max:100'], 'sex' => ['nullable', 'in:female,male,other'], 'date_of_birth' => ['nullable', 'date', 'before:today'], 'religion' => ['nullable', 'string', 'max:120'], 'previous_school' => ['nullable', 'string', 'max:200'], 'previous_results' => ['nullable', 'string', 'max:300'], 'parish' => ['nullable', 'string', 'max:120'], 'source' => ['nullable', 'string', 'max:80'], 'guardian_name' => ['required', 'string', 'max:200'], 'guardian_phone' => ['required', 'string', 'max:40'], 'guardian_email' => ['nullable', 'email', 'max:190'], 'special_needs' => ['nullable', 'string', 'max:5000'], 'documents' => ['nullable', 'array', 'max:15'], 'documents.*' => ['string', 'max:2048'], 'custom_data' => ['nullable', 'array', 'max:40']];
        foreach ((array) setting('workflows.student_application_form', []) as $field) {
            if (! is_array($field) || ! is_string($field['key'] ?? null) || preg_match('/^[a-z][a-z0-9_]{0,39}$/', $field['key']) !== 1) {
                continue;
            }
            $rules['custom_data.'.$field['key']] = [($field['required'] ?? false) ? 'required' : 'nullable', 'string', 'max:1000'];
        }

        return $rules;
    }
}
