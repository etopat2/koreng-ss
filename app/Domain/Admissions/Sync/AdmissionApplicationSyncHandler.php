<?php

declare(strict_types=1);

namespace App\Domain\Admissions\Sync;

use App\Domain\Admissions\Actions\CreateAdmissionApplication;
use App\Domain\Admissions\Models\AdmissionApplication;
use App\Domain\Admissions\Models\AdmissionIntake;
use App\Models\User;
use App\Support\Identity\PhoneNumber;
use App\Support\Sync\SyncHandler;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;

class AdmissionApplicationSyncHandler extends SyncHandler
{
    public function validate(array $fields): array
    {
        return Validator::make($fields, ['intake_id' => ['required', 'ulid', 'exists:admission_intakes,id'], 'first_name' => ['required', 'string', 'max:100'], 'middle_name' => ['nullable', 'string', 'max:100'], 'last_name' => ['required', 'string', 'max:100'], 'sex' => ['nullable', 'in:female,male,other'], 'date_of_birth' => ['nullable', 'date', 'before:today'], 'religion' => ['nullable', 'string', 'max:120'], 'previous_school' => ['nullable', 'string', 'max:200'], 'previous_results' => ['nullable', 'string', 'max:300'], 'parish' => ['nullable', 'string', 'max:120'], 'source' => ['nullable', 'string', 'max:80'], 'guardian_name' => ['required', 'string', 'max:200'], 'guardian_phone' => ['required', 'string', 'max:40'], 'guardian_email' => ['nullable', 'email', 'max:190'], 'special_needs' => ['nullable', 'string', 'max:5000'], 'documents' => ['nullable', 'array', 'max:15'], 'custom_data' => ['nullable', 'array', 'max:40']])->validate();
    }

    public function authorize(User $user, string $ability, ?Model $record = null): bool
    {
        return $user->can('admissions.manage') && ($record === null || ($record instanceof AdmissionApplication && $record->school_id === $user->school_id));
    }

    public function apply(?Model $record, string $recordId, array $fields, array $hlc, int $skewMs, User $user): Model
    {
        $data = $this->validate($fields);
        if ($record !== null) {
            if (! $record instanceof AdmissionApplication || $record->status !== 'received') {
                return $record;
            }
            $current = $record->only(['intake_id', 'first_name', 'middle_name', 'last_name', 'sex', 'date_of_birth', 'religion', 'previous_school', 'previous_results', 'parish', 'guardian_name', 'guardian_phone', 'guardian_email', 'special_needs', 'documents', 'custom_data']);
            $merged = $this->validate(array_merge($current, $fields));
            $record->fill($merged);
            $record->version++;
            $record->save();

            return $record;
        }
        $intake = AdmissionIntake::query()->where('school_id', $user->school_id)->findOrFail($data['intake_id']);
        $data['guardian_phone'] = PhoneNumber::normalize($data['guardian_phone']);

        return app(CreateAdmissionApplication::class)->execute($intake, $data, true, $recordId);
    }
}
