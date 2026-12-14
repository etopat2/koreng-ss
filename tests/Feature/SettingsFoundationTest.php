<?php

declare(strict_types=1);

use App\Models\Level;
use App\Models\School;
use App\Models\User;
use App\Support\Settings\Features;
use App\Support\Settings\SettingStore;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\GradingAndReportsSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SchoolSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['kss.school_id' => null]);
    $this->seed(SchoolSeeder::class);
    $this->seed(SettingsSeeder::class);
});

it('returns typed defaults and invalidates cached settings after changes', function (): void {
    $store = app(SettingStore::class);
    expect($store->get('features.boarding.enabled'))->toBeTrue();

    $this->actingAs(User::factory()->create());
    Gate::define('settings.manage', fn () => true);
    $store->update('features', ['boarding.enabled' => false]);

    expect($store->get('features.boarding.enabled'))->toBeFalse();
    expect(setting('boarding.enabled'))->toBeFalse();
    expect(app(Features::class)->enabled('boarding'))->toBeFalse();
    $store->update('sms', ['enabled' => true]);
    expect(setting('sms.enabled'))->toBeTrue();
    expect(app(Features::class)->enabled('sms'))->toBeTrue();
});

it('validates setting updates in plain language and protects writes by permission', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user)->putJson('/api/v1/settings/security', ['data' => ['pin_length' => 9]])
        ->assertForbidden();

    Gate::define('settings.manage', fn () => true);
    $this->actingAs($user)->putJson('/api/v1/settings/security', ['data' => ['pin_length' => 9]])
        ->assertUnprocessable()->assertJsonValidationErrors(['pin_length']);
});

it('keeps the school profile aligned with editable identity settings', function (): void {
    $this->actingAs(User::factory()->create());
    Gate::define('settings.manage', fn () => true);

    app(SettingStore::class)->update('school', ['name' => 'Koreng Secondary School - Updated']);

    expect(School::current()?->name)->toBe('Koreng Secondary School - Updated');
});

it('encrypts sensitive settings and records changes without leaking secret values', function (): void {
    $this->actingAs(User::factory()->create());
    Gate::define('settings.manage', fn () => true);
    app(SettingStore::class)->update('sms', ['api_key' => 'private-provider-secret']);

    $stored = DB::table('settings')->where('group', 'sms')->where('key', 'api_key')->value('value');
    expect((string) $stored)->not->toContain('private-provider-secret');
    expect(app(SettingStore::class)->get('sms.api_key'))->toBe('private-provider-secret');
    expect(Activity::query()->where('log_name', 'settings')->latest()->first()->properties['new'])->toBe('••••••');
});

it('scopes school-owned rows and assigns their school automatically', function (): void {
    $first = School::current();
    $level = Level::query()->create(['code' => 'S1', 'name' => 'Senior 1', 'stage' => 'O']);
    $second = School::query()->create(['name' => 'Second School']);
    expect($level->school_id)->toBe($first->id);

    config(['kss.school_id' => $second->id]);
    expect(Level::query()->count())->toBe(0);
    Level::query()->create(['code' => 'S1', 'name' => 'Senior 1', 'stage' => 'O']);
    expect(Level::query()->count())->toBe(1);
});

it('exposes only public settings without authentication', function (): void {
    $this->getJson('/api/v1/settings/public')->assertOk()
        ->assertJsonPath('data.brand.tagline', 'Unity Fosters Change')
        ->assertJsonMissingPath('data.sms');
});

it('applies saved brand tokens to the public stylesheet and homepage without a rebuild', function (): void {
    $user = User::factory()->create();
    Gate::define('settings.manage', fn () => true);
    $this->actingAs($user)->putJson('/api/v1/settings/brand', ['data' => [
        'tagline' => 'Learning opens new doors',
        'colors.crimson' => '#23405F',
    ]])->assertOk();

    $this->get('/theme.css')->assertOk()->assertSee('--kss-crimson: #23405F', false);
    $this->get('/')->assertOk()->assertSee('Learning opens new doors');
});

it('filters the settings audit by group for authorised users', function (): void {
    $user = User::factory()->create();
    Gate::define('settings.manage', fn () => true);
    Gate::define('audit.view', fn () => true);
    $this->actingAs($user);
    app(SettingStore::class)->update('brand', ['tagline' => 'A changed school motto']);
    $this->getJson('/api/v1/audit?group=brand')->assertOk()->assertJsonPath('data.0.properties.group', 'brand');
    $this->getJson('/api/v1/audit?group=unknown')->assertUnprocessable();
});

it('exports only non-sensitive settings and previews imports before applying them', function (): void {
    $user = User::factory()->create();
    Gate::define('settings.view', fn () => true);
    Gate::define('settings.manage', fn () => true);
    $this->actingAs($user);
    app(SettingStore::class)->update('sms', ['api_key' => 'secret-import-value']);

    $export = $this->getJson('/api/v1/settings-export')->assertOk()->assertJsonPath('format', 'kss-settings-v1');
    expect(json_encode($export->json()))->not->toContain('secret-import-value');
    $payload = ['format' => 'kss-settings-v1', 'dry_run' => true, 'data' => ['school' => ['name' => 'Imported school']]];
    $this->postJson('/api/v1/settings-import', $payload)->assertOk()->assertJsonPath('data.changes.school.name.incoming', 'Imported school');
    expect(app(SettingStore::class)->get('school.name'))->toBe('Koreng Secondary School');
    $this->postJson('/api/v1/settings-import', array_replace($payload, ['dry_run' => false]))->assertOk();
    expect(app(SettingStore::class)->get('school.name'))->toBe('Imported school');
});

