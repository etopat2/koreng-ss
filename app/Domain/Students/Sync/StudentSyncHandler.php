<?php

declare(strict_types=1);

namespace App\Domain\Students\Sync;

use App\Domain\Students\Actions\AssignAdmissionNumber;
use App\Domain\Students\Models\Student;
use App\Models\User;
use App\Support\Sync\SyncHandler;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class StudentSyncHandler extends SyncHandler
{
    public function validate(array $fields): array
    {
        try {
            return Validator::make($fields, [
                'first_name' => ['sometimes', 'required', 'string', 'max:100'],
                'middle_name' => ['sometimes', 'nullable', 'string', 'max:100'],
                'last_name' => ['sometimes', 'required', 'string', 'max:100'],
                'sex' => ['sometimes', 'nullable', 'in:female,male,other'],
                'date_of_birth' => ['sometimes', 'nullable', 'date', 'before:today'],
                'village' => ['sometimes', 'nullable', 'string', 'max:120'],
                'parish' => ['sometimes', 'nullable', 'string', 'max:120'],
                'religion' => ['sometimes', 'nullable', 'string', 'max:120'],
                'previous_school' => ['sometimes', 'nullable', 'string', 'max:200'],
                'level_id' => ['sometimes', 'nullable', 'ulid', 'exists:levels,id'],
                'school_class_id' => ['sometimes', 'nullable', 'ulid', 'exists:school_classes,id'],
                'stream_name' => ['sometimes', 'nullable', 'string', 'max:80'],
                'combination' => ['sometimes', 'nullable', 'string', 'max:80'],
                'student_type' => ['sometimes', 'in:day,boarding'],
                'status' => ['sometimes', 'in:active,suspended,transferred,completed,withdrawn,deceased'],
                'enrolled_on' => ['sometimes', 'nullable', 'date'],
                'consent_flags' => ['sometimes', 'nullable', 'array'],
                'provisional_ref' => ['sometimes', 'nullable', 'string', 'max:80'],
            ])->validate();
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(array_map(static fn () => 'Please check this student information and try again.', $exception->errors()));
        }
    }

    public function authorize(User $user, string $ability, ?Model $record = null): bool
    {
        if ($record !== null && $record->getAttribute('school_id') !== $user->school_id) {
            return false;
        }

        return $ability === 'read' ? $user->can('students.view') : $user->can('students.manage');
    }

    public function apply(?Model $record, string $recordId, array $fields, array $hlc, int $skewMs, User $user): Model
    {
        if ($record !== null && ! $record instanceof Student) {
            throw new \LogicException('Student sync received an unexpected model.');
        }
        $validated = $this->validate($fields);
        $student = $record ?? new Student;
        if (! $student->exists) {
            $student->setAttribute('id', $recordId);
            $student->setAttribute('school_id', $user->school_id);
            $student->setAttribute('created_by', $user->id);
            $student->setAttribute('version', 1);
        } else {
            $student->setAttribute('version', $student->version + 1);
        }
        $student->fill($validated);
        $fieldClocks = (array) ($student->fm ?? []);
        foreach (array_keys($validated) as $field) {
            if (isset($hlc[$field])) {
                $fieldClocks[$field] = $hlc[$field];
            }
        }
        $student->setAttribute('fm', $fieldClocks);
        $student->setAttribute('updated_by', $user->id);
        $student->save();
        app(AssignAdmissionNumber::class)->execute($student);
        activity('students')->event('student.synced')->causedBy($user)->performedOn($student)->log('Student record synced');

        return $student->fresh() ?? $student;
    }
}
