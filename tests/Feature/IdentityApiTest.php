<?php

declare(strict_types=1);

use App\Domain\Identity\Models\Device;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SchoolSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['kss.school_id' => null]);
    $this->seed([SchoolSeeder::class, SettingsSeeder::class, PermissionSeeder::class]);
});

function identityLogin(TestCase $test, User $user, array $overrides = []): TestResponse
{
    return $test->postJson('/api/v1/auth/login', array_merge([
        'login' => $user->username, 'password' => 'password', 'device_id' => 'test-device-001', 'device_name' => 'Test phone',
    ], $overrides));
}

it('logs in by username or normalized phone, binds a rolling token to a device and records sign-in activity', function (): void {
    $user = User::factory()->create(['phone' => '+256772123456']);
    $user->assignRole('Teacher');
    $response = identityLogin($this, $user, ['login' => '0772123456']);
    $response->assertOk()->assertJsonPath('data.user.id', $user->id)->assertJsonPath('meta.device_id', 'test-device-001');
    expect($response->json('data.permissions'))->toContain('marks.enter');
    $token = $user->tokens()->first();
    expect($token->device_id)->toBe(Device::query()->firstOrFail()->id)
        ->and($token->expires_at->gt(now()->addDays(29)))->toBeTrue()
        ->and(Activity::query()->where('event', 'login.succeeded')->exists())->toBeTrue();
    $this->withToken($response->json('data.token'))->getJson('/api/v1/me')->assertOk();
    expect($token->fresh()->expires_at->gt(now()->addDays(29)))->toBeTrue();
});

it('does not reveal whether a login account exists', function (): void {
    $this->postJson('/api/v1/auth/login', ['login' => 'missing.user', 'password' => 'wrong', 'device_id' => 'd1', 'device_name' => 'Phone'])
        ->assertUnprocessable()->assertJsonPath('errors.login.0', 'The sign-in details do not match an active account.');
    expect(Activity::query()->where('event', 'login.failed')->exists())->toBeTrue();
});

it('logs out one token and returns a device revoked response after remote sign-out', function (): void {
    $user = User::factory()->create();
    $user->assignRole('System Administrator');
    $tokenResponse = identityLogin($this, $user);
    $bearer = $tokenResponse->json('data.token');
    $this->withToken($bearer)->postJson('/api/v1/auth/logout')->assertOk();
    $this->app['auth']->forgetGuards();
    $this->withToken($bearer)->getJson('/api/v1/me')->assertUnauthorized();

    $tokenResponse = identityLogin($this, $user, ['device_id' => 'second-device']);
    $device = Device::query()->where('client_device_id', 'second-device')->firstOrFail();
    $this->withToken($tokenResponse->json('data.token'))->postJson('/api/v1/devices/'.$device->id.'/revoke')->assertOk();
    $this->app['auth']->forgetGuards();
    $this->withToken($tokenResponse->json('data.token'))->getJson('/api/v1/me')->assertUnauthorized()->assertJsonPath('code', 'device_revoked');
});

it('records per-device sync health without storing workstation data outside the device row', function (): void {
    $user = User::factory()->create();
    $user->assignRole('System Administrator');
    $login = identityLogin($this, $user);
    $token = $login->json('data.token');

    $this->withToken($token)->postJson('/api/v1/devices/health', [
        'app_version' => '0.1.1', 'storage_used_bytes' => 900_000_000, 'storage_quota_bytes' => 1_000_000_000,
        'queued_mutations' => 8, 'queued_uploads' => 2,
    ])->assertOk()->assertJsonPath('data.reported', true);

    $device = Device::query()->firstOrFail();
    expect($device->app_version)->toBe('0.1.1')
        ->and($device->storage_used_bytes)->toBe(900_000_000)
        ->and($device->queued_mutations)->toBe(8)
        ->and($device->queued_uploads)->toBe(2)
        ->and($device->last_reported_at)->not->toBeNull();
    $this->withToken($token)->getJson('/api/v1/devices')->assertOk()
        ->assertJsonPath('data.0.app_version', '0.1.1')
        ->assertJsonPath('data.0.queued_mutations', 8);
});

it('throttles repeated login attempts', function (): void {
    $payload = ['login' => 'nobody', 'password' => 'nope', 'device_id' => 'd', 'device_name' => 'Phone'];
    foreach (range(1, 5) as $_) {
        $this->postJson('/api/v1/auth/login', $payload)->assertUnprocessable();
    }
    $this->postJson('/api/v1/auth/login', $payload)->assertTooManyRequests();
});

it('seeds the complete role matrix and denies user administration without permission', function (): void {
    expect(Role::query()->count())->toBe(15);
    $teacher = User::factory()->create();
    $teacher->assignRole('Teacher');
    $this->actingAs($teacher)->getJson('/api/v1/users')->assertForbidden();
});

it('keeps the role and permission seed stable when it runs more than once', function (): void {
    $before = [Role::query()->count(), Permission::query()->count()];
    $this->seed(PermissionSeeder::class);
    expect([Role::query()->count(), Permission::query()->count()])->toBe($before);
});

it('changes the signed-in user password and clears the first-login requirement', function (): void {
    $user = User::factory()->create(['must_change_password' => true]);
    $token = identityLogin($this, $user)->json('data.token');
    $this->withToken($token)->postJson('/api/v1/auth/change-password', [
        'current_password' => 'password', 'password' => 'New-school-password-123', 'password_confirmation' => 'New-school-password-123',
    ])->assertOk();
    expect($user->fresh()->must_change_password)->toBeFalse();
});

it('creates accounts with normalized phones and renders credential slips for an administrator', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole('System Administrator');
    $response = $this->actingAs($admin)->postJson('/api/v1/users', [
        'name' => 'Amina Teacher', 'username' => 'amina_teacher', 'phone' => '0772123456', 'roles' => ['Teacher'],
    ])->assertCreated();
    $userId = $response->json('data.user.id');
    $response->assertJsonPath('data.user.phone', '+256772123456')->assertJsonPath('data.user.must_change_password', true);
    $this->post('/api/v1/users/credential-slips', ['credentials' => [[
        'id' => $userId, 'temporary_password' => $response->json('data.temporary_password'),
    ]]])->assertOk()->assertSee('Amina Teacher')->assertSee('Temporary password');
});

it('previews spreadsheet rows with row-level validation and never creates accounts in dry-run mode', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole('System Administrator');
    $file = UploadedFile::fake()->createWithContent('users.csv', "name,username,phone,email,role\nAmina,amina,0772123456,amina@example.test,Teacher\n,broken,not-a-phone,,No Such Role\n");
    $response = $this->actingAs($admin)->postJson('/api/v1/users/import/preview', ['file' => $file]);
    $response->assertOk()->assertJsonPath('meta.valid_rows', 1)->assertJsonPath('meta.invalid_rows', 1);
    expect(User::query()->where('username', 'amina')->exists())->toBeFalse();
});
