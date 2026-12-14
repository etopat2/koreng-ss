<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\SchoolOwnedModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubjectPaper extends SchoolOwnedModel
{
    protected function casts(): array
    {
        return parent::casts() + ['maximum_mark' => 'decimal:2', 'pass_mark' => 'decimal:2', 'active' => 'boolean'];
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
