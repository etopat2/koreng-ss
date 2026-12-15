<?php

declare(strict_types=1);

use App\Domain\Identity\Models\GuardianLink;
use App\Domain\Students\Actions\AssignAdmissionNumber;
use App\Domain\Students\Jobs\CommitStudentImport;
use App\Domain\Students\Models\Student;
use App\Models\AcademicYear;
use App\Models\Level;
use App\Models\SchoolClass;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SchoolSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['kss.school_id' => null]);
    $this->seed([SchoolSeeder::class, SettingsSeeder::class, PermissionSeeder::class]);
});

it('assigns official admission numbers from a per-year sequence', function (): void {
    $user = User::factory()->create();
    $first = Student::query()->create(['school_id' => $user->school_id, 'first_name' => 'Amina', 'last_name' => 'Akello']);
    $second = Student::query()->create(['school_id' => $user->school_id, 'first_name' => 'Peter', 'last_name' => 'Okello']);

    expect(app(AssignAdmissionNumber::class)->execute($first))->toMatch('/^KSS\/\d{2}\/0001$/')
        ->and(app(AssignAdmissionNumber::class)->execute($second))->toMatch('/^KSS\/\d{2}\/0002$/')
        ->and($first->fresh()->provisional_ref)->toBeNull();
});

it('creates offline student mutations and returns the official number on first sync', function (): void {
    $user = User::factory()->create();
    $user->assignRole('System Administrator');
    $token = $this->postJson('/api/v1/auth/login', ['login' => $user->username, 'password' => 'password', 'device_id' => 'student-phone', 'device_name' => 'Student phone'])->assertOk()->json('data.token');
    $recordId = (string) Str::ulid();
    $fields = ['first_name' => 'Amina', 'last_name' => 'Akello', 'student_type' => 'day', 'status' => 'active', 'provisional_ref' => 'LOCAL-12345678'];
    $mutation = ['mid' => (string) Str::ulid(), 'collection' => 'students', 'record_id' => $recordId, 'op' => 'create', 'fields' => $fields, 'hlc' => array_fill_keys(array_keys($fields), now()->valueOf().'.1.phone'), 'base_version' => 0];

    $response = $this->withToken($token)->postJson('/api/v1/sync/push', ['device_id' => 'student-phone', 'client_time' => now()->toIso8601String(), 'mutations' => [$mutation]])
        ->assertOk()->assertJsonPath('data.results.0.status', 'applied');
    expect($response->json('data.results.0.record.data.admission_no'))->toMatch('/^KSS\/\d{2}\/0001$/')
        ->and($response->json('data.results.0.record.data.provisional_ref'))->toBeNull();
});

it('keeps the student registry generated from config', function (): void {
    $this->artisan('sync:registry', ['--check' => true])->assertExitCode(0);
});

it('previews spreadsheet rows with validation errors and submits valid rows to the queue', function (): void {
    Bus::fake();
    $user = User::factory()->create();
    $user->assignRole('System Administrator');
    $token = $this->postJson('/api/v1/auth/login', ['login' => $user->username, 'password' => 'password', 'device_id' => 'student-import', 'device_name' => 'Office PC'])->assertOk()->json('data.token');
    $csv = "first_name,last_name,sex,date_of_birth,student_type,guardian_name,guardian_phone\nAmina,Akello,female,2010-02-01,day,Mary,0772123456\n,Okello,unknown,not-a-date,boarding,John,123\n";
    $file = UploadedFile::fake()->createWithContent('learners.csv', $csv);

    $this->withToken($token)->postJson('/api/v1/students/import/preview', ['file' => $file])
        ->assertOk()->assertJsonPath('meta.valid_rows', 1)->assertJsonPath('meta.invalid_rows', 1);

    $validFile = UploadedFile::fake()->createWithContent('learners.csv', "first_name,last_name,sex,date_of_birth,student_type,guardian_name,guardian_phone\nAmina,Akello,female,2010-02-01,day,Mary,0772123456\n");
    $response = $this->withToken($token)->postJson('/api/v1/students/import', ['file' => $validFile])->assertStatus(202)->assertJsonPath('data.status', 'queued');
    Bus::assertDispatched(CommitStudentImport::class);
    $this->withToken($token)->getJson('/api/v1/students/import/'.$response->json('data.id'))->assertOk()->assertJsonPath('data.total_rows', 1);
});

