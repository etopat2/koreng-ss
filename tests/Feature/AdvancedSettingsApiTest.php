<?php

declare(strict_types=1);

use App\Models\GradingScheme;
use App\Models\User;
use Database\Seeders\GradingAndReportsSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SchoolSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['kss.school_id' => null]);
    $this->seed([SchoolSeeder::class, SettingsSeeder::class, PermissionSeeder::class, GradingAndReportsSeeder::class]);
});

function advancedSettingsAdmin(): User
{
    $user = User::factory()->create();
    $user->assignRole('System Administrator');

    return $user;
}

it('creates and updates houses, clubs and colour sets with audit entries', function (): void {
    $admin = advancedSettingsAdmin();
    $this->actingAs($admin)->postJson('/api/v1/settings/advanced/houses', ['name' => 'Red House', 'colour' => '#C8203F', 'second_colour' => '#23405F', 'motto' => 'Rise', 'master' => 'Mr Okello'])
        ->assertCreated()->assertJsonPath('data.name', 'Red House');
    $club = $this->postJson('/api/v1/settings/advanced/clubs', ['name' => 'Science Club', 'meeting_day' => 'Wednesday', 'description' => 'A weekly science club'])->assertCreated()->json('data');
    $this->putJson('/api/v1/settings/advanced/clubs/'.$club['id'], ['name' => 'Science Club', 'meeting_day' => 'Thursday', 'description' => 'A weekly science club'])
        ->assertOk()->assertJsonPath('data.meeting_day', 'Thursday');
    $this->postJson('/api/v1/settings/advanced/colours', ['kind' => 'class', 'name' => 'Royal Blue', 'hex' => '#23405F'])->assertCreated();
    expect(Activity::query()->where('event', 'advanced.settings.changed')->count())->toBe(4);
});

it('rejects invalid school colour swatches in plain language', function (): void {
    $this->actingAs(advancedSettingsAdmin())->postJson('/api/v1/settings/advanced/colours', ['kind' => 'class', 'name' => 'Bad colour', 'hex' => 'blue'])
        ->assertUnprocessable()->assertJsonValidationErrors(['hex']);
});

it('copies grading schemes and leaves the seeded scheme and bands unchanged', function (): void {
    $admin = advancedSettingsAdmin();
    $original = GradingScheme::query()->with('bands')->where('code', 'G1')->firstOrFail();
    $originalCount = $original->bands->count();
    $copyResponse = $this->actingAs($admin)->postJson('/api/v1/settings/grading-schemes/'.$original->id.'/copy')
        ->assertCreated()->assertJsonPath('data.code', 'G1-COPY-1')->assertJsonCount($originalCount, 'data.bands');
    $copy = $copyResponse->json('data');
    $bands = collect($copy['bands'])->map(fn (array $band, int $order): array => [
        'id' => $band['id'], 'code' => $band['code'], 'label' => $band['label'], 'minimum' => $band['minimum'],
        'maximum' => $band['maximum'], 'points' => $band['points'], 'descriptor' => 'Edited copy only', 'sort_order' => $order,
    ])->all();
    $this->putJson('/api/v1/settings/grading-schemes/'.$copy['id'], ['name' => 'Koreng G1 variant', 'bands' => $bands])
        ->assertOk()->assertJsonPath('data.name', 'Koreng G1 variant')->assertJsonPath('data.bands.0.descriptor', 'Edited copy only');
    $this->postJson('/api/v1/settings/grading-schemes/'.$original->id.'/copy')
        ->assertCreated()->assertJsonPath('data.code', 'G1-COPY-2');
    expect($original->fresh()->bands)->toHaveCount($originalCount);
    expect($original->fresh()->name)->toBe('O-Level 9-point (D1-F9)');
});

it('saves setup progress per school and restricts the wizard group to settings permissions', function (): void {
    $admin = advancedSettingsAdmin();
    $this->actingAs($admin)->putJson('/api/v1/settings/setup', ['data' => ['current_step' => 4]])
        ->assertOk()->assertJsonPath('data.current_step', 4)->assertJsonPath('data.completed', false);
    $this->putJson('/api/v1/settings/setup', ['data' => ['completed' => true, 'current_step' => 9]])
        ->assertOk()->assertJsonPath('data.completed', true);
    $teacher = User::factory()->create();
    $teacher->assignRole('Teacher');
    $this->actingAs($teacher)->putJson('/api/v1/settings/setup', ['data' => ['current_step' => 2]])->assertForbidden();
});

it('applies role matrix changes on the next authorised request and audits them', function (): void {
    $admin = advancedSettingsAdmin();
    $teacherRole = Role::query()->where('name', 'Teacher')->firstOrFail();
    $teacher = User::factory()->create();
    $teacher->assignRole($teacherRole);
    $this->actingAs($teacher)->getJson('/api/v1/settings/school')->assertForbidden();
    $this->actingAs($admin)->putJson('/api/v1/roles/'.$teacherRole->id, [
        'permissions' => ['settings.view'],
    ])->assertOk();
    $this->actingAs($teacher)->getJson('/api/v1/settings/school')->assertOk();
    expect(Activity::query()->where('event', 'role.updated')->exists())->toBeTrue();
});
