<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Students\Actions\AssignAdmissionNumber;
use App\Domain\Students\Models\Student;
use App\Http\Controllers\Controller;
use App\Support\Identity\DataScope;
use Endroid\QrCode\Builder\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function index(Request $request, DataScope $scope): JsonResponse
    {
        $this->authorize('viewAny', Student::class);
        $query = $scope->apply(Student::query(), $request->user(), 'students')->with('guardians');
        if ($term = trim((string) $request->query('q', ''))) {
            $query->where(fn ($search) => $search->where('admission_no', 'like', "%{$term}%")
                ->orWhere('provisional_ref', 'like', "%{$term}%")
                ->orWhere('first_name', 'like', "%{$term}%")
                ->orWhere('middle_name', 'like', "%{$term}%")
                ->orWhere('last_name', 'like', "%{$term}%")
                ->orWhereHas('guardians', fn ($guardians) => $guardians->where('phone', 'like', "%{$term}%")->orWhere('whatsapp_phone', 'like', "%{$term}%")));
        }
        foreach (['level_id', 'school_class_id', 'student_type', 'status'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->query($filter));
            }
        }
        $students = $query->with('schoolClass')->orderBy('last_name')->orderBy('first_name')->paginate(min(100, max(1, (int) $request->query('per_page', 30))));
        foreach ($students->items() as $student) {
            $student->setAttribute('class_colour', $student->schoolClass?->colour);
        }

        return response()->json(['data' => $students->items(), 'meta' => ['current_page' => $students->currentPage(), 'last_page' => $students->lastPage(), 'total' => $students->total()]]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Student::class);
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'], 'middle_name' => ['nullable', 'string', 'max:100'], 'last_name' => ['required', 'string', 'max:100'],
            'sex' => ['nullable', 'in:female,male,other'], 'date_of_birth' => ['nullable', 'date', 'before:today'], 'village' => ['nullable', 'string', 'max:120'],
            'parish' => ['nullable', 'string', 'max:120'], 'religion' => ['nullable', 'string', 'max:120'], 'previous_school' => ['nullable', 'string', 'max:200'],
            'level_id' => ['nullable', 'ulid', 'exists:levels,id'], 'school_class_id' => ['nullable', 'ulid', 'exists:school_classes,id'], 'stream_name' => ['nullable', 'string', 'max:80'],
            'combination' => ['nullable', 'string', 'max:80'], 'student_type' => ['required', Rule::in(['day', 'boarding'])], 'enrolled_on' => ['nullable', 'date'],
            'consent_flags' => ['nullable', 'array'],
        ]);
        $student = Student::query()->create($data + ['created_by' => $request->user()->id, 'updated_by' => $request->user()->id, 'provisional_ref' => 'LOCAL-'.Str::ulid()]);
        $number = app(AssignAdmissionNumber::class)->execute($student);
        activity('students')->event('student.created')->causedBy($request->user())->performedOn($student)->log('Student record created');

        return response()->json(['data' => $student->fresh()->load('guardians'), 'meta' => ['admission_number_assigned' => $number]], 201);
    }

    public function show(Student $student): JsonResponse
    {
        $this->authorize('view', $student);

        $student->load(['guardians', 'groups', 'documents', 'statusHistory', 'schoolClass']);
        $student->setAttribute('class_colour', $student->schoolClass?->colour);

        return response()->json(['data' => $student, 'meta' => []]);
    }

    public function idCard(Student $student): JsonResponse
    {
        $this->authorize('view', $student);
        $student->load('schoolClass');
        $qr = (new Builder(data: (string) $student->id, size: 220, margin: 8))->build();

        return response()->json(['data' => ['student' => $student, 'qr_code' => 'data:image/png;base64,'.base64_encode($qr->getString()), 'class_colour' => $student->schoolClass?->colour], 'meta' => []]);
    }
}
