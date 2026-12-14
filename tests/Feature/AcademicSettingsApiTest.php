<?php

declare(strict_types=1);

use App\Models\AcademicYear;
use App\Models\Level;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use App\Support\Settings\SettingStore;
use Database\Seeders\SchoolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['kss.school_id' => null]);
    $this->seed(SchoolSeeder::class);
});

it('protects academic structure reads and writes by permission', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user)->getJson('/api/v1/academics/levels')->assertForbidden();
    $this->actingAs($user)->postJson('/api/v1/academics/years', ['name' => '2027'])->assertForbidden();

    Gate::define('academics.view', fn () => true);
    $this->actingAs($user)->getJson('/api/v1/academics/levels')->assertOk();
    $this->getJson('/api/v1/academics/combinations')->assertNotFound();
    $this->postJson('/api/v1/academics/years', ['name' => '2027'])->assertForbidden();
});

it('validates academic dates and allows only one current year per school', function (): void {
    $user = User::factory()->create();
    Gate::define('academics.manage', fn () => true);
    $this->actingAs($user)->postJson('/api/v1/academics/years', ['name' => '2027', 'starts_on' => '2027-03-01', 'ends_on' => '2027-02-01'])
        ->assertUnprocessable()->assertJsonValidationErrors(['ends_on']);

    $first = AcademicYear::query()->create(['name' => '2026', 'active' => true]);
    $this->postJson('/api/v1/academics/years', ['name' => '2027', 'active' => true])->assertCreated();
    expect(AcademicYear::query()->where('active', true)->count())->toBe(1);
    expect(School::current())->not->toBeNull();
    expect($first->school_id)->toBe(School::currentId());
});

it('creates school calendar events with an ordered date range', function (): void {
    $user = User::factory()->create();
    Gate::define('academics.manage', fn () => true);
    Gate::define('audit.view', fn () => true);
    $this->actingAs($user)->postJson('/api/v1/academics/events', ['kind' => 'holiday', 'name' => 'Term break', 'starts_on' => '2027-04-10', 'ends_on' => '2027-04-09'])
        ->assertUnprocessable()->assertJsonValidationErrors(['ends_on']);
    $this->postJson('/api/v1/academics/events', ['kind' => 'holiday', 'name' => 'Term break', 'starts_on' => '2027-04-10', 'ends_on' => '2027-04-15'])
        ->assertCreated()->assertJsonPath('data.kind', 'holiday');
    $this->getJson('/api/v1/audit?group=calendar')->assertOk()
        ->assertJsonPath('data.0.properties.collection', 'events')
        ->assertJsonPath('data.0.causer_name', $user->name);
});

it('keeps A-Level combinations and active A-Level levels behind the feature switch', function (): void {
    $user = User::factory()->create();
    Gate::define('academics.manage', fn () => true);
    $this->actingAs($user);
    $level = Level::query()->create(['code' => 'S5', 'name' => 'Senior 5', 'stage' => 'A', 'active' => false]);
    $this->putJson('/api/v1/academics/levels/'.$level->id, ['code' => 'S5', 'name' => 'Senior 5', 'stage' => 'A', 'active' => true])
        ->assertUnprocessable()->assertJsonValidationErrors(['active']);
    $this->postJson('/api/v1/academics/combinations', ['code' => 'PCM', 'name' => 'Physics, Chemistry, Mathematics', 'subjects' => ['PHY', 'CHE', 'MTC']])
        ->assertNotFound();

    app(SettingStore::class)->update('features', ['alevel.enabled' => true]);
    $this->getJson('/api/v1/academics/combinations')->assertOk();
    $this->putJson('/api/v1/academics/levels/'.$level->id, ['code' => 'S5', 'name' => 'Senior 5', 'stage' => 'A', 'active' => true])
        ->assertOk()->assertJsonPath('data.active', true);
});

it('stores school classes with scoped academic links and warns about duplicate colours', function (): void {
    $user = User::factory()->create();
    Gate::define('academics.manage', fn () => true);
    $this->actingAs($user);
    $year = AcademicYear::query()->create(['name' => '2027', 'active' => true]);
    $level = Level::query()->create(['code' => 'S1', 'name' => 'Senior 1', 'stage' => 'O', 'active' => true]);

    $payload = ['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => 'S1 Blue', 'colour' => '#2355AA', 'active' => true];
    $first = $this->postJson('/api/v1/academics/classes', $payload)->assertCreated()->assertJsonPath('data.name', 'S1 Blue');
    $this->postJson('/api/v1/academics/classes', array_replace($payload, ['name' => 'S1 Blue 2']))->assertCreated()
        ->assertJsonPath('meta.warning', 'Another class in this academic year uses the same colour.');

    expect(SchoolClass::query()->where('academic_year_id', $year->id)->count())->toBe(2);
    $this->getJson('/api/v1/academics/classes')->assertOk()->assertJsonCount(2, 'data');
});

it('stores subject papers with pass marks bounded by the maximum mark', function (): void {
    $user = User::factory()->create();
    Gate::define('academics.manage', fn () => true);
    $this->actingAs($user);
    $subject = Subject::query()->create(['code' => 'ENG', 'name' => 'English', 'type' => 'compulsory']);

    $this->postJson('/api/v1/academics/papers', ['subject_id' => $subject->id, 'code' => 'P1', 'name' => 'Paper 1', 'maximum_mark' => 100, 'pass_mark' => 40])
        ->assertCreated()->assertJsonPath('data.pass_mark', '40.00');
    $this->postJson('/api/v1/academics/papers', ['subject_id' => $subject->id, 'code' => 'P2', 'name' => 'Paper 2', 'maximum_mark' => 50, 'pass_mark' => 60])
        ->assertUnprocessable()->assertJsonValidationErrors(['pass_mark']);
});