it('requires typed confirmation for settings reset and restores non-sensitive audit values', function (): void {
    $user = User::factory()->create();
    Gate::define('settings.manage', fn () => true);
    Gate::define('audit.view', fn () => true);
    $this->actingAs($user);
    app(SettingStore::class)->update('school', ['name' => 'Temporary name']);
    $entry = Activity::query()->latest()->firstOrFail();
    $this->postJson('/api/v1/settings/school/reset', ['confirmation' => 'yes'])->assertUnprocessable();
    $this->postJson('/api/v1/audit/'.$entry->id.'/restore')->assertOk();
    expect(app(SettingStore::class)->get('school.name'))->toBe('Koreng Secondary School');
    $this->postJson('/api/v1/settings/school/reset', ['confirmation' => 'RESET SCHOOL'])->assertOk();
});

it('versions document templates and can restore an earlier version', function (): void {
    $user = User::factory()->create();
    Gate::define('settings.view', fn () => true);
    Gate::define('settings.manage', fn () => true);
    $this->actingAs($user);
    $created = $this->postJson('/api/v1/document-templates', ['type' => 'letter', 'name' => 'Admission letter', 'content' => 'Hello {{student.name}}', 'page_size' => 'A4'])->assertCreated();
    $id = $created->json('data.id');
    $this->putJson('/api/v1/document-templates/'.$id, ['type' => 'letter', 'name' => 'Admission letter', 'content' => 'Updated content', 'page_size' => 'A5'])->assertOk();
    $revisions = $this->getJson('/api/v1/document-templates/'.$id.'/revisions')->assertOk();
    $revisionId = $revisions->json('data.0.id');
    $this->postJson('/api/v1/document-templates/'.$id.'/revisions/'.$revisionId.'/restore')->assertOk()->assertJsonPath('data.content', 'Hello {{student.name}}');
});

it('stores versioned assessment configuration and editable school workflow settings', function (): void {
    $user = User::factory()->create();
    Gate::define('settings.manage', fn () => true);
    $this->actingAs($user);
    $this->putJson('/api/v1/settings/assessment', ['data' => ['configuration' => ['version' => 2, 'types' => [['code' => 'CA', 'name' => 'Coursework', 'weight' => 30], ['code' => 'EX', 'name' => 'Examination', 'weight' => 70]], 'scales' => ['percentage', 'competency_0_3'], 'aggregation' => 'weighted_average']]])
        ->assertOk()->assertJsonPath('data.configuration.version', 2);
    $this->putJson('/api/v1/settings/workflows', ['data' => ['approvals' => [['workflow' => 'marks', 'roles' => ['DOS', 'Head Teacher']]], 'student_application_form' => [['name' => 'birth_certificate', 'required' => true]], 'staff_application_form' => [], 'interview_rubric' => [['criterion' => 'Subject knowledge', 'weight' => 40]]]])
        ->assertOk()->assertJsonPath('data.approvals.0.roles.1', 'Head Teacher');
});

it('uses seeded roles to grant settings and audit access', function (): void {
    $this->seed(PermissionSeeder::class);
    $user = User::factory()->create();
    $user->assignRole(Role::findByName('System Administrator'));

    $this->actingAs($user)->getJson('/api/v1/settings/school')->assertOk();
    $this->getJson('/api/v1/audit')->assertOk();
});

it('authenticates the protected settings API with a Sanctum bearer token', function (): void {
    $this->seed(PermissionSeeder::class);
    $user = User::factory()->create();
    $user->assignRole(Role::findByName('System Administrator'));
    $token = $user->createToken('settings-test')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/v1/settings/school')->assertOk();
});

it('keeps core seeders idempotent when run repeatedly', function (): void {
    $seeders = [SchoolSeeder::class, SettingsSeeder::class, AcademicStructureSeeder::class, GradingAndReportsSeeder::class, PermissionSeeder::class];
    foreach ($seeders as $seeder) {
        $this->seed($seeder);
    }
    $counts = collect(['schools', 'settings', 'levels', 'streams', 'subjects', 'subject_combinations', 'academic_years', 'terms', 'houses', 'clubs', 'colour_sets', 'grading_schemes', 'grading_bands', 'aggregation_rules', 'report_formats', 'permissions', 'roles', 'role_has_permissions'])
        ->mapWithKeys(fn (string $table): array => [$table => DB::table($table)->count()]);

    foreach ($seeders as $seeder) {
        $this->seed($seeder);
    }
    foreach ($counts as $table => $count) {
        expect(DB::table($table)->count())->toBe($count);
    }
});
