<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use App\Models\Concerns\SchoolOwnedModel;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Database\Factories\SubjectTeacherFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubjectTeacher extends SchoolOwnedModel
{
    /** @use HasFactory<SubjectTeacherFactory> */
    use HasFactory;

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
