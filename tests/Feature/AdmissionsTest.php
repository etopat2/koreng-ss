<?php

declare(strict_types=1);

use App\Domain\Admissions\Models\AdmissionApplication;
use App\Domain\Admissions\Models\AdmissionIntake;
use App\Domain\Students\Models\Student;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SchoolSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['kss.school_id' => null]);
    $this->seed([SchoolSeeder::class, SettingsSeeder::class, PermissionSeeder::class]);
});

function admissionsIntake(array $overrides = []): AdmissionIntake
{
    return AdmissionIntake::query()->create($overrides + ['name' => '2027 S1 entry', 'year' => 2027, 'level' => 'S1', 'seats' => 30, 'requirements' => ['Birth certificate'], 'published' => true]);
}

function admissionsToken($test, array $roles = ['System Administrator']): array
{
    $user = User::factory()->create();
    $user->syncRoles($roles);
    $token = $test->postJson('/api/v1/auth/login', ['login' => $user->username, 'password' => 'password', 'device_id' => 'admissions-device', 'device_name' => 'Admissions PC'])->assertOk()->json('data.token');

    return [$user, $token];
}

it('publishes open admission calls and accepts valid public applications with a unique tracking number', function (): void {
    $intake = admissionsIntake();
    $this->getJson('/api/v1/admissions/intakes/public')->assertOk()->assertJsonPath('data.0.id', $intake->id);
    $payload = ['intake_id' => $intake->id, 'first_name' => 'Amina', 'last_name' => 'Akello', 'guardian_name' => 'Mary Akello', 'guardian_phone' => '0772123456', 'parish' => 'Koreng'];
    $response = $this->postJson('/api/v1/admissions/apply', $payload)->assertCreated()->assertJsonPath('data.status', 'received');
    $number = $response->json('data.application_no');
    expect($number)->toStartWith('KSS-27-')->and(AdmissionApplication::query()->where('application_no', $number)->exists())->toBeTrue();
    $this->postJson('/api/v1/admissions/track', ['application_no' => $number, 'phone' => '0772123456'])->assertOk()->assertJsonPath('data.status', 'received');
});

it('rejects a honeypot submission and invalid application details', function (): void {
    $intake = admissionsIntake();
    $base = ['intake_id' => $intake->id, 'first_name' => 'Amina', 'last_name' => 'Akello', 'guardian_name' => 'Mary', 'guardian_phone' => '0772123456'];
    $this->postJson('/api/v1/admissions/apply', $base + ['website' => 'spam'])->assertUnprocessable();
    $this->postJson('/api/v1/admissions/apply', $base + ['date_of_birth' => 'not-a-date'])->assertUnprocessable();
    expect(AdmissionApplication::query()->count())->toBe(0);
});

it('requires permissions, enforces review steps and converts an admitted application once', function (): void {
    $intake = admissionsIntake();
    $application = AdmissionApplication::query()->create(['intake_id' => $intake->id, 'application_no' => 'KSS-27-TEST0001', 'first_name' => 'Amina', 'last_name' => 'Akello', 'guardian_name' => 'Mary Akello', 'guardian_phone' => '+256772123456', 'status' => 'received']);
    [, $token] = admissionsToken($this);
    $this->withToken($token)->patchJson('/api/v1/admissions/applications/'.$application->id, ['status' => 'admitted'])->assertUnprocessable();
    $this->withToken($token)->patchJson('/api/v1/admissions/applications/'.$application->id, ['status' => 'screened'])->assertOk();
    $this->withToken($token)->patchJson('/api/v1/admissions/applications/'.$application->id, ['status' => 'shortlisted'])->assertOk();
    $this->withToken($token)->patchJson('/api/v1/admissions/applications/'.$application->id, ['status' => 'admitted'])->assertOk();
    $first = $this->withToken($token)->postJson('/api/v1/admissions/applications/'.$application->id.'/convert', ['student_type' => 'day'])->assertOk()->json('data');
    $again = $this->withToken($token)->postJson('/api/v1/admissions/applications/'.$application->id.'/convert', ['student_type' => 'day'])->assertOk()->json('data');
    expect($again['student_id'])->toBe($first['student_id'])->and(Student::query()->whereKey($first['student_id'])->count())->toBe(1)->and($first['admission_no'])->toMatch('/^KSS\/\d{2}\/0001$/');
});

it('keeps application review behind admissions permissions', function (): void {
    admissionsIntake();
    [, $token] = admissionsToken($this, ['Teacher']);
    $this->withToken($token)->getJson('/api/v1/admissions/applications')->assertForbidden();
});

it('assigns an official application number when an offline walk-in first syncs', function (): void {
    $intake = admissionsIntake();
    [, $token] = admissionsToken($this);
    $recordId = (string) Str::ulid();
    $fields = ['intake_id' => $intake->id, 'first_name' => 'Amina', 'last_name' => 'Akello', 'guardian_name' => 'Mary Akello', 'guardian_phone' => '0772123456'];
    $mutation = ['mid' => (string) Str::ulid(), 'collection' => 'applications', 'record_id' => $recordId, 'op' => 'create', 'fields' => $fields, 'hlc' => [], 'base_version' => 0];
    $response = $this->withToken($token)->postJson('/api/v1/sync/push', ['device_id' => 'admissions-device', 'client_time' => now()->toIso8601String(), 'mutations' => [$mutation]])->assertOk()->assertJsonPath('data.results.0.status', 'applied');
    expect($response->json('data.results.0.record.data.application_no'))->toStartWith('KSS-27-')
        ->and($response->json('data.results.0.record.data.status'))->toBe('received');
});
