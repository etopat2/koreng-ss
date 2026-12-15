<?php

declare(strict_types=1);

namespace App\Domain\Students\Sync;

use App\Domain\Students\Models\Guardian;
use App\Models\User;
use App\Support\Sync\SyncHandler;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class GuardianSyncHandler extends SyncHandler
{
    public function validate(array $fields): array
    {
        try {
            return Validator::make($fields, [
                'first_name' => ['sometimes', 'required', 'string', 'max:100'], 'last_name' => ['sometimes', 'nullable', 'string', 'max:100'],
                'phone' => ['sometimes', 'nullable', 'string', 'max:40'], 'whatsapp_phone' => ['sometimes', 'nullable', 'string', 'max:40'],
                'email' => ['sometimes', 'nullable', 'email', 'max:190'], 'occupation' => ['sometimes', 'nullable', 'string', 'max:120'],
            ])->validate();
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(array_map(static fn () => 'Please check this guardian information and try again.', $exception->errors()));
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
        if ($record !== null && ! $record instanceof Guardian) {
            throw new \LogicException('Guardian sync received an unexpected model.');
        }
        $validated = $this->validate($fields);
        $guardian = $record ?? new Guardian;
        if (! $guardian->exists) {
            $guardian->setAttribute('id', $recordId);
            $guardian->setAttribute('school_id', $user->school_id);
        } else {
            $guardian->setAttribute('version', $guardian->version + 1);
        }
        $guardian->fill($validated);
        $fieldClocks = (array) ($guardian->fm ?? []);
        foreach (array_keys($validated) as $field) {
            if (isset($hlc[$field])) {
                $fieldClocks[$field] = $hlc[$field];
            }
        }
        $guardian->setAttribute('fm', $fieldClocks)->save();

        return $guardian;
    }
}
