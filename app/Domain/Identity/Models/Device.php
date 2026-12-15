<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use App\Models\User;
use App\Support\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\PersonalAccessToken;

class Device extends Model
{
    use BelongsToSchool, HasUlids;

    protected $fillable = ['school_id', 'user_id', 'client_device_id', 'name', 'platform', 'last_seen_at', 'revoked_at', 'app_version', 'storage_used_bytes', 'storage_quota_bytes', 'queued_mutations', 'queued_uploads', 'last_reported_at'];

    protected function casts(): array
    {
        return ['last_seen_at' => 'datetime', 'revoked_at' => 'datetime', 'last_reported_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<PersonalAccessToken, $this> */
    public function tokens(): HasMany
    {
        return $this->hasMany(PersonalAccessToken::class);
    }
}
