<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Cms\Models\NewsPost;
use App\Models\User;

class NewsPostPolicy
{
    public function view(User $user, NewsPost $record): bool
    {
        return $user->school_id === $record->getAttribute('school_id') && $user->can('cms.view');
    }

    public function create(User $user): bool
    {
        return $user->can('cms.edit');
    }

    public function update(User $user, NewsPost $record): bool
    {
        return $user->school_id === $record->getAttribute('school_id') && $user->can('cms.edit');
    }

    public function delete(User $user, NewsPost $record): bool
    {
        return $this->update($user, $record);
    }
}
