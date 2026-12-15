<?php

declare(strict_types=1);

namespace App\Domain\Students\Models;

use App\Models\Concerns\SchoolOwnedModel;
use App\Support\Sync\Syncable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentSensitiveRecord extends SchoolOwnedModel
{
    use Syncable;

    protected function casts(): array
    {
        return parent::casts() + ['fm' => 'array'];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
