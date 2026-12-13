<?php

declare(strict_types=1);

namespace App\Domain\Cms\Sync;

use App\Domain\Cms\Models\NewsPost;
use App\Models\User;
use App\Support\Sync\SyncHandler;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

abstract class AbstractCmsSyncHandler extends SyncHandler
{
    /** @return array<string, mixed> */
    abstract protected function rules(): array;

    /** @return array<string, mixed> */
    public function validate(array $fields): array
    {
        try {
            return Validator::make($fields, $this->rules())->validate();
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(array_map(
                fn (array $messages): string => 'Please check this information and try again.',
                $exception->errors(),
            ));
        }
    }

    public function authorize(User $user, string $ability, ?Model $record = null): bool
    {
        if ($user->school_id !== $record?->getAttribute('school_id') && $record !== null) {
            return false;
        }

        return $ability === 'read' ? $user->can('cms.view') : $user->can('cms.edit');
    }

    /**
     * @param  array<string, mixed>  $fields
     * @param  array<string, string>  $hlc
     */
    public function apply(?Model $record, string $recordId, array $fields, array $hlc, int $skewMs, User $user): Model
    {
        $modelClass = $this->modelClass();
        $validated = $this->validate($fields);
        $record ??= new $modelClass;
        if (! $record->exists) {
            $record->setAttribute('id', $recordId);
            $record->setAttribute('school_id', $user->school_id);
        }
        if ($record->getTable() === 'cms_page_blocks' && ! $record->getAttribute('school_id')) {
            $record->setAttribute('school_id', $user->school_id);
        }
        $fieldClocks = (array) $record->getAttribute('fm');
        foreach ($validated as $field => $value) {
            if (! isset($hlc[$field]) || $this->compareHlc($this->adjustHlc((string) $hlc[$field], $skewMs), (string) ($fieldClocks[$field] ?? '')) >= 0) {
                $record->setAttribute($field, $value);
                if (isset($hlc[$field])) {
                    $fieldClocks[$field] = $this->adjustHlc((string) $hlc[$field], $skewMs);
                }
            }
        }
        if ($record->exists) {
            $record->setAttribute('version', ((int) $record->getAttribute('version')) + 1);
        }
        if ($record instanceof NewsPost && ! $record->getAttribute('author_id')) {
            $record->setAttribute('author_id', $user->id);
        }
        $record->setAttribute('fm', $fieldClocks);
        $record->save();

        return $record;
    }

    abstract protected function modelClass(): string;

    private function adjustHlc(string $stamp, int $skewMs): string
    {
        $parts = explode('.', $stamp, 3);
        if (count($parts) !== 3 || ! ctype_digit($parts[0]) || ! ctype_digit($parts[1])) {
            return $stamp;
        }

        return ((int) $parts[0] + $skewMs).'.'.$parts[1].'.'.$parts[2];
    }

    private function compareHlc(string $left, string $right): int
    {
        $parts = fn (string $stamp): array => array_pad(explode('.', $stamp, 3), 3, '');
        $a = $parts($left);
        $b = $parts($right);

        return ((int) $a[0] <=> (int) $b[0]) ?: ((int) $a[1] <=> (int) $b[1]) ?: strcmp($a[2], $b[2]);
    }
}
