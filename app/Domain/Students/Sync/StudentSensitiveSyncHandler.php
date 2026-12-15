<?php

declare(strict_types=1);

namespace App\Domain\Students\Sync;

use App\Domain\Students\Models\StudentSensitiveRecord;
use App\Models\User;
use App\Support\Sync\SyncHandler;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;

class StudentSensitiveSyncHandler extends SyncHandler
{
    public function validate(array $fields): array
    {
        return Validator::make($fields, ['student_id' => ['sometimes', 'required', 'ulid', 'exists:students,id'], 'special_needs' => ['sometimes', 'nullable', 'string', 'max:10000'], 'health_alerts' => ['sometimes', 'nullable', 'string', 'max:10000'], 'discipline_notes' => ['sometimes', 'nullable', 'string', 'max:10000']])->validate();
    }

    public function authorize(User $user, string $ability, ?Model $record = null): bool
    {
        return ($user->can('students.sensitive.view') || $user->can('health.manage')) && ($record === null || ($record instanceof StudentSensitiveRecord && $record->school_id === $user->school_id));
    }

    public function apply(?Model $record, string $recordId, array $fields, array $hlc, int $skewMs, User $user): Model
    {
        if ($record !== null && ! $record instanceof StudentSensitiveRecord) {
            throw new \LogicException('Sensitive student sync received an unexpected model.');
        }
        $data = $this->validate($fields);
        $item = $record ?? new StudentSensitiveRecord;
        if (! $item->exists) {
            $item->id = $recordId;
            $item->school_id = $user->school_id;
        } else {
            $item->version++;
        }
        $item->fill($data);
        $item->setAttribute('fm', array_merge((array) $item->fm, array_intersect_key($hlc, $data)));
        $item->save();

        return $item;
    }
}
