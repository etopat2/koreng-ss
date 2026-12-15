<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Identity\Models\ClassTeacher;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ClassTeacher> */
class ClassTeacherFactory extends Factory
{
    protected $model = ClassTeacher::class;

    public function definition(): array
    {
        return [
            'school_id' => fn () => School::currentId(),
            'class_id' => fn () => SchoolClass::query()->firstOrFail()->id,
            'user_id' => fn () => User::factory()->create()->id,
        ];
    }
}
