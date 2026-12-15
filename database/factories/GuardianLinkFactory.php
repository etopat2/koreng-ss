<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Identity\Models\GuardianLink;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<GuardianLink> */
class GuardianLinkFactory extends Factory
{
    protected $model = GuardianLink::class;

    public function definition(): array
    {
        return [
            'school_id' => fn () => School::currentId(),
            'guardian_user_id' => fn () => User::factory()->create()->id,
            'student_id' => (string) Str::ulid(),
            'relationship' => 'guardian',
            'verified' => false,
        ];
    }
}
