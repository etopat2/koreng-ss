<?php

declare(strict_types=1);

namespace App\Domain\Admissions\Models;

use App\Models\Concerns\SchoolOwnedModel;
use App\Support\Sync\Syncable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionApplication extends SchoolOwnedModel
{
    use Syncable;

    protected function casts(): array
    {
        return parent::casts() + ['date_of_birth' => 'date', 'documents' => 'array', 'custom_data' => 'array', 'scores' => 'array', 'interview_at' => 'datetime', 'approved_at' => 'datetime', 'is_walk_in' => 'boolean', 'fm' => 'array'];
    }

    public function getTotalScoreAttribute(): float
    {
        return array_sum(array_map('floatval', (array) $this->scores));
    }

    /** @return BelongsTo<AdmissionIntake, $this> */
    public function intake(): BelongsTo
    {
        return $this->belongsTo(AdmissionIntake::class, 'intake_id');
    }
}
