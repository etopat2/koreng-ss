<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Identity\Models\SubjectTeacher;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SubjectTeacher> */
class SubjectTeacherFactory extends Factory
{
    protected $model = SubjectTeacher::class;

    public function definition(): array
    {
        return [
            'school_id' => fn () => School::currentId(),
            'subject_id' => fn () => Subject::query()->firstOrFail()->id,
            'class_id' => fn () => SchoolClass::query()->first()?->id,
            'user_id' => fn () => User::factory()->create()->id,
        ];
    }
}
