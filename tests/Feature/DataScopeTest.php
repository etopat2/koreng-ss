<?php

declare(strict_types=1);

use App\Domain\Identity\Models\ClassTeacher;
use App\Domain\Identity\Models\GuardianLink;
use App\Models\AcademicYear;
use App\Models\Level;
use App\Models\SchoolClass;
use App\Models\User;
use App\Policies\GuardianLinkPolicy;
use App\Support\Identity\DataScope;
use Database\Seeders\SchoolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['kss.school_id' => null]);
    $this->seed(SchoolSeeder::class);
});

it('limits a teacher to classes explicitly assigned to them', function (): void {
    $teacher = User::factory()->create();
    $year = AcademicYear::query()->create(['name' => '2027', 'active' => true]);
    $level = Level::query()->create(['code' => 'S1', 'name' => 'Senior 1', 'stage' => 'O', 'active' => true]);
    $assigned = SchoolClass::query()->create(['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => 'S1 East']);
    $other = SchoolClass::query()->create(['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => 'S1 West']);
    ClassTeacher::query()->create(['class_id' => $assigned->id, 'user_id' => $teacher->id]);

    $visible = app(DataScope::class)->apply(SchoolClass::query(), $teacher, 'school_classes')->pluck('id')->all();

    expect($visible)->toBe([$assigned->id])->not->toContain($other->id);
});

it('allows a guardian to view only verified linked children', function (): void {
    $guardian = User::factory()->create();
    $linkedStudent = '01JEV000000000000000000001';
    $unlinkedStudent = '01JEV000000000000000000002';
    GuardianLink::query()->create(['guardian_user_id' => $guardian->id, 'student_id' => $linkedStudent, 'verified' => true]);
    GuardianLink::query()->create(['guardian_user_id' => $guardian->id, 'student_id' => $unlinkedStudent, 'verified' => false]);

    $policy = app(GuardianLinkPolicy::class);

    expect($policy->viewStudent($guardian, $linkedStudent))->toBeTrue()
        ->and($policy->viewStudent($guardian, $unlinkedStudent))->toBeFalse()
        ->and($policy->viewStudent($guardian, '01JEV000000000000000000003'))->toBeFalse();
});
