<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\SchoolOwnedModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolClass extends SchoolOwnedModel
{
    protected function casts(): array
    {
        return parent::casts() + ['active' => 'boolean'];
    }

    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    public function level(): BelongsTo { return $this->belongsTo(Level::class); }
    public function stream(): BelongsTo { return $this->belongsTo(Stream::class); }
    public function classTeacher(): BelongsTo { return $this->belongsTo(User::class, 'class_teacher_user_id'); }
}