it('records status reasons and allows a promotion to be undone within its window', function (): void {
    $user = User::factory()->create();
    $user->assignRole('System Administrator');
    $token = $this->postJson('/api/v1/auth/login', ['login' => $user->username, 'password' => 'password', 'device_id' => 'student-actions', 'device_name' => 'Registrar PC'])->assertOk()->json('data.token');
    $year = AcademicYear::query()->create(['name' => '2027', 'active' => true]);
    $level = Level::query()->create(['code' => 'S1', 'name' => 'Senior 1', 'stage' => 'O', 'active' => true]);
    $from = SchoolClass::query()->create(['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => 'S1 North', 'colour' => '#123456']);
    $to = SchoolClass::query()->create(['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => 'S1 South', 'colour' => '#654321']);
    $student = Student::query()->create(['first_name' => 'Amina', 'last_name' => 'Akello', 'school_class_id' => $from->id]);

    $this->withToken($token)->patchJson('/api/v1/students/'.$student->id.'/status', ['status' => 'suspended', 'reason' => 'Awaiting a meeting'])->assertOk()->assertJsonPath('data.status_history.0.reason', 'Awaiting a meeting');
    $this->withToken($token)->postJson('/api/v1/students/promotions/preview', ['student_ids' => [$student->id], 'to_class_id' => $to->id])->assertOk()->assertJsonPath('data.count', 1);
    $batch = $this->withToken($token)->postJson('/api/v1/students/promotions', ['student_ids' => [$student->id], 'to_class_id' => $to->id, 'reason' => 'Next school year'])->assertCreated()->json('data.batch_id');
    expect($student->fresh()->school_class_id)->toBe($to->id);
    $this->withToken($token)->postJson('/api/v1/students/promotions/'.$batch.'/undo')->assertOk()->assertJsonPath('data.undone', 1);
    expect($student->fresh()->school_class_id)->toBe($from->id);
});

it('limits parent learner lists to verified links and protects sensitive records', function (): void {
    $parent = User::factory()->create();
    $parent->assignRole('Parent/Guardian');
    $child = Student::query()->create(['first_name' => 'Amina', 'last_name' => 'Akello']);
    $other = Student::query()->create(['first_name' => 'Peter', 'last_name' => 'Okello']);
    GuardianLink::query()->create(['guardian_user_id' => $parent->id, 'student_id' => $child->id, 'verified' => true]);
    GuardianLink::query()->create(['guardian_user_id' => $parent->id, 'student_id' => $other->id, 'verified' => false]);
    $parentToken = $this->postJson('/api/v1/auth/login', ['login' => $parent->username, 'password' => 'password', 'device_id' => 'parent-app', 'device_name' => 'Parent phone'])->assertOk()->json('data.token');
    $this->withToken($parentToken)->getJson('/api/v1/students')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $child->id);
    $this->withToken($parentToken)->getJson('/api/v1/students/'.$child->id.'/sensitive')->assertForbidden();
});

it('lists student groups and assigns a learner to a coloured house roll', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole('System Administrator');
    $token = $this->postJson('/api/v1/auth/login', ['login' => $admin->username, 'password' => 'password', 'device_id' => 'group-admin', 'device_name' => 'Office'])->assertOk()->json('data.token');
    $student = Student::query()->create(['first_name' => 'Amina', 'last_name' => 'Akello']);
    $group = $this->withToken($token)->postJson('/api/v1/students/groups', ['kind' => 'house', 'name' => 'Red House', 'colour' => '#c8203f'])->assertCreated()->json('data');
    $this->withToken($token)->postJson('/api/v1/students/'.$student->id.'/groups', ['group_id' => $group['id'], 'starts_on' => '2026-01-01'])->assertOk();
    $this->withToken($token)->getJson('/api/v1/students/groups/'.$group['id'].'/roll')->assertOk()->assertJsonPath('data.students.0.id', $student->id)->assertJsonPath('data.group.colour', '#c8203f');
    $this->withToken($token)->getJson('/api/v1/students/'.$student->id.'/id-card')->assertOk()->assertJsonPath('data.student.id', $student->id)->assertJsonPath('data.class_colour', null);
});
