<?php

declare(strict_types=1);

namespace App\Support\Sync;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

abstract class SyncHandler
{
    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    abstract public function validate(array $fields): array;

    abstract public function authorize(User $user, string $ability, ?Model $record = null): bool;

    /**
     * @param  array<string, mixed>  $fields
     * @param  array<string, string>  $hlc
     */
    abstract public function apply(?Model $record, string $recordId, array $fields, array $hlc, int $skewMs, User $user): Model;
}
