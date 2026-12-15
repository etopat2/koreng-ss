<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use App\Models\Concerns\SchoolOwnedModel;
use App\Models\User;
use Database\Factories\GuardianLinkFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuardianLink extends SchoolOwnedModel
{
    /** @use HasFactory<GuardianLinkFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return parent::casts() + ['verified' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_user_id');
    }
}
