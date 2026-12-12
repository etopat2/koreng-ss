<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Cms\Models\Notice;
use App\Models\User;

class NoticePolicy
{
    public function view(User $user, Notice $record): bool
    {
        return $user->school_id === $record->getAttribute('school_id') && $user->can('cms.view');
    }

    public function create(User $user): bool
    {
        return $user->can('cms.edit');
    }

    public function update(User $user, Notice $record): bool
    {
        return $user->school_id === $record->getAttribute('school_id') && $user->can('cms.edit');
    }

    public function delete(User $user, Notice $record): bool
    {
        return $this->update($user, $record);
    }
}
