<?php

declare(strict_types=1);

namespace App\Domain\Students\Models;

use App\Models\Concerns\SchoolOwnedModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentStatusHistory extends SchoolOwnedModel
{
    protected $table = 'student_status_history';

    protected function casts(): array
    {
        return parent::casts() + ['changed_at' => 'datetime'];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
